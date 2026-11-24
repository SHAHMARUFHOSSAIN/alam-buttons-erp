<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('machines', function (Blueprint $table) {
            $table->string('image_path')->nullable()->after('notes');
        });

        Schema::table('it_assets', function (Blueprint $table) {
            $table->string('image_path')->nullable()->after('notes');
        });
    }

    public function down(): void
    {
        Schema::table('machines', function (Blueprint $table) {
            $table->dropColumn('image_path');
        });

        Schema::table('it_assets', function (Blueprint $table) {
            $table->dropColumn('image_path');
        });
    }
};
