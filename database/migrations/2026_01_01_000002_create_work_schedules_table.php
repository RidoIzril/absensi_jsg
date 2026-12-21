<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('work_schedules', function(Blueprint $table) {
            $table->id(); $table->foreignId('department_id')->constrained()->cascadeOnDelete();
            $table->string('name')->default('Reguler');
            $table->time('start_time'); $table->time('end_time'); $table->unsignedSmallInteger('late_tolerance_minutes')->default(0);
            $table->json('work_days'); $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('work_schedules'); }
};
