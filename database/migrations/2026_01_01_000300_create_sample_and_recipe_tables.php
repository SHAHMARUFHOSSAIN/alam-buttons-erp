<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sample_requests', function (Blueprint $table) {
            $table->id();
            $table->string('sample_number', 50)->unique();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('style_code', 100);
            $table->enum('button_type', ['polyester_sheet', 'polyester_rod', 'zinc_alloy', 'horn', 'shell'])->default('polyester_sheet');
            $table->decimal('ligne', 5, 2);
            $table->enum('holes', ['2_hole', '4_hole', 'shank', 'tunnel'])->default('4_hole');
            $table->string('color_name', 100)->nullable();
            $table->enum('finish', ['matte', 'glossy', 'chalk', 'pearl', 'metallic', 'burn'])->default('glossy');
            $table->integer('requested_quantity_pieces')->default(0);
            $table->decimal('target_price_per_gg', 10, 2)->default(0);
            $table->enum('status', ['pending', 'lab_in_progress', 'approved', 'rejected', 'converted'])->default('pending');
            $table->date('due_date')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('sample_recipes', function (Blueprint $table) {
            $table->id();
            $table->string('recipe_code', 50)->unique();
            $table->foreignId('sample_request_id')->nullable()->constrained('sample_requests')->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('name', 150);
            $table->enum('button_type', ['polyester_sheet', 'polyester_rod', 'zinc_alloy', 'horn', 'shell'])->default('polyester_sheet');
            $table->decimal('resin_kg', 10, 3)->default(0);
            $table->decimal('styrene_pct', 5, 2)->default(8.00);
            $table->decimal('cobalt_pct', 5, 2)->default(0.30);
            $table->decimal('mekp_pct', 5, 2)->default(1.50);
            $table->decimal('pearl_pct', 5, 2)->default(0);
            $table->decimal('pigment_pct', 5, 2)->default(1.00);
            $table->integer('gel_time_minutes')->nullable();
            $table->integer('cure_time_minutes')->nullable();
            $table->enum('status', ['draft', 'pending_approval', 'approved', 'rejected'])->default('draft');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sample_recipes');
        Schema::dropIfExists('sample_requests');
    }
};
