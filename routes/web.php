<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\OfficeSettingController;
use App\Http\Controllers\LeaveRequestController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\AttendanceCalendarController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\FaceController;
use App\Http\Controllers\HolidayController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\EmployeePayrollController;


/*
|--------------------------------------------------------------------------
| Halaman Utama
|--------------------------------------------------------------------------
*/

Route::redirect('/', '/dashboard');


/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->name('login.post');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');


/*
|--------------------------------------------------------------------------
| Semua Pengguna yang Sudah Login
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Dashboard
    |--------------------------------------------------------------------------
    */

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');


    /*
    |--------------------------------------------------------------------------
    | Pengaturan Akun
    |--------------------------------------------------------------------------
    */

    Route::get('/account', [AccountController::class, 'edit'])
        ->name('account.edit');

    Route::put('/account/password', [AccountController::class, 'updatePassword'])
        ->name('account.password.update');


    /*
    |--------------------------------------------------------------------------
    | Notifikasi
    |--------------------------------------------------------------------------
    */

    Route::prefix('notifications')
        ->name('notifications.')
        ->group(function () {
            Route::get('/', [NotificationController::class, 'index'])
                ->name('index');

            Route::get('/{id}/read', [NotificationController::class, 'read'])
                ->name('read');

            Route::post('/read-all', [NotificationController::class, 'readAll'])
                ->name('read-all');
        });


    /*
    |--------------------------------------------------------------------------
    | Data Absensi
    |--------------------------------------------------------------------------
    */

    Route::get('/attendance/export', [AttendanceController::class, 'export'])
        ->name('attendance.export');

    Route::get('/attendance', [AttendanceController::class, 'index'])
        ->name('attendance.index');


    /*
    |--------------------------------------------------------------------------
    | Khusus Karyawan
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:karyawan')->group(function () {

        // Check-in dan Check-out
        Route::post('/attendance/check-in', [AttendanceController::class, 'checkIn'])
            ->name('attendance.checkin');

        Route::post('/attendance/check-out', [AttendanceController::class, 'checkOut'])
            ->name('attendance.checkout');


        // Evaluasi wajah
        Route::post('/face/{mode}/evaluate', [FaceController::class, 'evaluate'])
            ->whereIn('mode', ['check-in', 'check-out'])
            ->name('face.evaluate');


        // Kalender kehadiran
        Route::get('/calendar', [AttendanceCalendarController::class, 'index'])
            ->name('calendar.index');


        // Scan wajah
        Route::get('/face/scan/{mode}', [FaceController::class, 'scan'])
            ->whereIn('mode', ['check-in', 'check-out'])
            ->name('face.scan');

        Route::post('/face/liveness/{mode}/challenge', [
            FaceController::class,
            'createLivenessChallenge',
        ])
            ->whereIn('mode', ['check-in', 'check-out'])
            ->name('face.liveness.challenge');


        /*
        |--------------------------------------------------------------------------
        | Slip Gaji Karyawan
        |--------------------------------------------------------------------------
        */

        Route::prefix('my-payroll')
            ->name('employee.payroll.')
            ->controller(EmployeePayrollController::class)
            ->group(function () {

                // Riwayat slip gaji
                Route::get('/', 'index')
                    ->name('index');

                // Detail slip gaji (ringkasan, bukan preview PDF)
                Route::get('/{item}/slip', 'slip')
                    ->name('slip');

                // Preview PDF di browser
                Route::get('/{item}/preview', 'preview')
                    ->name('preview');

                // Download PDF
                Route::get('/{item}/download', 'download')
                    ->name('download');
            });
    });


    /*
    |--------------------------------------------------------------------------
    | Izin dan Cuti
    |--------------------------------------------------------------------------
    */

    Route::get('/leaves', [LeaveRequestController::class, 'index'])
        ->name('leaves.index');

    Route::get('/leaves/{leave}/attachment', [LeaveRequestController::class, 'downloadAttachment'])
        ->name('leaves.attachment');

    // Pengajuan izin/cuti oleh karyawan
    Route::post('/leaves', [LeaveRequestController::class, 'store'])
        ->middleware('role:karyawan')
        ->name('leaves.store');

    // Persetujuan izin/cuti oleh HRD
    Route::patch('/leaves/{leave}/review', [LeaveRequestController::class, 'review'])
        ->middleware('role:hrd')
        ->name('leaves.review');


    /*
    |--------------------------------------------------------------------------
    | Khusus HRD
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:hrd')->group(function () {

        /*
        |--------------------------------------------------------------------------
        | Data Karyawan
        |--------------------------------------------------------------------------
        */

        Route::resource('employees', EmployeeController::class)
            ->except(['show']);


        /*
        |--------------------------------------------------------------------------
        | Payroll HRD
        |--------------------------------------------------------------------------
        */

        Route::prefix('payroll')
            ->name('payroll.')
            ->controller(PayrollController::class)
            ->group(function () {

                // Daftar periode payroll
                Route::get('/', 'index')
                    ->name('index');

                // Generate payroll
                Route::post('/generate', 'generate')
                    ->name('generate');

                // Export Excel berdasarkan periode payroll yang dipilih
                // Diletakkan sebelum route detail agar struktur route mudah dibaca.
                Route::get('/{payroll}/export', 'exportExcel')
                    ->name('export');

                // Detail payroll
                Route::get('/{payroll}', 'show')
                    ->name('show');

                // Halaman komponen payroll
                Route::get('/{payroll}/components', 'components')
                    ->name('components');

                // Simpan komponen payroll
                Route::patch('/{payroll}/components', 'updateComponents')
                    ->name('components.update');

                // Update data salah satu karyawan
                Route::patch('/{payroll}/items/{item}', 'updateItem')
                    ->name('item.update');

                // Finalisasi payroll
                Route::patch('/{payroll}/finalize', 'finalize')
                    ->name('finalize');
            });


        /*
        |--------------------------------------------------------------------------
        | Pendaftaran Wajah Karyawan oleh HRD
        |--------------------------------------------------------------------------
        */

        Route::prefix('employees/{employee}/face')
            ->name('employees.face.')
            ->group(function () {

                Route::get('/', [FaceController::class, 'registerEmployee'])
                    ->name('register');

                Route::post('/', [FaceController::class, 'storeEmployee'])
                    ->name('store');

                Route::delete('/', [FaceController::class, 'destroyEmployee'])
                    ->name('destroy');
            });


        /*
        |--------------------------------------------------------------------------
        | Departemen
        |--------------------------------------------------------------------------
        */

        Route::prefix('departments')
            ->name('departments.')
            ->group(function () {

                Route::get('/', [DepartmentController::class, 'index'])
                    ->name('index');

                Route::post('/', [DepartmentController::class, 'store'])
                    ->name('store');

                Route::put('/{department}', [DepartmentController::class, 'update'])
                    ->name('update');

                Route::delete('/{department}', [DepartmentController::class, 'destroy'])
                    ->name('destroy');
            });


        /*
        |--------------------------------------------------------------------------
        | Jadwal Kerja / Shift
        |--------------------------------------------------------------------------
        */

        Route::get('/schedules', [ScheduleController::class, 'index'])
            ->name('schedules.index');

        Route::post('/departments/{department}/schedules', [ScheduleController::class, 'store'])
            ->name('schedules.store');

        Route::put('/schedules/{schedule}', [ScheduleController::class, 'update'])
            ->name('schedules.update');

        Route::delete('/schedules/{schedule}', [ScheduleController::class, 'destroy'])
            ->name('schedules.destroy');


        /*
        |--------------------------------------------------------------------------
        | Pengaturan Kantor
        |--------------------------------------------------------------------------
        */

        Route::get('/settings/office', [OfficeSettingController::class, 'edit'])
            ->name('office.edit');

        Route::put('/settings/office', [OfficeSettingController::class, 'update'])
            ->name('office.update');
    });
});
