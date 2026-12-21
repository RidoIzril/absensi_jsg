<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PayrollRun extends Model
{
    protected $fillable = ['year', 'month', 'status', 'created_by', 'finalized_at'];
    protected function casts(): array { return ['finalized_at' => 'datetime']; }
    public function items() { return $this->hasMany(PayrollItem::class); }
    public function getPeriodLabelAttribute(): string
    {
        return \Carbon\Carbon::create($this->year, $this->month, 1)->translatedFormat('F Y');
    }
}
