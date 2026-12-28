<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('departments')) {
            $exists = DB::table('departments')->where('code', 'MKT')->exists();
            if (! $exists) {
                DB::table('departments')->insert([
                    'code' => 'MKT',
                    'name' => 'Marketing',
                    'description' => 'Marketing, Buyer Acquisition, Sample & Sales Order Management',
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        if (Schema::hasTable('roles') && Schema::hasTable('permissions')) {
            $role = Role::findOrCreate('Marketing', 'web');
            $permissionNames = [
                'customers.view', 'customers.create', 'customers.update',
                'products.view', 'products.create', 'products.update',
                'sales_orders.view', 'sales_orders.create', 'sales_orders.update',
                'samples.view', 'samples.create', 'samples.update', 'production.view',
            ];

            $existingPermissions = Permission::query()
                ->whereIn('name', $permissionNames)
                ->pluck('name')
                ->all();

            if (! empty($existingPermissions)) {
                $role->givePermissionTo($existingPermissions);
            }
        }
    }

    public function down(): void
    {
        // Keep seeded department/role intact to avoid breaking assigned users
    }
};
