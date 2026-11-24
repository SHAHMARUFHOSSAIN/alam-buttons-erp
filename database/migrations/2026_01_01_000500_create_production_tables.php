<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('production_operation_masters', function (Blueprint $table) {
            $table->id();
            $table->enum('stage', ['STAGE_PM', 'STAGE_DESIGN', 'STAGE_QC_PACKING']);
            $table->string('code', 50)->unique();
            $table->string('name', 100);
            $table->integer('sequence')->default(1);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('production_orders', function (Blueprint $table) {
            $table->id();
            $table->string('production_order_number', 50)->unique();
            $table->foreignId('sales_order_id')->constrained('sales_orders')->restrictOnDelete();
            $table->foreignId('sales_order_item_id')->constrained('sales_order_items')->restrictOnDelete();
            $table->integer('target_quantity_pieces');
            $table->decimal('buffer_percentage', 5, 2)->default(8);
            $table->integer('planned_production_pieces');
            $table->enum('status', ['planned', 'in_casting', 'in_machining', 'in_qc', 'completed', 'cancelled'])->default('planned');
            $table->date('start_date')->nullable();
            $table->date('target_completion_date')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('production_jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_order_id')->constrained('production_orders')->cascadeOnDelete();
            $table->string('job_card_number', 50)->unique();
            $table->enum('stage', ['STAGE_PM', 'STAGE_DESIGN', 'STAGE_QC_PACKING']);
            $table->string('operation_code', 50);
            $table->integer('sequence')->default(1);
            $table->foreignId('machine_id')->nullable()->constrained('machines')->nullOnDelete();
            $table->foreignId('assigned_operator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('status', ['pending', 'in_progress', 'paused', 'completed', 'cancelled'])->default('pending');
            $table->integer('input_quantity_pieces')->default(0);
            $table->integer('good_output_pieces')->default(0);
            $table->integer('defect_pieces')->default(0);
            $table->integer('scrap_pieces')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('production_jobs');
        Schema::dropIfExists('production_orders');
        Schema::dropIfExists('production_operation_masters');
    }
};
