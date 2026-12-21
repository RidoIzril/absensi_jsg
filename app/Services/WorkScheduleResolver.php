<?php

namespace App\Services;

use App\Models\Holiday;
use App\Models\User;
use Carbon\Carbon;

class WorkScheduleResolver
{
    public function forDate(User $employee, Carbon $date): array
    {
        $date = $date->copy()->startOfDay();

        // Hanya hari libur nasional yang aktif menjadi tanggal merah otomatis.
        $isNationalHoliday = Holiday::active()
            ->where('type', 'nasional')
            ->whereDate('date', $date->toDateString())
            ->exists();

        if ($isNationalHoliday) {
            return [
                'is_workday' => false,
                'is_national_holiday' => true,
                'shifts' => collect(),
            ];
        }

        $department = $employee->department;
        if (!$department) {
            return ['is_workday' => false, 'is_national_holiday' => false, 'shifts' => collect()];
        }

        if ($department->schedule_mode === 'multi') {
            $shifts = $employee->weeklyShifts()
                ->with('workSchedule')
                ->where('day_of_week', $date->dayOfWeekIso)
                ->orderBy('shift_order')
                ->get()
                ->pluck('workSchedule')
                ->filter();

            return [
                'is_workday' => $shifts->isNotEmpty(),
                'is_national_holiday' => false,
                'shifts' => $shifts,
            ];
        }

        // Single shift: otomatis Senin-Jumat, Sabtu-Minggu libur.
        if ($date->dayOfWeekIso > 5) {
            return ['is_workday' => false, 'is_national_holiday' => false, 'shifts' => collect()];
        }

        $shift = $employee->workSchedule;
        if (!$shift || (int) $shift->department_id !== (int) $department->id) {
            $shift = $department->workSchedules()->orderBy('id')->first();
        }

        return [
            'is_workday' => (bool) $shift,
            'is_national_holiday' => false,
            'shifts' => $shift ? collect([$shift]) : collect(),
        ];
    }
}
