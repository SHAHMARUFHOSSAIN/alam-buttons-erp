<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 50)->unique();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->string('customer_po_number', 100)->nullable();
            $table->date('order_date');
            $table->date('delivery_due_date');
            $table->string('payment_terms', 50)->default('Net 30 Days');
            $table->enum('status', ['draft', 'confirmed', 'in_production', 'partially_delivered', 'completed', 'cancelled'])->default('draft');
            $table->string('currency', 10)->default('USD');
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('sales_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sales_order_id')->constrained('sales_orders')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('button_style_code', 100);
            $table->enum('button_type', ['polyester_sheet', 'polyester_rod', 'zinc_alloy', 'horn', 'shell'])->default('polyester_sheet');
            $table->decimal('ligne', 5, 2);
            $table->enum('holes', ['2_hole', '4_hole', 'shank', 'tunnel'])->default('4_hole');
            $table->string('color_code', 100);
            $table->string('color_name', 100)->nullable();
            $table->enum('finish', ['matte', 'glossy', 'chalk', 'pearl', 'metallic', 'burn'])->default('glossy');
            $table->decimal('quantity_gg', 10, 4);
            $table->decimal('unit_price_per_gg', 10, 2);
            $table->decimal('line_total', 15, 2)->default(0);
            $table->decimal('delivered_gg', 10, 4)->default(0);
            $table->text('remarks')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_order_items');
        Schema::dropIfExists('sales_orders');
    }
};
