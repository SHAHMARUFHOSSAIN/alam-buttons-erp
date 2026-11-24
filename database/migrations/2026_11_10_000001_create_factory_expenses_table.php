<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('factory_expenses', function (Blueprint $table) {
            $table->id();
            $table->string('voucher_number', 50)->unique();
            $table->date('expense_date');
            $table->string('category', 50)->index();
            $table->string('title');
            $table->decimal('amount', 14, 2);
            $table->string('payment_method', 50)->default('cash');
            $table->string('reference_no', 100)->nullable();
            $table->string('vendor_recipient')->nullable();
            $table->string('status', 30)->default('paid');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->boolean('is_locked')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('factory_expenses');
    }
};
