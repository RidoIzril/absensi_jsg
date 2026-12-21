<?php

namespace App\Http\Controllers;

use App\Services\HolidaySyncService;
use App\Models\Attendance;
use App\Models\Department;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AttendanceCalendarController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        // Bulan yang dipilih.
        $month = $request->input('month', now()->format('Y-m'));

        try {
            $start = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        } catch (\Throwable $e) {
            $start = now()->startOfMonth();
            $month = $start->format('Y-m');
        }

        $end = $start->copy()->endOfMonth();

        $selectedEmployee = null;
        $employees = collect();
        $departments = collect();

        // Pilih karyawan jika yang membuka adalah management.
        if ($user->isManagement()) {
            $departments = Department::where('is_active', true)
                ->orderBy('name')
                ->get();

            $employeeQuery = User::where('role', 'karyawan')
                ->where('is_active', true)
                ->with(['department', 'workSchedule']);

            if ($request->filled('department_id')) {
                $employeeQuery->where(
                    'department_id',
                    $request->integer('department_id')
                );
            }

            $employees = $employeeQuery->orderBy('name')->get();

            $selectedEmployee = $employees->firstWhere(
                'id',
                $request->integer('employee_id')
            );

            if (!$selectedEmployee && $employees->isNotEmpty()) {
                $selectedEmployee = $employees->first();
            }
        } else {
            $selectedEmployee = $user->load([
                'department',
                'workSchedule',
            ]);
        }

        // Riwayat kalender dimulai sejak akun karyawan dibuat.
        $accountStart = $selectedEmployee?->created_at?->copy()->startOfDay();

        $minMonth = $accountStart?->format('Y-m');

        if ($accountStart && $start->lt($accountStart->copy()->startOfMonth())) {
            $start = $accountStart->copy()->startOfMonth();
            $end = $start->copy()->endOfMonth();
            $month = $start->format('Y-m');
        }

        // Sinkronisasi hari libur otomatis dari API.
        app(HolidaySyncService::class)->syncYear($start->year);

        // Inisialisasi data.
        $attendances = collect();
        $leaves = collect();

        if ($selectedEmployee) {

            // Data absensi.
            $attendances = Attendance::where(
                'user_id',
                $selectedEmployee->id
            )
                ->whereBetween('attendance_date', [
                    $start->toDateString(),
                    $end->toDateString()
                ])
                ->get()
                ->keyBy(fn ($item) => $item->attendance_date->format('Y-m-d'));

            // Data izin, sakit, dan cuti yang sudah disetujui.
            $leaves = LeaveRequest::where(
                'user_id',
                $selectedEmployee->id
            )
                ->where('status', 'disetujui')
                ->whereDate('start_date', '<=', $end->toDateString())
                ->whereDate('end_date', '>=', $start->toDateString())
                ->get();
        }

        // Data hari libur berlaku untuk seluruh karyawan.
        $holidays = Holiday::where('is_active', true)
            ->whereBetween('date', [
                $start->toDateString(),
                $end->toDateString()
            ])
            ->orderByRaw("
                CASE
                    WHEN type = 'nasional' THEN 1
                    WHEN type = 'cuti_bersama' THEN 2
                    ELSE 3
                END
            ")
            ->get()
            ->keyBy(fn ($item) => Carbon::parse($item->date)->format('Y-m-d'));

        // Rentang kalender.
        $calendarStart = $start->copy()->startOfWeek(Carbon::SUNDAY);
        $calendarEnd = $end->copy()->endOfWeek(Carbon::SATURDAY);

        $days = [];

        for (
            $date = $calendarStart->copy();
            $date->lte($calendarEnd);
            $date->addDay()
        ) {
            $key = $date->format('Y-m-d');

            $attendance = $attendances->get($key);

            // Cari pengajuan yang disetujui pada tanggal ini.
            $leave = $leaves->first(
                fn ($item) => $date->betweenIncluded(
                    Carbon::parse($item->start_date),
                    Carbon::parse($item->end_date)
                )
            );

            // Cari hari libur pada tanggal ini.
            $holiday = $holidays->get($key);

            $status = null;

            $isBeforeAccount = $accountStart && $date->lt($accountStart);

            if (!$isBeforeAccount) {

                // Prioritas 1: izin, sakit, atau cuti yang disetujui.
                if ($leave) {
                    $status = $leave->type;
                }

                // Prioritas 2: absensi.
                elseif ($attendance) {
                    $status = $attendance->status === 'terlambat'
                        ? 'terlambat'
                        : 'hadir';
                }

                // Prioritas 3: hari libur.
                elseif ($holiday) {
                    $status = 'libur';
                }

                // Prioritas 4: jadwal kerja dan alpha.
                elseif ($date->isPast() || $date->isToday()) {

                    $workDays = $selectedEmployee?->workSchedule?->work_days ?? [];

                    $weekday = (string) $date->dayOfWeekIso;

                    $status = in_array(
                        $weekday,
                        array_map('strval', $workDays),
                        true
                    ) ? 'alpha' : 'libur';
                }
            }

            $days[] = [
                'date' => $date->copy(),
                'in_month' => $date->month === $start->month,
                'before_account' => $isBeforeAccount,
                'status' => $status,
                'attendance' => $attendance,
                'leave' => $leave,
                'holiday' => $holiday,
            ];
        }

        return view('calendar.index', compact(
            'start',
            'month',
            'days',
            'employees',
            'departments',
            'selectedEmployee',
            'minMonth',
            'accountStart'
        ));
    }
}
