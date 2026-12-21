<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeWeeklyShift extends Model
{
    protected $fillable = ['user_id', 'work_schedule_id', 'day_of_week', 'shift_order'];

    public function employee()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function workSchedule()
    {
        return $this->belongsTo(WorkSchedule::class);
    }
}
