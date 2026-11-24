<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chemical_batches', function (Blueprint $table) {
            $table->id();
            $table->string('batch_number', 50)->unique();
            $table->foreignId('production_job_id')->constrained('production_jobs')->cascadeOnDelete();
            $table->decimal('resin_kg', 10, 3);
            $table->decimal('styrene_monomer_kg', 10, 3)->default(0);
            $table->decimal('cobalt_accelerator_kg', 10, 3)->default(0);
            $table->decimal('mekp_catalyst_kg', 10, 3)->default(0);
            $table->decimal('pearl_powder_kg', 10, 3)->default(0);
            $table->decimal('color_pigment_kg', 10, 3)->default(0);
            $table->decimal('total_mixture_weight_kg', 10, 3);
            $table->integer('gel_time_minutes')->nullable();
            $table->decimal('cast_weight_kg', 10, 3)->nullable();
            $table->integer('sheet_pieces_from_batch')->nullable();
            $table->foreignId('mixed_by_user_id')->constrained('users')->restrictOnDelete();
            $table->enum('status', ['mixed', 'casting', 'completed'])->default('mixed');
            $table->timestamps();
        });

        Schema::create('chemical_issues', function (Blueprint $table) {
            $table->id();
            $table->string('issue_number', 50)->unique();
            $table->foreignId('chemical_batch_id')->constrained('chemical_batches')->cascadeOnDelete();
            $table->foreignId('material_id')->constrained('materials')->restrictOnDelete();
            $table->decimal('quantity_kg', 12, 3);
            $table->decimal('rate_per_kg', 12, 4)->default(0);
            $table->decimal('amount', 14, 2)->default(0);
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chemical_issues');
        Schema::dropIfExists('chemical_batches');
    }
};
