<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'monthly_salary')) {
            Schema::table('users', function (Blueprint $table) {
                $table->decimal('monthly_salary', 15, 2)->default(0)->after('position');
            });
        }
        if (!Schema::hasColumn('users', 'can_multishift')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('can_multishift')->default(false)->after('monthly_salary');
            });
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $columns = [];
            if (Schema::hasColumn('users', 'can_multishift')) $columns[] = 'can_multishift';
            if (Schema::hasColumn('users', 'monthly_salary')) $columns[] = 'monthly_salary';
            if ($columns) $table->dropColumn($columns);
        });
    }
};
