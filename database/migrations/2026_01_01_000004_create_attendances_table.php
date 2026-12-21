<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('attendances', function(Blueprint $table) {
            $table->id(); $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('attendance_date'); $table->dateTime('check_in_at')->nullable(); $table->dateTime('check_out_at')->nullable();
            $table->decimal('check_in_latitude',10,7)->nullable(); $table->decimal('check_in_longitude',10,7)->nullable();
            $table->decimal('check_out_latitude',10,7)->nullable(); $table->decimal('check_out_longitude',10,7)->nullable();
            $table->unsignedInteger('check_in_distance')->nullable(); $table->unsignedInteger('check_out_distance')->nullable();
            $table->string('status')->default('hadir'); $table->text('notes')->nullable(); $table->timestamps();
            $table->unique(['user_id','attendance_date']);
        });
    }
    public function down(): void { Schema::dropIfExists('attendances'); }
};
