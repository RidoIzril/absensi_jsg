<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Department;
use App\Models\EmployeeWeeklyShift;
use App\Models\Holiday;
use App\Models\User;
use App\Models\WorkSchedule;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PayrollTestSeeder extends Seeder
{
    /**
     * Data demo untuk menguji payroll Desember 2026:
     * periode 2026-12-01 s.d. 2026-12-31 (inklusif).
     *
     * Seeder ini idempotent: dapat dijalankan ulang tanpa menggandakan data.
     */
    public function run(): void
    {
        $singleDepartment = Department::updateOrCreate(
            ['code' => 'PAYROLL-SINGLE'],
            [
                'name' => 'Demo Payroll Single Shift',
                'description' => 'Departemen khusus data pengujian payroll.',
                'is_active' => true,
                'schedule_mode' => 'single',
            ]
        );

        $multiDepartment = Department::updateOrCreate(
            ['code' => 'PAYROLL-MULTI'],
            [
                'name' => 'Demo Payroll Multi Shift',
                'description' => 'Departemen khusus data pengujian payroll multishift.',
                'is_active' => true,
                'schedule_mode' => 'multi',
            ]
        );

        $singleShift = WorkSchedule::updateOrCreate(
            ['department_id' => $singleDepartment->id, 'name' => 'Demo Office'],
            [
                'start_time' => '08:00:00',
                'end_time' => '17:00:00',
                'late_tolerance_minutes' => 10,
                'work_days' => [1, 2, 3, 4, 5],
            ]
        );

        $morningShift = WorkSchedule::updateOrCreate(
            ['department_id' => $multiDepartment->id, 'name' => 'Demo Shift Pagi'],
            [
                'start_time' => '08:00:00',
                'end_time' => '12:00:00',
                'late_tolerance_minutes' => 10,
                'work_days' => [1, 2, 3, 4, 5],
            ]
        );

        $afternoonShift = WorkSchedule::updateOrCreate(
            ['department_id' => $multiDepartment->id, 'name' => 'Demo Shift Siang'],
            [
                'start_time' => '13:00:00',
                'end_time' => '17:00:00',
                'late_tolerance_minutes' => 10,
                'work_days' => [1, 2, 3, 4, 5],
            ]
        );

        $singleEmployee = User::updateOrCreate(
            ['email' => 'payroll.single.demo@jsg.test'],
            [
                'name' => 'Demo Payroll Single',
                'password' => Hash::make('Password123!'),
                'role' => 'karyawan',
                'employee_code' => 'PAY-SINGLE-01',
                'department_id' => $singleDepartment->id,
                'position' => 'Staff Demo',
                'work_schedule_id' => $singleShift->id,
                'monthly_salary' => 2500000,
                'can_multishift' => false,
                'is_active' => true,
            ]
        );

        $multiEmployee = User::updateOrCreate(
            ['email' => 'payroll.multi.demo@jsg.test'],
            [
                'name' => 'Demo Payroll Multi',
                'password' => Hash::make('Password123!'),
                'role' => 'karyawan',
                'employee_code' => 'PAY-MULTI-01',
                'department_id' => $multiDepartment->id,
                'position' => 'Staff Demo',
                'work_schedule_id' => $morningShift->id,
                'monthly_salary' => 3000000,
                'can_multishift' => true,
                'is_active' => true,
            ]
        );

        // Multi-shift: dua shift pada hari kerja yang sama. Payroll tetap 1 tanggal.
        EmployeeWeeklyShift::where('user_id', $multiEmployee->id)->delete();
        foreach ([1, 2, 3, 4, 5] as $weekday) {
            EmployeeWeeklyShift::create([
                'user_id' => $multiEmployee->id,
                'work_schedule_id' => $morningShift->id,
                'day_of_week' => $weekday,
                'shift_order' => 1,
            ]);
            EmployeeWeeklyShift::create([
                'user_id' => $multiEmployee->id,
                'work_schedule_id' => $afternoonShift->id,
                'day_of_week' => $weekday,
                'shift_order' => 2,
            ]);
        }

        // Hari libur nasional tepat pada tanggal batas akhir yang ikut dihitung.
        Holiday::firstOrCreate(
            ['date' => '2027-01-01', 'type' => 'nasional'],
            [
                'name' => 'Tahun Baru 2027 (Data Demo)',
                'description' => 'Data uji untuk memastikan tanggal akhir periode inklusif tetapi tidak menjadi hari kerja payroll.',
                'is_active' => true,
            ]
        );

        // Bersihkan attendance fixture untuk dua akun demo pada rentang uji.
        Attendance::whereIn('user_id', [$singleEmployee->id, $multiEmployee->id])
            ->whereBetween('attendance_date', ['2026-12-01', '2026-12-31'])
            ->delete();

        // Beberapa tanggal hadir. Tanggal kerja lainnya tetap menjadi absen.
        $presentDatesSingle = [
            '2026-12-01', '2026-12-02', '2026-12-03', '2026-12-07',
            '2026-12-08', '2026-12-09', '2026-12-10', '2026-12-11',
        ];

        $presentDatesMulti = [
            '2026-12-01', '2026-12-03', '2026-12-04', '2026-12-07',
            '2026-12-08', '2026-12-10', '2026-12-14',
            // Attendance pada hari libur nasional tidak menambah hari hadir payroll reguler.
            '2026-12-25',
        ];

        foreach ($presentDatesSingle as $date) {
            $this->createAttendance($singleEmployee, $date);
        }

        foreach ($presentDatesMulti as $date) {
            $this->createAttendance($multiEmployee, $date);
        }
    }

    private function createAttendance(User $employee, string $date): void
    {
        Attendance::create([
            'user_id' => $employee->id,
            'attendance_date' => $date,
            'check_in_at' => $date . ' 08:00:00',
            'check_out_at' => $date . ' 17:00:00',
            'status' => 'hadir',
            'notes' => 'SEEDER PAYROLL DEMO - data pengujian, bukan absensi aktual.',
        ]);
    }
}
