<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\LeaveRequest;
use App\Services\LocationService;
use App\Services\FaceVerificationService;
use App\Services\LivenessChallengeService;
use InvalidArgumentException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class AttendanceController extends Controller
{
    /**
     * Menampilkan riwayat absensi.
     */
    public function index(Request $request)
    {
        $query = Attendance::with('user.department')
            ->latest('attendance_date');

        if ($request->user()->role === 'karyawan') {
            $query->where('user_id', $request->user()->id);
        }

        if ($request->filled('date')) {
            $query->whereDate('attendance_date', $request->date);
        }

        // Filter bulan dan tahun.
        // Validasi nilai agar hanya bulan 1-12 dan tahun yang wajar diproses.
        if ($request->filled('month') && $request->integer('month') >= 1 && $request->integer('month') <= 12) {
            $query->whereMonth('attendance_date', $request->integer('month'));
        }

        if ($request->filled('year') && $request->integer('year') >= 2000 && $request->integer('year') <= 2100) {
            $query->whereYear('attendance_date', $request->integer('year'));
        }

        if (in_array($request->input('status'), ['hadir', 'terlambat'], true)) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('department_id') && $request->user()->isManagement()) {
            $query->whereHas('user', fn ($q) =>
                $q->where('department_id', $request->department_id)
            );
        }

        $attendances = $query->paginate(12)->withQueryString();

        // Daftar tahun berdasarkan data absensi yang dapat diakses pengguna.
        $yearsQuery = Attendance::query()
            ->selectRaw('YEAR(attendance_date) as year')
            ->distinct()
            ->orderByDesc('year');

        if ($request->user()->role === 'karyawan') {
            $yearsQuery->where('user_id', $request->user()->id);
        }

        $availableYears = $yearsQuery->pluck('year')
            ->filter()
            ->map(fn ($year) => (int) $year)
            ->values()
            ->all();

        // Tetap sediakan tahun sekarang jika belum ada data pada tahun tersebut.
        if (!in_array(now()->year, $availableYears, true)) {
            $availableYears[] = now()->year;
            rsort($availableYears);
        }

        return view('attendance.index', compact('attendances', 'availableYears'));
    }

    /**
     * Export data absensi ke CSV.
     */
    public function export(Request $request)
    {
        $query = Attendance::with('user.department')
            ->orderByDesc('attendance_date')
            ->orderBy('check_in_at');

        if ($request->user()->role === 'karyawan') {
            $query->where('user_id', $request->user()->id);
        }

        if ($request->filled('date')) {
            $query->whereDate('attendance_date', $request->date);
        }

        // Filter bulan dan tahun.
        // Validasi nilai agar hanya bulan 1-12 dan tahun yang wajar diproses.
        if ($request->filled('month') && $request->integer('month') >= 1 && $request->integer('month') <= 12) {
            $query->whereMonth('attendance_date', $request->integer('month'));
        }

        if ($request->filled('year') && $request->integer('year') >= 2000 && $request->integer('year') <= 2100) {
            $query->whereYear('attendance_date', $request->integer('year'));
        }

        if (in_array($request->input('status'), ['hadir', 'terlambat'], true)) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('department_id') && $request->user()->isManagement()) {
            $query->whereHas('user', fn ($q) =>
                $q->where('department_id', $request->department_id)
            );
        }

        $filename = 'data-absensi-' . now()->format('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM agar karakter Indonesia terbaca dengan benar di Excel.
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'No.',
                'Nama Karyawan',
                'Email',
                'NIK / Kode Karyawan',
                'Departemen',
                'Tanggal Absensi',
                'Jam Masuk',
                'Jam Pulang',
                'Status',
                'Jarak Check-in (meter)',
                'Jarak Check-out (meter)',
            ], ';');

            $number = 1;

            $query->chunk(500, function ($rows) use ($handle, &$number) {
                foreach ($rows as $attendance) {
                    fputcsv($handle, [
                        $number++,
                        $attendance->user?->name ?? '-',
                        $attendance->user?->email ?? '-',
                        $attendance->user?->employee_code ?? '-',
                        $attendance->user?->department?->name ?? '-',
                        $attendance->attendance_date?->format('d/m/Y') ?? '-',
                        $attendance->check_in_at?->format('H:i:s') ?? '-',
                        $attendance->check_out_at?->format('H:i:s') ?? '-',
                        $attendance->status === 'terlambat' ? 'Terlambat' : 'Hadir',
                        $attendance->check_in_distance ?? '-',
                        $attendance->check_out_distance ?? '-',
                    ], ';');
                }
            });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    /**
     * Proses check-in dengan verifikasi wajah, challenge liveness,
     * dan validasi lokasi.
     */
    public function checkIn(
        Request $request,
        LocationService $location,
        FaceVerificationService $face,
        LivenessChallengeService $liveness
    ) {
        $data = $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'face_descriptor' => 'required|string|max:12000',
            'liveness_token' => 'required|string|size:64',
        ]);

        $user = $request->user();

        // Server menghitung ulang jarak descriptor; keputusan browser tidak dipercaya.
        try {
            $distance = $face->distance($user, $data['face_descriptor']);
        } catch (InvalidArgumentException $exception) {
            return back()->withErrors(['face' => $exception->getMessage()]);
        }

        if (!$face->isMatch($distance)) {
            return back()->withErrors([
                'face' => 'Wajah tidak cocok dengan data yang terdaftar. Silakan pindai ulang.'
            ]);
        }

        // Challenge gerakan wajib untuk setiap check-in, tanpa membedakan kuat/lemahnya kecocokan.
        if (!$liveness->consume(
            $data['liveness_token'],
            (int) $user->id,
            'check-in'
        )) {
            return back()->withErrors([
                'face' => 'Challenge gerakan tidak valid, sudah digunakan, atau kedaluwarsa. Silakan scan ulang.'
            ]);
        }
