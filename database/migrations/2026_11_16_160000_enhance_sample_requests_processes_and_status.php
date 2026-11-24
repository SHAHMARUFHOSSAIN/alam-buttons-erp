<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Modify status to VARCHAR(50) so any process stage can be recorded cleanly
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `sample_requests` MODIFY `status` VARCHAR(50) NOT NULL DEFAULT 'pending'");
        } else {
            Schema::table('sample_requests', function (Blueprint $table) {
                $table->string('status', 50)->default('pending')->change();
            });
        }

        Schema::table('sample_requests', function (Blueprint $table) {
            if (! Schema::hasColumn('sample_requests', 'process_notes')) {
                $table->text('process_notes')->nullable()->after('status');
            }
            if (! Schema::hasColumn('sample_requests', 'stage_updated_at')) {
                $table->timestamp('stage_updated_at')->nullable()->after('process_notes');
            }
            if (! Schema::hasColumn('sample_requests', 'stage_updated_by')) {
                $table->foreignId('stage_updated_by')->nullable()->after('stage_updated_at')->constrained('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('sample_requests', function (Blueprint $table) {
            if (Schema::hasColumn('sample_requests', 'stage_updated_by')) {
                $table->dropConstrainedForeignId('stage_updated_by');
            }
            if (Schema::hasColumn('sample_requests', 'stage_updated_at')) {
                $table->dropColumn('stage_updated_at');
            }
            if (Schema::hasColumn('sample_requests', 'process_notes')) {
                $table->dropColumn('process_notes');
            }
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `sample_requests` MODIFY `status` ENUM('pending', 'lab_in_progress', 'approved', 'rejected', 'converted') NOT NULL DEFAULT 'pending'");
        }
    }
};
