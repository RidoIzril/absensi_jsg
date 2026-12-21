<?php

namespace App\Notifications;

use App\Models\PayrollItem;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PayrollFinalizedNotification extends Notification
{
    use Queueable;

    public function __construct(public PayrollItem $item) {}

    public function via(object $notifiable): array { return ['database']; }

    public function toArray(object $notifiable): array
    {
        $period = $this->item->run->period_label;
        return [
            'title' => 'Slip gaji tersedia',
            'message' => "Slip gaji periode {$period} sudah diterbitkan.",
            'url' => route('employee.payroll.slip', $this->item->id),
            'payroll_item_id' => $this->item->id,
        ];
    }
}
