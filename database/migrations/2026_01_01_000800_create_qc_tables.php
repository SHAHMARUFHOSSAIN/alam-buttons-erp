<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qc_defect_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 100);
            $table->enum('severity', ['minor', 'major', 'critical'])->default('minor');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('qc_inspections', function (Blueprint $table) {
            $table->id();
            $table->string('inspection_number', 50)->unique();
            $table->foreignId('production_job_id')->constrained('production_jobs')->cascadeOnDelete();
            $table->foreignId('production_order_id')->nullable()->constrained('production_orders')->nullOnDelete();
            $table->enum('inspection_stage', ['chemical_casting', 'blank_turning', 'drilling', 'polishing', 'final_finish'])->default('final_finish');
            $table->integer('sample_size_pieces');
            $table->integer('passed_pieces')->default(0);
            $table->integer('rejected_pieces')->default(0);
            $table->integer('rework_pieces')->default(0);
            $table->enum('status', ['pending', 'in_progress', 'passed', 'passed_with_minor_defects', 'rework_required', 'rejected'])->default('pending');
            $table->foreignId('inspector_id')->constrained('users')->restrictOnDelete();
            $table->json('defect_details')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('qc_inspection_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('qc_inspection_id')->constrained('qc_inspections')->cascadeOnDelete();
            $table->foreignId('qc_defect_code_id')->constrained('qc_defect_codes')->restrictOnDelete();
            $table->integer('quantity_pieces')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qc_inspection_results');
        Schema::dropIfExists('qc_inspections');
        Schema::dropIfExists('qc_defect_codes');
    }
};
