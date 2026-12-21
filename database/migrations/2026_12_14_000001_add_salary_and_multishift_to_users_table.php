<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'monthly_salary')) {
                $table->decimal('monthly_salary', 15, 2)->default(0)->after('position');
            }
            if (!Schema::hasColumn('users', 'can_multishift')) {
                $table->boolean('can_multishift')->default(false)->after('monthly_salary');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'can_multishift')) $table->dropColumn('can_multishift');
            if (Schema::hasColumn('users', 'monthly_salary')) $table->dropColumn('monthly_salary');
        });
    }
};
