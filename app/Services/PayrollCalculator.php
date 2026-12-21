<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class PayrollCalculator
{
    public function __construct(private WorkScheduleResolver $scheduleResolver) {}

    public function calculate(User $employee, int $year, int $month): array
    {
        $start = Carbon::create($year, $month, 1)->startOfDay();
        $end = $start->copy()->endOfMonth()->startOfDay();

        $attendanceDates = Attendance::where('user_id', $employee->id)
            ->whereBetween('attendance_date', [$start->toDateString(), $end->toDateString()])
            ->whereNotNull('check_in_at')
            ->pluck('attendance_date')
            ->map(fn ($date) => Carbon::parse($date)->toDateString())
            ->unique()->flip();

        $scheduledDates = $presentDates = $nationalHolidays = [];
        foreach (CarbonPeriod::create($start, $end) as $date) {
            $key = $date->toDateString();
            $resolved = $this->scheduleResolver->forDate($employee, $date);
            if ($resolved['is_national_holiday']) { $nationalHolidays[] = $key; continue; }
            if (!$resolved['is_workday']) continue;
            $scheduledDates[$key] = true;
            if (isset($attendanceDates[$key])) $presentDates[$key] = true;
        }

        $scheduledDateList = array_keys($scheduledDates);
        $presentDateList = array_keys($presentDates);
        $absenceDateList = array_values(array_diff($scheduledDateList, $presentDateList));
        $salary = (float) ($employee->monthly_salary ?? 0);
        $daily = round($salary / 25, 2);
        $absenceDeduction = round($daily * count($absenceDateList), 2);
        $allowance = (float) ($employee->position_allowance ?? 0);
        $health = (bool) ($employee->bpjs_health_active ?? false) ? round($salary * 0.01, 2) : 0;
        $jht = (bool) ($employee->bpjs_employment_active ?? false) ? round($salary * 0.02, 2) : 0;
        $gross = round($salary + $allowance, 2);
        $deductions = round($absenceDeduction + $health + $jht, 2);

        return [
            'monthly_salary' => $salary,
            'position_allowance' => $allowance,
            'overtime_amount' => 0,
            'bpjs_health_active' => (bool) ($employee->bpjs_health_active ?? false),
            'bpjs_employment_active' => (bool) ($employee->bpjs_employment_active ?? false),
            'bpjs_health_deduction' => $health,
            'bpjs_jht_deduction' => $jht,
            'scheduled_workdays' => count($scheduledDateList),
            'present_days' => count($presentDateList),
            'absence_days' => count($absenceDateList),
            'daily_deduction' => $daily,
            'total_deduction' => $deductions,
            'gross_salary' => $gross,
            'net_salary' => max(0, round($gross - $deductions, 2)),
            'calculation_detail' => [
                'period_start' => $start->toDateString(), 'period_end' => $end->toDateString(),
                'scheduled_dates' => $scheduledDateList, 'present_dates' => $presentDateList,
                'absence_dates' => $absenceDateList, 'national_holidays' => $nationalHolidays,
                'bpjs_wage_base' => 'monthly_salary_only',
                'note' => 'Periode kalender penuh. Tanggal hadir dihitung unik; hari libur nasional aktif dikecualikan. Potongan absen = gaji pokok / 25 x hari absen. BPJS dihitung dari gaji pokok saja.',
            ],
        ];
    }
}
