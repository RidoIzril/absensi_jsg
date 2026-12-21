<?php

namespace App\Console\Commands;

use App\Models\Attendance;
use App\Models\User;
use App\Notifications\AttendanceSystemNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class SendAttendanceReminders extends Command
{
    protected $signature = 'attendance:send-reminders';
    protected $description = 'Kirim pengingat check-in dan check-out kepada karyawan';

    public function handle(): int
    {
        $now = now();
        $today = $now->toDateString();
        $employees = User::where('role', 'karyawan')->where('is_active', true)->with('workSchedule')->get();

        foreach ($employees as $employee) {
            $schedule = $employee->workSchedule;
            if (!$schedule) continue;

            $workDays = array_map('intval', $schedule->work_days ?? []);
            if (!in_array((int) $now->dayOfWeekIso, $workDays, true)) continue;

            $checkInReminderAt = Carbon::parse($today . ' ' . $schedule->start_time)->subMinutes(15);
            $checkOutReminderAt = Carbon::parse($today . ' ' . $schedule->end_time);
            $attendance = Attendance::where('user_id', $employee->id)->whereDate('attendance_date', $today)->first();

            if ($now->between($checkInReminderAt, $checkInReminderAt->copy()->addMinute()) && (!$attendance || !$attendance->check_in_at)) {
                $this->notifyOnce($employee, 'reminder_checkin_' . $today, 'Pengingat check-in', 'Jadwal kerja Anda dimulai 15 menit lagi. Jangan lupa melakukan check-in.', route('dashboard'));
            }

            if ($now->between($checkOutReminderAt, $checkOutReminderAt->copy()->addMinute()) && $attendance?->check_in_at && !$attendance->check_out_at) {
                $this->notifyOnce($employee, 'reminder_checkout_' . $today, 'Pengingat check-out', 'Jam kerja telah berakhir. Jangan lupa melakukan check-out.', route('dashboard'));
            }
        }

        $this->info('Pengingat absensi selesai diproses.');
        return self::SUCCESS;
    }

    private function notifyOnce(User $user, string $key, string $title, string $message, string $url): void
    {
        $alreadySent = $user->notifications()->where('data->key', $key)->exists();
        if (!$alreadySent) {
            $notification = new AttendanceSystemNotification($title, $message, $url);
            $user->notify($notification);
            $latest = $user->notifications()->latest()->first();
            if ($latest) {
                $data = $latest->data;
                $data['key'] = $key;
                $latest->update(['data' => $data]);
            }
        }
    }
}
