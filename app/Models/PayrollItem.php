<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PayrollItem extends Model
{
    protected $fillable = [
        'payroll_run_id', 'employee_id', 'employee_name', 'employee_code', 'department_name',
        'monthly_salary', 'position_allowance', 'overtime_amount',
        'bpjs_health_active', 'bpjs_employment_active', 'bpjs_health_deduction', 'bpjs_jht_deduction',
        'scheduled_workdays', 'present_days', 'absence_days', 'daily_deduction',
        'total_deduction', 'gross_salary', 'net_salary', 'calculation_detail',
    ];

    protected function casts(): array
    {
        return [
            'calculation_detail' => 'array',
            'bpjs_health_active' => 'boolean',
            'bpjs_employment_active' => 'boolean',
        ];
    }

    public function run() { return $this->belongsTo(PayrollRun::class, 'payroll_run_id'); }
    public function employee() { return $this->belongsTo(User::class, 'employee_id'); }
}
