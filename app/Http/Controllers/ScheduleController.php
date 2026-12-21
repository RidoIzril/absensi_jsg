<?php
namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\WorkSchedule;
use App\Notifications\AttendanceSystemNotification;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    public function index() {
        $departments = Department::with('workSchedules')->orderBy('name')->get();
        return view('schedules.index', compact('departments'));
    }

    public function store(Request $request, Department $department) {
        $data = $this->validated($request);
        $schedule = $department->workSchedules()->create($data);
        $this->notifyAffectedEmployees($schedule, 'Jadwal kerja baru', 'Jadwal ' . $schedule->name . ' telah ditambahkan untuk departemen ' . $department->name . '.');
        return back()->with('success', 'Shift/jadwal berhasil ditambahkan ke departemen '.$department->name.'.');
    }

    public function update(Request $request, WorkSchedule $schedule) {
        $data = $this->validated($request);
        $schedule->update($data);
        $this->notifyAffectedEmployees($schedule, 'Jadwal kerja diperbarui', 'Jadwal ' . $schedule->name . ' telah diperbarui oleh HRD.');
        return back()->with('success', 'Jadwal kerja berhasil diperbarui.');
    }

    public function destroy(WorkSchedule $schedule) {
        if ($schedule->users()->exists()) {
            return back()->withErrors(['schedule' => 'Jadwal masih digunakan karyawan. Pindahkan karyawan ke jadwal lain terlebih dahulu.']);
        }
        $schedule->delete();
        return back()->with('success', 'Jadwal kerja berhasil dihapus.');
    }

    private function notifyAffectedEmployees(WorkSchedule $schedule, string $title, string $message): void
    {
        $schedule->load('users');
        foreach ($schedule->users as $employee) {
            $employee->notify(new AttendanceSystemNotification($title, $message, route('calendar.index')));
        }
    }

    private function validated(Request $request): array {
        return $request->validate([
            'name' => 'required|string|max:100',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|different:start_time',
            'late_tolerance_minutes' => 'required|integer|min:0|max:180',
            'work_days' => 'required|array|min:1',
            'work_days.*' => 'in:1,2,3,4,5,6,7',
        ]);
    }
}
