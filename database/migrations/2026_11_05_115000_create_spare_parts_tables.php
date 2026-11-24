<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spare_parts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 150);
            $table->string('section', 100)->default('Spare Parts Items (Button)');
            $table->string('uom', 20)->default('Pis');
            $table->decimal('unit_price', 14, 2)->default(0);
            $table->decimal('current_stock', 14, 2)->default(0);
            $table->decimal('reorder_level', 14, 2)->default(5);
            $table->string('shelf_location', 100)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('spare_part_ledgers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('spare_part_id')->constrained('spare_parts')->cascadeOnDelete();
            $table->enum('transaction_type', ['receipt', 'issue', 'adjustment']);
            $table->string('reference_type', 100)->nullable(); // manual_stock_in, machine_maintenance, floor_issue
            $table->decimal('quantity_in', 14, 2)->default(0);
            $table->decimal('quantity_out', 14, 2)->default(0);
            $table->decimal('balance_after', 14, 2)->default(0);
            $table->decimal('unit_cost', 14, 2)->default(0);
            $table->foreignId('machine_id')->nullable()->constrained('machines')->nullOnDelete();
            $table->string('issued_to', 150)->nullable();
            $table->string('purpose', 150)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('monthly_parts_statements', function (Blueprint $table) {
            $table->id();
            $table->string('month_year', 50); // e.g. "August - 2026" or "2026-08"
            $table->string('title', 150)->default('Monthly Statement Of Store (Parts & Ohters)');
            $table->decimal('total_prvs_stock', 14, 2)->default(0);
            $table->decimal('total_store_in', 14, 2)->default(0);
            $table->decimal('total_stock', 14, 2)->default(0);
            $table->decimal('total_used', 14, 2)->default(0);
            $table->decimal('total_balance', 14, 2)->default(0);
            $table->decimal('total_prvs_stock_price', 16, 2)->default(0);
            $table->decimal('total_store_in_price', 16, 2)->default(0);
            $table->decimal('total_stock_price', 16, 2)->default(0);
            $table->decimal('total_used_price', 16, 2)->default(0);
            $table->decimal('total_balance_price', 16, 2)->default(0);
            $table->string('presented_by', 150)->default('MD. Khalilur Rahaman (Store In-Charge Officer)');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('monthly_parts_statement_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('monthly_parts_statement_id')->constrained('monthly_parts_statements')->cascadeOnDelete();
            $table->foreignId('spare_part_id')->nullable()->constrained('spare_parts')->nullOnDelete();
            $table->integer('sl_no');
            $table->string('section', 100)->default('Spare Parts Items (Button)');
            $table->string('item_name', 150);
            $table->string('uom', 20)->default('Pis');
            $table->decimal('unit_price', 14, 2)->default(0);
            $table->decimal('prvs_stock', 14, 2)->default(0);
            $table->decimal('prvs_stock_price', 16, 2)->default(0);
            $table->decimal('store_in', 14, 2)->default(0);
            $table->decimal('store_in_price', 16, 2)->default(0);
            $table->decimal('total_stock', 14, 2)->default(0);
            $table->decimal('total_stock_price', 16, 2)->default(0);
            $table->decimal('used', 14, 2)->default(0);
            $table->decimal('used_price', 16, 2)->default(0);
            $table->decimal('new_balance', 14, 2)->default(0);
            $table->decimal('balance_price', 16, 2)->default(0);
            $table->string('remarks', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monthly_parts_statement_items');
        Schema::dropIfExists('monthly_parts_statements');
        Schema::dropIfExists('spare_part_ledgers');
        Schema::dropIfExists('spare_parts');
    }
};
