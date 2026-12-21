<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Department;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $today = Carbon::today();

        /*
        |--------------------------------------------------------------------------
        | Dashboard Karyawan
        |--------------------------------------------------------------------------
        */

        if ($user->role === 'karyawan') {

            $attendance = Attendance::where('user_id', $user->id)
                ->whereDate('attendance_date', $today)
                ->first();

            $recent = Attendance::where('user_id', $user->id)
                ->whereDate('attendance_date', '<=', $today)
                ->latest('attendance_date')
                ->take(7)
                ->get();

            $approvedLeave = LeaveRequest::where('user_id', $user->id)
                ->where('status', 'disetujui')
                ->whereDate('start_date', '<=', $today)
                ->whereDate('end_date', '>=', $today)
                ->first();

            return view('dashboard.employee', compact(
                'attendance',
                'recent',
                'approvedLeave'
            ));
        }


        /*
        |--------------------------------------------------------------------------
        | Validasi Filter Dashboard HRD
        |--------------------------------------------------------------------------
        */

        $filters = $request->validate([
            'date' => ['nullable', 'date'],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'year' => ['nullable', 'integer', 'between:2000,2100'],
        ]);

        $selectedDate = $filters['date'] ?? null;
        $selectedMonth = $filters['month'] ?? null;
        $selectedYear = $filters['year'] ?? null;


        /*
        |--------------------------------------------------------------------------
        | Menentukan Periode Filter
        |--------------------------------------------------------------------------
        |
        | Prioritas:
        | 1. Tanggal spesifik
        | 2. Bulan dan tahun
        | 3. Tahun saja
        | 4. Default: hari ini
        |
        */

        if ($selectedDate) {

            $periodStart = Carbon::parse($selectedDate)->startOfDay();
            $periodEnd = Carbon::parse($selectedDate)->endOfDay();

            $periodLabel = Carbon::parse($selectedDate)
                ->translatedFormat('d F Y');

            $filterType = 'date';

        } elseif ($selectedMonth) {

            $year = $selectedYear ?: $today->year;

            $periodStart = Carbon::createFromDate(
                $year,
                $selectedMonth,
                1
            )->startOfMonth();

            $periodEnd = $periodStart->copy()->endOfMonth();

            $periodLabel = $periodStart->translatedFormat('F Y');

            $filterType = 'month';

        } elseif ($selectedYear) {

            $periodStart = Carbon::createFromDate(
                $selectedYear,
                1,
                1
            )->startOfYear();

            $periodEnd = $periodStart->copy()->endOfYear();

            $periodLabel = 'Tahun ' . $selectedYear;

            $filterType = 'year';

        } else {

            $periodStart = $today->copy()->startOfDay();
            $periodEnd = $today->copy()->endOfDay();

            $periodLabel = $today->translatedFormat('d F Y');

            $filterType = 'date';
            $selectedDate = $today->toDateString();
        }


        /*
        |--------------------------------------------------------------------------
        | Query Absensi Berdasarkan Periode
        |--------------------------------------------------------------------------
        */

        $attendanceQuery = Attendance::whereBetween(
            'attendance_date',
            [
                $periodStart->toDateString(),
                $periodEnd->toDateString()
            ]
        );


        /*
        |--------------------------------------------------------------------------
        | Statistik Dashboard HRD
        |--------------------------------------------------------------------------
        */

        $stats = [

            // Total karyawan aktif
            'employees' => User::where('role', 'karyawan')
                ->where('is_active', true)
                ->count(),

            // Total karyawan yang sudah check-in
            'present' => (clone $attendanceQuery)
                ->whereNotNull('check_in_at')
                ->count(),

            // Total karyawan terlambat
            'late' => (clone $attendanceQuery)
                ->whereNotNull('check_in_at')
                ->where('status', 'terlambat')
                ->count(),

            // Pengajuan yang masih menunggu persetujuan
            'pending' => LeaveRequest::where('status', 'menunggu')
                ->count(),

            // Pengajuan izin yang disetujui dan beririsan dengan periode
            'leave_today' => LeaveRequest::where('status', 'disetujui')
                ->whereDate('start_date', '<=', $periodEnd)
                ->whereDate('end_date', '>=', $periodStart)
                ->count(),

            // Total departemen aktif
            'departments' => Department::where('is_active', true)
                ->count(),
        ];


        /*
        |--------------------------------------------------------------------------
        | Data Absensi Berdasarkan Periode
        |--------------------------------------------------------------------------
        */

        $recent = Attendance::with('user.department')
            ->whereBetween(
                'attendance_date',
                [
                    $periodStart->toDateString(),
                    $periodEnd->toDateString()
                ]
            )
            ->whereNotNull('check_in_at')
            ->orderByDesc('attendance_date')
            ->orderByDesc('check_in_at')
            ->get();


        /*
        |--------------------------------------------------------------------------
        | Data Izin Berdasarkan Periode
        |--------------------------------------------------------------------------
        */

        $todayLeaves = LeaveRequest::with('user.department')
            ->where('status', 'disetujui')
            ->whereDate('start_date', '<=', $periodEnd)
            ->whereDate('end_date', '>=', $periodStart)
            ->orderBy('type')
            ->get();


        /*
        |--------------------------------------------------------------------------
        | Data Dropdown Filter
        |--------------------------------------------------------------------------
        */

        $availableYears = range(
            max(2020, $today->year - 5),
            $today->year + 1
        );

        return view('dashboard.management', compact(
            'stats',
            'recent',
            'todayLeaves',
            'today',
            'periodLabel',
            'periodStart',
            'periodEnd',
            'filterType',
            'selectedDate',
            'selectedMonth',
            'selectedYear',
            'availableYears'
        ));
    }
}
