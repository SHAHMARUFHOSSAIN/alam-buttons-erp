<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sample_requests', function (Blueprint $table) {
            $table->string('image_path')->nullable()->after('remarks');
        });

        Schema::table('sales_order_items', function (Blueprint $table) {
            $table->foreignId('sample_request_id')->nullable()->after('product_id')->constrained('sample_requests')->nullOnDelete();
            $table->string('image_path')->nullable()->after('remarks');
        });
    }

    public function down(): void
    {
        Schema::table('sales_order_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sample_request_id');
            $table->dropColumn('image_path');
        });

        Schema::table('sample_requests', function (Blueprint $table) {
            $table->dropColumn('image_path');
        });
    }
};
