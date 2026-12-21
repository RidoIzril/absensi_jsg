<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\WorkSchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EmployeeWeeklyShiftController extends Controller
{
    public function edit(User $employee)
    {
        abort_unless($employee->role === 'karyawan', 404);
        abort_unless($employee->department?->schedule_mode === 'multi', 404);
        $employee->load('department', 'weeklyShifts.workSchedule');
        $schedules = WorkSchedule::where('department_id', $employee->department_id)->orderBy('name')->get();
        return view('employees.weekly-shifts', compact('employee', 'schedules'));
    }

    public function update(Request $request, User $employee)
    {
        abort_unless($employee->role === 'karyawan', 404);
        abort_unless($employee->department?->schedule_mode === 'multi', 422, 'Departemen bukan mode Multi-shift.');

        $data = $request->validate([
            'weekly_shifts' => ['nullable', 'array'],
            'weekly_shifts.*' => ['nullable', 'array'],
            'weekly_shifts.*.*' => ['integer', 'distinct', 'exists:work_schedules,id'],
        ]);

        $allowed = WorkSchedule::where('department_id', $employee->department_id)->pluck('id')->map(fn ($id) => (int) $id)->all();

        foreach (($data['weekly_shifts'] ?? []) as $day => $ids) {
            if (!in_array((int) $day, range(1, 7), true)) {
                throw ValidationException::withMessages(['weekly_shifts' => 'Hari yang dipilih tidak valid.']);
            }
            $ids = $ids ?? [];
            if (count($ids) > 1 && !$employee->can_multishift) {
                throw ValidationException::withMessages(['weekly_shifts' => 'Karyawan ini hanya diizinkan memilih satu shift per hari. Aktifkan opsi multishift terlebih dahulu jika diperlukan.']);
            }
            foreach ($ids as $id) {
                if (!in_array((int) $id, $allowed, true)) {
                    throw ValidationException::withMessages(['weekly_shifts' => 'Shift harus berasal dari departemen karyawan.']);
                }
            }
        }

        DB::transaction(function () use ($employee, $data) {
            $employee->weeklyShifts()->delete();
            foreach (($data['weekly_shifts'] ?? []) as $day => $ids) {
                foreach (array_values($ids ?? []) as $index => $scheduleId) {
                    $employee->weeklyShifts()->create([
                        'work_schedule_id' => $scheduleId,
                        'day_of_week' => (int) $day,
                        'shift_order' => $index + 1,
                    ]);
                }
            }
        });

        return redirect()->route('employees.index')->with('success', 'Jadwal mingguan berhasil disimpan.');
    }
}
