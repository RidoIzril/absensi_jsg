<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('employee_weekly_shifts')) {
            Schema::create('employee_weekly_shifts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('work_schedule_id')->constrained('work_schedules')->cascadeOnDelete();
                $table->unsignedTinyInteger('day_of_week'); // ISO: Senin=1 ... Minggu=7
                $table->unsignedTinyInteger('shift_order')->default(1);
                $table->timestamps();
                $table->unique(['user_id', 'day_of_week', 'work_schedule_id'], 'employee_weekly_shift_unique');
                $table->index(['user_id', 'day_of_week']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_weekly_shifts');
    }
};
