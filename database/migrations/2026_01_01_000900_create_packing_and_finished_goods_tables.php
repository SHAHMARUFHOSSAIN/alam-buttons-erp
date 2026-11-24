<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('packing_orders', function (Blueprint $table) {
            $table->id();
            $table->string('packing_order_number', 50)->unique();
            $table->foreignId('production_order_id')->constrained('production_orders')->restrictOnDelete();
            $table->enum('status', ['pending', 'in_progress', 'completed', 'cancelled'])->default('pending');
            $table->foreignId('packed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('packed_at')->nullable();
            $table->integer('total_pieces')->default(0);
            $table->integer('total_polybags')->default(0);
            $table->integer('total_cartons')->default(0);
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('polybag_packs', function (Blueprint $table) {
            $table->id();
            $table->string('pack_number', 50)->unique();
            $table->foreignId('packing_order_id')->nullable()->constrained('packing_orders')->cascadeOnDelete();
            $table->foreignId('production_order_id')->constrained('production_orders')->restrictOnDelete();
            $table->foreignId('sales_order_item_id')->constrained('sales_order_items')->restrictOnDelete();
            $table->integer('pieces_per_polybag');
            $table->integer('polybag_count')->default(1);
            $table->string('label', 100)->nullable();
            $table->enum('status', ['pending', 'packed', 'cartonized'])->default('pending');
            $table->timestamps();
        });

        Schema::create('cartons', function (Blueprint $table) {
            $table->id();
            $table->string('carton_number', 50)->unique();
            $table->foreignId('packing_order_id')->nullable()->constrained('packing_orders')->cascadeOnDelete();
            $table->foreignId('production_order_id')->constrained('production_orders')->restrictOnDelete();
            $table->foreignId('sales_order_item_id')->constrained('sales_order_items')->restrictOnDelete();
            $table->integer('pieces_per_carton');
            $table->integer('carton_count')->default(1);
            $table->decimal('gross_weight_kg', 10, 3)->nullable();
            $table->string('dimensions', 100)->nullable();
            $table->enum('status', ['pending', 'packed', 'dispatched'])->default('pending');
            $table->timestamps();
        });

        Schema::create('packing_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('packing_order_id')->constrained('packing_orders')->cascadeOnDelete();
            $table->foreignId('carton_id')->nullable()->constrained('cartons')->nullOnDelete();
            $table->foreignId('sales_order_item_id')->constrained('sales_order_items')->restrictOnDelete();
            $table->integer('quantity_pieces');
            $table->decimal('quantity_gg', 10, 4);
            $table->timestamps();
        });

        Schema::create('finished_good_lots', function (Blueprint $table) {
            $table->id();
            $table->string('lot_number', 50)->unique();
            $table->foreignId('production_order_id')->constrained('production_orders')->restrictOnDelete();
            $table->foreignId('sales_order_item_id')->nullable()->constrained('sales_order_items')->nullOnDelete();
            $table->foreignId('packing_order_id')->nullable()->constrained('packing_orders')->nullOnDelete();
            $table->integer('total_pieces_produced')->default(0);
            $table->integer('order_allocated_pieces')->default(0);
            $table->integer('excess_free_stock_pieces')->default(0);
            $table->foreignId('warehouse_id')->nullable()->constrained('warehouses')->nullOnDelete();
            $table->enum('status', ['available', 'partially_allocated', 'exhausted'])->default('available');
            $table->decimal('unit_cost_per_gross', 10, 4)->nullable();
            $table->timestamps();
        });

        Schema::create('finished_goods_ledgers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('finished_good_lot_id')->constrained('finished_good_lots')->cascadeOnDelete();
            $table->foreignId('warehouse_id')->nullable()->constrained('warehouses')->nullOnDelete();
            $table->enum('transaction_type', ['in', 'allocate', 'dispatch', 'return', 'adjustment']);
            $table->integer('quantity_pieces');
            $table->integer('balance_pieces');
            $table->string('reference_type', 100)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('finished_goods_ledgers');
        Schema::dropIfExists('finished_good_lots');
        Schema::dropIfExists('packing_items');
        Schema::dropIfExists('cartons');
        Schema::dropIfExists('polybag_packs');
        Schema::dropIfExists('packing_orders');
    }
};
