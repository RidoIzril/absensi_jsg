<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('departments', 'schedule_mode')) {
            Schema::table('departments', function (Blueprint $table) {
                $table->string('schedule_mode', 20)->default('single')->after('description');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('departments', 'schedule_mode')) {
            Schema::table('departments', function (Blueprint $table) {
                $table->dropColumn('schedule_mode');
            });
        }
    }
};
