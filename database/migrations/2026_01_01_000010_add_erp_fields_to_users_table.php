<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('employee_code', 50)->nullable()->unique()->after('id');
            $table->unsignedBigInteger('department_id')->nullable()->after('email');
            $table->string('designation', 100)->nullable()->after('department_id');
            $table->string('phone', 50)->nullable()->after('designation');
            $table->boolean('is_active')->default(true)->after('phone');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['employee_code', 'department_id', 'designation', 'phone', 'is_active']);
        });
    }
};
