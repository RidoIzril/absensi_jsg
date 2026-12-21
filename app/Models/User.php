<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'role', 'employee_code', 'department_id',
        'position', 'phone', 'work_schedule_id', 'is_active', 'monthly_salary',
        'position_allowance', 'bpjs_health_active', 'bpjs_employment_active', 'can_multishift',
    ];

    protected $hidden = ['password', 'remember_token', 'face_descriptor'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime', 'password' => 'hashed',
            'is_active' => 'boolean', 'can_multishift' => 'boolean',
            'monthly_salary' => 'decimal:2', 'position_allowance' => 'decimal:2',
            'bpjs_health_active' => 'boolean', 'bpjs_employment_active' => 'boolean',
            'face_descriptor' => 'encrypted:array', 'face_registered_at' => 'datetime',
            'face_consent_at' => 'datetime',
        ];
    }

    public function department() { return $this->belongsTo(Department::class); }
    public function workSchedule() { return $this->belongsTo(WorkSchedule::class); }
    public function attendances() { return $this->hasMany(Attendance::class); }
    public function leaveRequests() { return $this->hasMany(LeaveRequest::class); }
    public function weeklyShifts() { return $this->hasMany(EmployeeWeeklyShift::class, 'user_id'); }
    public function isManagement(): bool { return in_array($this->role, ['admin', 'hrd'], true); }
    public function loginLogs() { return $this->hasMany(LoginLog::class); }
    public function payrollItems() { return $this->hasMany(PayrollItem::class, 'employee_id'); }
}
