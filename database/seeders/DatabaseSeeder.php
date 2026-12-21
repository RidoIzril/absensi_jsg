<?php
namespace Database\Seeders;

use App\Models\Department;
use App\Models\OfficeSetting;
use App\Models\User;
use App\Models\WorkSchedule;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $it = Department::firstOrCreate(['code'=>'IT'],['name'=>'Information Technology','description'=>'Departemen IT']);
        $hr = Department::firstOrCreate(['code'=>'HR'],['name'=>'Human Resources','description'=>'Departemen HR']);
        $itRegular = WorkSchedule::firstOrCreate(['department_id'=>$it->id,'name'=>'Reguler'],['start_time'=>'08:00','end_time'=>'17:00','late_tolerance_minutes'=>10,'work_days'=>[1,2,3,4,5]]);
        WorkSchedule::firstOrCreate(['department_id'=>$it->id,'name'=>'Shift Malam'],['start_time'=>'16:00','end_time'=>'23:00','late_tolerance_minutes'=>10,'work_days'=>[1,2,3,4,5]]);
        WorkSchedule::firstOrCreate(['department_id'=>$hr->id,'name'=>'Reguler'],['start_time'=>'08:00','end_time'=>'17:00','late_tolerance_minutes'=>10,'work_days'=>[1,2,3,4,5]]);
        OfficeSetting::firstOrCreate(['id'=>1],['name'=>'Kantor Utama','latitude'=>-7.2575,'longitude'=>112.7521,'radius_meters'=>100]);
        User::firstOrCreate(['email'=>'admin@absensijsg.test'],[
            'name'=>'Administrator','password'=>Hash::make('password'),'role'=>'admin',
            'employee_code'=>'ADM001','department_id'=>$it->id,'work_schedule_id'=>$itRegular->id,'position'=>'Administrator','is_active'=>true
        ]);
        User::firstOrCreate(['email'=>'hrd@absensijsg.test'],[
            'name'=>'HRD JSG','password'=>Hash::make('password'),'role'=>'hrd',
            'employee_code'=>'HRD001','department_id'=>$hr->id,'position'=>'HRD','is_active'=>true
        ]);
        User::firstOrCreate(['email'=>'karyawan@absensijsg.test'],[
            'name'=>'Karyawan Demo','password'=>Hash::make('password'),'role'=>'karyawan',
            'employee_code'=>'EMP001','department_id'=>$it->id,'work_schedule_id'=>$itRegular->id,'position'=>'Staff IT','is_active'=>true
        ]);
    }
}
