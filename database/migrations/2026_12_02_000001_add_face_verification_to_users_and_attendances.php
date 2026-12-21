<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->longText('face_descriptor')->nullable();
            $table->timestamp('face_registered_at')->nullable();
            $table->timestamp('face_consent_at')->nullable();
        });

        Schema::table('attendances', function (Blueprint $table) {
            $table->boolean('check_in_face_verified')->default(false);
            $table->boolean('check_out_face_verified')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropColumn(['check_in_face_verified', 'check_out_face_verified']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['face_descriptor', 'face_registered_at', 'face_consent_at']);
        });
    }
};
