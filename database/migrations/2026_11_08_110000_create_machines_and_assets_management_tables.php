<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Enhance machines table with asset & maintenance details
        Schema::table('machines', function (Blueprint $table) {
            if (!Schema::hasColumn('machines', 'brand')) {
                $table->string('brand', 100)->nullable()->after('name');
            }
            if (!Schema::hasColumn('machines', 'model_number')) {
                $table->string('model_number', 100)->nullable()->after('brand');
            }
            if (!Schema::hasColumn('machines', 'serial_number')) {
                $table->string('serial_number', 100)->nullable()->after('model_number');
            }
            if (!Schema::hasColumn('machines', 'line_location')) {
                $table->string('line_location', 100)->default('Main Floor Line 1')->after('stage');
            }
            if (!Schema::hasColumn('machines', 'last_serviced_at')) {
                $table->date('last_serviced_at')->nullable()->after('status');
            }
            if (!Schema::hasColumn('machines', 'notes')) {
                $table->text('notes')->nullable()->after('last_serviced_at');
            }
        });

        // 2. Machine maintenance & servicing logs
        Schema::create('machine_maintenance_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('machine_id')->constrained('machines')->cascadeOnDelete();
            $table->string('maintenance_type', 50)->default('breakdown'); // breakdown, routine_service, preventive, overhaul
            $table->text('issue_description');
            $table->string('technician_name', 150)->nullable();
            $table->date('started_at');
            $table->date('completed_at')->nullable();
            $table->string('status', 50)->default('in_progress'); // open, in_progress, completed
            $table->decimal('cost', 14, 2)->default(0);
            $table->text('spare_parts_used')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // 3. IT & Office Devices / Fixed Assets
        Schema::create('it_assets', function (Blueprint $table) {
            $table->id();
            $table->string('asset_tag', 50)->unique();
            $table->string('name', 150);
            $table->string('category', 100)->default('Computers & Laptops');
            $table->string('brand', 100)->nullable();
            $table->string('model', 100)->nullable();
            $table->string('serial_number', 100)->nullable();
            $table->date('purchase_date')->nullable();
            $table->decimal('purchase_cost', 14, 2)->default(0);
            $table->string('supplier', 150)->nullable();
            $table->date('warranty_expiry')->nullable();
            $table->string('status', 50)->default('in_store'); // in_store, in_use, under_repair, scrapped
            $table->string('condition', 50)->default('good'); // new, good, fair, damaged
            $table->string('current_user_name', 150)->nullable();
            $table->string('current_department', 100)->nullable();
            $table->string('current_location', 150)->nullable();
            $table->dateTime('issued_at')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // 4. Asset movement & service ledger (Date-wise logs)
        Schema::create('it_asset_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('it_asset_id')->constrained('it_assets')->cascadeOnDelete();
            $table->string('action_type', 50); // purchase_in, issue, return, repair_send, repair_return, disposed
            $table->date('action_date');
            $table->string('assigned_to', 150)->nullable();
            $table->string('department', 100)->nullable();
            $table->string('location', 150)->nullable();
            $table->string('condition_at_time', 50)->nullable();
            $table->decimal('cost', 14, 2)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('performed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('it_asset_logs');
        Schema::dropIfExists('it_assets');
        Schema::dropIfExists('machine_maintenance_logs');

        Schema::table('machines', function (Blueprint $table) {
            $cols = ['brand', 'model_number', 'serial_number', 'line_location', 'last_serviced_at', 'notes'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('machines', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
