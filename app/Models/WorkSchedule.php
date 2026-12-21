<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class WorkSchedule extends Model
{
    protected $fillable = ['department_id','name','start_time','end_time','late_tolerance_minutes','work_days'];
    protected function casts(): array { return ['work_days'=>'array']; }
    public function department() { return $this->belongsTo(Department::class); }
    public function users() { return $this->hasMany(User::class); }
}
