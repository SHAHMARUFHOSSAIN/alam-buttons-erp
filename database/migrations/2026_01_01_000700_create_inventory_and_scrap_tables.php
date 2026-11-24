<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('material_issues', function (Blueprint $table) {
            $table->id();
            $table->string('issue_number', 50)->unique();
            $table->foreignId('production_job_id')->constrained('production_jobs')->cascadeOnDelete();
            $table->foreignId('material_id')->constrained('materials')->restrictOnDelete();
            $table->foreignId('warehouse_id')->nullable()->constrained('warehouses')->nullOnDelete();
            $table->decimal('quantity', 14, 3);
            $table->decimal('unit_cost', 12, 4)->default(0);
            $table->foreignId('issued_to')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('issued_at')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('scrap_records', function (Blueprint $table) {
            $table->id();
            $table->string('scrap_number', 50)->unique();
            $table->foreignId('production_job_id')->nullable()->constrained('production_jobs')->nullOnDelete();
            $table->foreignId('production_order_id')->nullable()->constrained('production_orders')->nullOnDelete();
            $table->enum('stage', ['STAGE_PM', 'STAGE_DESIGN', 'STAGE_QC_PACKING'])->nullable();
            $table->enum('scrap_type', ['skeleton', 'turning_shavings', 'drill_chips', 'polishing_loss', 'defect', 'other'])->default('other');
            $table->decimal('quantity_kg', 12, 3)->nullable();
            $table->integer('quantity_pieces')->nullable();
            $table->decimal('wastage_percentage', 5, 2)->nullable();
            $table->text('reason')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('stock_ledgers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->foreignId('material_id')->nullable()->constrained('materials')->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->enum('transaction_type', ['receipt', 'issue', 'production_output', 'dispatch', 'adjustment', 'scrap', 'return']);
            $table->string('reference_type', 100)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->decimal('quantity_in', 14, 3)->default(0);
            $table->decimal('quantity_out', 14, 3)->default(0);
            $table->decimal('balance_after', 14, 3)->default(0);
            $table->decimal('unit_cost', 12, 4)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_ledgers');
        Schema::dropIfExists('scrap_records');
        Schema::dropIfExists('material_issues');
    }
};