// Periksa apakah karyawan memiliki izin/cuti yang disetujui hari ini.
        $approvedLeave = LeaveRequest::where('user_id', $user->id)
            ->where('status', 'disetujui')
            ->whereDate('start_date', '<=', Carbon::today())
            ->whereDate('end_date', '>=', Carbon::today())
            ->exists();

        if ($approvedLeave) {
            return back()->withErrors([
                'attendance' => 'Anda tidak dapat melakukan absensi karena pengajuan izin, sakit, atau cuti telah disetujui HRD untuk hari ini.'
            ]);
        }

        if (!$user->department_id) {
            return back()->withErrors([
                'location' => 'Akun Anda belum memiliki departemen. Hubungi HRD.'
            ]);
        }

        $today = Carbon::today();

        // Periksa apakah sudah check-in hari ini.
        $existing = Attendance::where('user_id', $user->id)
            ->whereDate('attendance_date', $today)
            ->first();

        if ($existing && $existing->check_in_at) {
            return back()->withErrors([
                'attendance' => 'Anda sudah melakukan check-in hari ini.'
            ]);
        }

        // Validasi lokasi dan radius kantor.
        $result = $location->validate(
            (float) $data['latitude'],
            (float) $data['longitude']
        );

        if (!$result['valid']) {
            return back()->withErrors([
                'location' => $result['message']
            ]);
        }

        // Ambil jadwal kerja berdasarkan departemen karyawan.
        $schedule = $user->workSchedule;

        if (
            !$schedule ||
            (int) $schedule->department_id !== (int) $user->department_id
        ) {
            return back()->withErrors([
                'attendance' => 'Jadwal kerja Anda belum ditentukan. Hubungi HRD.'
            ]);
        }

        // Validasi hari kerja.
        $workDays = array_map(
            'intval',
            $schedule->work_days ?? []
        );

        if (!in_array((int) now()->dayOfWeekIso, $workDays, true)) {
            return back()->withErrors([
                'attendance' => 'Hari ini bukan jadwal kerja departemen Anda.'
            ]);
        }

        // Tentukan status kehadiran.
        $status = 'hadir';

        $start = Carbon::today()
            ->setTimeFromTimeString($schedule->start_time)
            ->addMinutes($schedule->late_tolerance_minutes);

        if (now()->greaterThan($start)) {
            $status = 'terlambat';
        }

        // Simpan data check-in.
        Attendance::updateOrCreate(
            [
                'user_id' => $user->id,
                'attendance_date' => $today,
            ],
            [
                'check_in_at' => now(),
                'check_in_latitude' => $data['latitude'],
                'check_in_longitude' => $data['longitude'],
                'check_in_distance' => $result['distance'],
                'check_in_face_verified' => true,
                'status' => $status,
            ]
        );

        return redirect()
            ->route('dashboard')
            ->with('success', 'Check-in berhasil. ' . $result['message']);
    }

    /**
     * Proses check-out dengan verifikasi wajah, challenge liveness,
     * dan validasi lokasi.
     */
    public function checkOut(
        Request $request,
        LocationService $location,
        FaceVerificationService $face,
        LivenessChallengeService $liveness
    ) {
        $data = $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'face_descriptor' => 'required|string|max:12000',
            'liveness_token' => 'required|string|size:64',
        ]);

        $user = $request->user();

        // Server menghitung ulang jarak descriptor; keputusan browser tidak dipercaya.
        try {
            $distance = $face->distance($user, $data['face_descriptor']);
        } catch (InvalidArgumentException $exception) {
            return back()->withErrors(['face' => $exception->getMessage()]);
        }

        if (!$face->isMatch($distance)) {
            return back()->withErrors([
                'face' => 'Wajah tidak cocok dengan data yang terdaftar. Silakan pindai ulang.'
            ]);
        }

        // Challenge gerakan wajib untuk setiap check-out, tanpa membedakan kuat/lemahnya kecocokan.
        if (!$liveness->consume(
            $data['liveness_token'],
            (int) $user->id,
            'check-out'
        )) {
            return back()->withErrors([
                'face' => 'Challenge gerakan tidak valid, sudah digunakan, atau kedaluwarsa. Silakan scan ulang.'
            ]);
        }
