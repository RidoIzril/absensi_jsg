<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\User;
use App\Models\WorkSchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class EmployeeController extends Controller
{
    public function index()
    {
        $employees = User::with(['department', 'workSchedule', 'weeklyShifts.workSchedule'])
            ->where('role', 'karyawan')->latest()->paginate(12);
        return view('employees.index', compact('employees'));
    }

    public function create()
    {
        $departments = Department::where('is_active', true)->orderBy('name')->get();
        $schedules = WorkSchedule::with('department')->orderBy('department_id')->orderBy('name')->get();
        $weeklyAssignments = collect();
        return view('employees.form', compact('departments', 'schedules', 'weeklyAssignments'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, true);
        $weekly = $data['weekly_shifts'] ?? [];
        unset($data['weekly_shifts']);
        $data['role'] = 'karyawan';
        $data['password'] = Hash::make($data['password']);
        $data['is_active'] = true;
        $employee = User::create($data);
        $this->syncWeeklyShifts($employee, $weekly);

        return redirect()->route('employees.index')->with('success', 'Karyawan berhasil ditambahkan.');
    }

    public function edit(User $employee)
    {
        $departments = Department::where('is_active', true)->orderBy('name')->get();
        $schedules = WorkSchedule::with('department')->orderBy('department_id')->orderBy('name')->get();
        $weeklyAssignments = $employee->weeklyShifts->groupBy('day_of_week')
            ->map(fn ($rows) => $rows->pluck('work_schedule_id')->map(fn ($id) => (string) $id)->all());
        return view('employees.form', compact('employee', 'departments', 'schedules', 'weeklyAssignments'));
    }

    public function update(Request $request, User $employee)
    {
        $data = $this->validated($request, false, $employee);
        $weekly = $data['weekly_shifts'] ?? [];
        unset($data['weekly_shifts']);
        $employee->update($data);
        $this->syncWeeklyShifts($employee, $weekly);

        return redirect()->route('employees.index')->with('success', 'Data karyawan diperbarui.');
    }

    public function destroy(User $employee)
    {
        if ($employee->role !== 'karyawan') abort(404);
        if ($employee->id === auth()->id()) {
            return back()->withErrors(['delete' => 'Anda tidak dapat menghapus akun sendiri.']);
        }
        $employee->delete();
        return redirect()->route('employees.index')->with('success', 'Data karyawan berhasil dihapus.');
    }

    private function validated(Request $request, bool $creating, ?User $employee = null): array
    {
        $uniqueEmail = 'unique:users,email' . ($employee ? ',' . $employee->id : '');
        $uniqueCode = 'unique:users,employee_code' . ($employee ? ',' . $employee->id : '');
        $rules = [
            'name' => 'required|string|max:120',
            'email' => ['required', 'email', $uniqueEmail],
            'employee_code' => ['required', 'string', 'max:40', $uniqueCode],
            'department_id' => 'required|exists:departments,id',
            'work_schedule_id' => 'nullable|exists:work_schedules,id',
            'position' => 'nullable|string|max:100',
            'monthly_salary' => 'required|numeric|min:0|max:999999999999.99',
            'position_allowance' => 'nullable|numeric|min:0|max:999999999999.99',
            'bpjs_health_active' => 'nullable|boolean',
            'bpjs_employment_active' => 'nullable|boolean',
            'can_multishift' => 'nullable|boolean',
            'weekly_shifts' => 'nullable|array',
            'weekly_shifts.*' => 'nullable|array',
            'weekly_shifts.*.*' => 'integer|exists:work_schedules,id',
        ];
        if ($creating) $rules['password'] = 'required|string|min:8';
        $data = $request->validate($rules);
        $data['can_multishift'] = $request->boolean('can_multishift');
        $data['position_allowance'] = (float) ($data['position_allowance'] ?? 0);
        $data['bpjs_health_active'] = $request->boolean('bpjs_health_active');
        $data['bpjs_employment_active'] = $request->boolean('bpjs_employment_active');

        if (!empty($data['work_schedule_id']) && !WorkSchedule::where('id', $data['work_schedule_id'])->where('department_id', $data['department_id'])->exists()) {
            throw ValidationException::withMessages(['work_schedule_id' => 'Jadwal harus berasal dari departemen yang dipilih.']);
        }

        foreach (($data['weekly_shifts'] ?? []) as $day => $scheduleIds) {
            if (!in_array((int) $day, range(1, 7), true)) {
                throw ValidationException::withMessages(['weekly_shifts' => 'Hari kerja tidak valid.']);
            }
            if (!$data['can_multishift'] && count(array_unique($scheduleIds ?? [])) > 1) {
                throw ValidationException::withMessages(['weekly_shifts' => 'Karyawan ini tidak diizinkan memiliki lebih dari satu shift dalam satu hari.']);
            }
            $validCount = WorkSchedule::whereIn('id', $scheduleIds ?? [])
                ->where('department_id', $data['department_id'])->count();
            if ($validCount !== count(array_unique($scheduleIds ?? []))) {
                throw ValidationException::withMessages(['weekly_shifts' => 'Semua shift harus berasal dari departemen karyawan.']);
            }
        }
        return $data;
    }

    private function syncWeeklyShifts(User $employee, array $weekly): void
    {
        $employee->weeklyShifts()->delete();
        foreach ($weekly as $day => $scheduleIds) {
            foreach (array_values(array_unique($scheduleIds ?? [])) as $index => $scheduleId) {
                $employee->weeklyShifts()->create([
                    'work_schedule_id' => $scheduleId,
                    'day_of_week' => (int) $day,
                    'shift_order' => $index + 1,
                ]);
            }
        }
    }
}
