<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sample_recipes', function (Blueprint $table) {
            $table->foreignId('resin_material_id')->nullable()->after('product_id')->constrained('materials')->nullOnDelete();
        });

        Schema::create('sample_recipe_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sample_recipe_id')->constrained('sample_recipes')->cascadeOnDelete();
            $table->foreignId('material_id')->constrained('materials')->restrictOnDelete();
            $table->decimal('ratio_pct', 6, 2)->default(0);
            $table->decimal('quantity_kg', 10, 4)->default(0);
            $table->string('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('production_order_recipes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_order_id')->constrained('production_orders')->cascadeOnDelete();
            $table->foreignId('sample_recipe_id')->nullable()->constrained('sample_recipes')->nullOnDelete();
            $table->foreignId('resin_material_id')->nullable()->constrained('materials')->nullOnDelete();
            $table->decimal('total_resin_kg', 10, 3)->default(0);
            $table->decimal('batch_resin_kg', 10, 3)->default(1);
            $table->integer('planned_batches_count')->default(1);
            $table->integer('gel_time_minutes')->nullable();
            $table->integer('cure_time_minutes')->nullable();
            $table->enum('status', ['draft', 'active', 'completed'])->default('active');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('production_order_recipe_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_order_recipe_id')->constrained('production_order_recipes')->cascadeOnDelete();
            $table->foreignId('material_id')->constrained('materials')->restrictOnDelete();
            $table->decimal('ratio_pct', 6, 2)->default(0);
            $table->decimal('total_quantity_kg', 10, 4)->default(0);
            $table->decimal('batch_quantity_kg', 10, 4)->default(0);
            $table->string('notes')->nullable();
            $table->timestamps();
        });

        Schema::table('chemical_batches', function (Blueprint $table) {
            $table->foreignId('resin_material_id')->nullable()->after('production_job_id')->constrained('materials')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('chemical_batches', function (Blueprint $table) {
            $table->dropForeign(['resin_material_id']);
            $table->dropColumn('resin_material_id');
        });

        Schema::dropIfExists('production_order_recipe_items');
        Schema::dropIfExists('production_order_recipes');
        Schema::dropIfExists('sample_recipe_items');

        Schema::table('sample_recipes', function (Blueprint $table) {
            $table->dropForeign(['resin_material_id']);
            $table->dropColumn('resin_material_id');
        });
    }
};