// Periksa apakah karyawan memiliki izin/cuti yang disetujui hari ini.
        $approvedLeave = LeaveRequest::where('user_id', $user->id)
            ->where('status', 'disetujui')
            ->whereDate('start_date', '<=', Carbon::today())
            ->whereDate('end_date', '>=', Carbon::today())
            ->exists();

        if ($approvedLeave) {
            return back()->withErrors([
                'attendance' => 'Anda tidak dapat melakukan absensi karena pengajuan izin, sakit, atau cuti telah disetujui HRD untuk hari ini.'
            ]);
        }

        // Ambil data check-in hari ini.
        $attendance = Attendance::where('user_id', $user->id)
            ->whereDate('attendance_date', Carbon::today())
            ->first();

        if (!$attendance || !$attendance->check_in_at) {
            return back()->withErrors([
                'attendance' => 'Anda harus check-in terlebih dahulu.'
            ]);
        }

        if ($attendance->check_out_at) {
            return back()->withErrors([
                'attendance' => 'Anda sudah melakukan check-out hari ini.'
            ]);
        }

        // Validasi lokasi dan radius kantor.
        $result = $location->validate(
            (float) $data['latitude'],
            (float) $data['longitude']
        );

        if (!$result['valid']) {
            return back()->withErrors([
                'location' => $result['message']
            ]);
        }

        // Simpan data check-out.
        $attendance->update([
            'check_out_at' => now(),
            'check_out_latitude' => $data['latitude'],
            'check_out_longitude' => $data['longitude'],
            'check_out_distance' => $result['distance'],
            'check_out_face_verified' => true,
        ]);

        return redirect()
            ->route('dashboard')
            ->with('success', 'Check-out berhasil. ' . $result['message']);
    }
}
