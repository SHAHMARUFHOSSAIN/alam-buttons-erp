<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounts_clearances', function (Blueprint $table) {
            $table->id();
            $table->string('clearance_number', 50)->unique();
            $table->foreignId('sales_order_id')->constrained('sales_orders')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->enum('status', ['approved', 'blocked', 'overridden'])->default('blocked');
            $table->text('block_reason')->nullable();
            $table->text('override_reason')->nullable();
            $table->foreignId('overridden_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('evaluated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('order_amount', 15, 2)->default(0);
            $table->decimal('customer_total_due', 15, 2)->default(0);
            $table->decimal('customer_outstanding_advance', 15, 2)->default(0);
            $table->integer('oldest_unpaid_age_days')->default(0);
            $table->timestamp('cleared_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounts_clearances');
    }
};
