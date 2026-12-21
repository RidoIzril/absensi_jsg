<?php

namespace App\Http\Controllers;

use App\Models\LeaveRequest;
use App\Models\User;
use App\Notifications\AttendanceSystemNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class LeaveRequestController extends Controller
{
    public function index(Request $request)
    {
        $query = LeaveRequest::with([
            'user.department',
            'reviewer'
        ])->latest();

        // Karyawan hanya dapat melihat pengajuan miliknya.
        if ($request->user()->role === 'karyawan') {
            $query->where('user_id', $request->user()->id);
        }

        // Filter status untuk Admin dan HRD.
        if (
            $request->filled('status') &&
            $request->user()->isManagement()
        ) {
            $query->where('status', $request->status);
        }

        // Menampilkan izin yang berlaku hari ini.
        if (
            $request->boolean('active_today') &&
            $request->user()->isManagement()
        ) {
            $today = now()->toDateString();

            $query->where('status', 'disetujui')
                ->whereDate('start_date', '<=', $today)
                ->whereDate('end_date', '>=', $today);
        }

        $requests = $query->paginate(12)->withQueryString();

        return view('leaves.index', compact('requests'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'type' => [
                'required',
                Rule::in(['izin', 'sakit', 'cuti'])
            ],

            'start_date' => [
                'required',
                'date'
            ],

            'end_date' => [
                'required',
                'date',
                'after_or_equal:start_date'
            ],

            'reason' => [
                'required',
                'string',
                'max:1000'
            ],

            'doctor_letter' => [
                'required_if:type,sakit',
                'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:5120'
            ],

        ], [
            'doctor_letter.required_if' =>
                'Surat keterangan dokter wajib dilampirkan untuk pengajuan sakit.',

            'doctor_letter.mimes' =>
                'Surat dokter harus berformat PDF, JPG, JPEG, atau PNG.',

            'doctor_letter.max' =>
                'Ukuran surat dokter maksimal 5 MB.',
        ]);

        // Simpan surat dokter di storage private.
        if ($request->hasFile('doctor_letter')) {
            $data['doctor_letter_path'] = $request
                ->file('doctor_letter')
                ->store('doctor-letters', 'local');
        }

        unset($data['doctor_letter']);

        // Data pengajuan ditentukan oleh server.
        $data['user_id'] = $request->user()->id;
        $data['status'] = 'menunggu';

        $leave = LeaveRequest::create($data);

        User::where('role', 'hrd')->where('is_active', true)->get()->each(function ($hrd) use ($request, $leave) {
            $hrd->notify(new AttendanceSystemNotification(
                'Pengajuan izin baru',
                $request->user()->name . ' mengajukan ' . $leave->type . ' untuk tanggal ' . $leave->start_date->format('d/m/Y') . ' sampai ' . $leave->end_date->format('d/m/Y') . '.',
                route('leaves.index')
            ));
        });

        return back()->with(
            'success',
            'Pengajuan berhasil dikirim.'
        );
    }

    public function downloadAttachment(
        Request $request,
        LeaveRequest $leave
    ) {
        $user = $request->user();

        // Karyawan hanya boleh mengakses lampirannya sendiri.
        if (
            !$user->isManagement() &&
            $leave->user_id !== $user->id
        ) {
            abort(403, 'Anda tidak memiliki akses ke dokumen ini.');
        }

        if (!$leave->doctor_letter_path) {
            abort(404, 'Lampiran surat dokter tidak ditemukan.');
        }

        if (!Storage::disk('local')->exists($leave->doctor_letter_path)) {
            abort(404, 'File surat dokter tidak ditemukan.');
        }

        $filename = 'surat-dokter-' .
            $leave->user->employee_code . '-' .
            $leave->id . '.' .
            pathinfo($leave->doctor_letter_path, PATHINFO_EXTENSION);

        return Storage::disk('local')->download(
            $leave->doctor_letter_path,
            $filename
        );
    }

    public function review(Request $request, LeaveRequest $leave)
    {
        $data = $request->validate([
            'status' => 'required|in:disetujui,ditolak',
            'review_note' => 'nullable|string|max:500'
        ]);

        $leave->update($data + [
            'reviewed_by' => $request->user()->id
        ]);

        $leave->user->notify(new AttendanceSystemNotification(
            'Pengajuan ' . $leave->type . ' ' . $leave->status,
            'Pengajuan Anda untuk tanggal ' . $leave->start_date->format('d/m/Y') . ' sampai ' . $leave->end_date->format('d/m/Y') . ' telah ' . $leave->status . '.',
            route('leaves.index')
        ));

        return back()->with(
            'success',
            'Status pengajuan diperbarui.'
        );
    }
}
