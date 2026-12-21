<?php
use Illuminate\Support\Facades\Artisan;
Artisan::command('app:about-absensi', function () {
    $this->comment('Absensi JSG - Sistem Absensi Karyawan');
})->purpose('Display application information');
