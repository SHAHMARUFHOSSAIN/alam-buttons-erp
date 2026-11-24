<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('materials', function (Blueprint $table) {
            $table->string('uom', 20)->default('kg')->change();
        });

        Schema::create('monthly_store_statements', function (Blueprint $table) {
            $table->id();
            $table->string('month_year', 50); // e.g. "August - 2026" or "2026-08"
            $table->string('title', 150)->default('Monthly Statement Of Store (Chemical & Ohters)');
            $table->decimal('total_prvs_stock_price', 16, 2)->default(0);
            $table->decimal('total_store_in_price', 16, 2)->default(0);
            $table->decimal('total_stock_price', 16, 2)->default(0);
            $table->decimal('total_used_price', 16, 2)->default(0);
            $table->decimal('total_balance_price', 16, 2)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('monthly_store_statement_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('monthly_store_statement_id')->constrained('monthly_store_statements')->cascadeOnDelete();
            $table->foreignId('material_id')->nullable()->constrained('materials')->nullOnDelete();
            $table->integer('sl_no');
            $table->string('section', 100)->default('Chemical Items'); // Chemical Items, Pearl Items, Pigment Taiwan, etc.
            $table->string('item_name', 150);
            $table->string('uom', 20)->default('kg');
            $table->decimal('unit_price', 14, 2)->default(0);
            $table->decimal('prvs_stock', 14, 3)->default(0);
            $table->decimal('prvs_stock_price', 16, 2)->default(0);
            $table->decimal('new_unit_price', 14, 2)->default(0);
            $table->decimal('store_in', 14, 3)->default(0);
            $table->decimal('store_in_price', 16, 2)->default(0);
            $table->decimal('total_stock', 14, 3)->default(0);
            $table->decimal('total_stock_price', 16, 2)->default(0);
            $table->decimal('used', 14, 3)->default(0);
            $table->decimal('used_price', 16, 2)->default(0);
            $table->decimal('new_balance', 14, 3)->default(0);
            $table->decimal('balance_price', 16, 2)->default(0);
            $table->string('remarks', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monthly_store_statement_items');
        Schema::dropIfExists('monthly_store_statements');
    }
};
