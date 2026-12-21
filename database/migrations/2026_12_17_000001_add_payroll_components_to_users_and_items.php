<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'position_allowance')) $table->decimal('position_allowance', 15, 2)->default(0)->after('monthly_salary');
            if (!Schema::hasColumn('users', 'bpjs_health_active')) $table->boolean('bpjs_health_active')->default(false)->after('position_allowance');
            if (!Schema::hasColumn('users', 'bpjs_employment_active')) $table->boolean('bpjs_employment_active')->default(false)->after('bpjs_health_active');
        });

        Schema::table('payroll_items', function (Blueprint $table) {
            if (!Schema::hasColumn('payroll_items', 'position_allowance')) $table->decimal('position_allowance', 15, 2)->default(0);
            if (!Schema::hasColumn('payroll_items', 'overtime_amount')) $table->decimal('overtime_amount', 15, 2)->default(0);
            if (!Schema::hasColumn('payroll_items', 'bpjs_health_active')) $table->boolean('bpjs_health_active')->default(false);
            if (!Schema::hasColumn('payroll_items', 'bpjs_employment_active')) $table->boolean('bpjs_employment_active')->default(false);
            if (!Schema::hasColumn('payroll_items', 'bpjs_health_deduction')) $table->decimal('bpjs_health_deduction', 15, 2)->default(0);
            if (!Schema::hasColumn('payroll_items', 'bpjs_jht_deduction')) $table->decimal('bpjs_jht_deduction', 15, 2)->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('payroll_items', function (Blueprint $table) {
            foreach (['position_allowance','overtime_amount','bpjs_health_active','bpjs_employment_active','bpjs_health_deduction','bpjs_jht_deduction'] as $column) {
                if (Schema::hasColumn('payroll_items', $column)) $table->dropColumn($column);
            }
        });
        Schema::table('users', function (Blueprint $table) {
            foreach (['position_allowance','bpjs_health_active','bpjs_employment_active'] as $column) {
                if (Schema::hasColumn('users', $column)) $table->dropColumn($column);
            }
        });
    }
};
