<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $modules = [
            'customers', 'products', 'materials', 'sales_orders', 'samples',
            'production', 'qc', 'packing', 'finished_goods', 'clearances',
            'challans', 'invoices', 'payments',
            'accounts', 'journals', 'accounting_reports', 'currencies', 'fiscal_years',
            'supplier_bills', 'supplier_payments',
        ];
        $actions = ['view', 'create', 'update', 'delete'];

        foreach ($modules as $module) {
            foreach ($actions as $action) {
                Permission::findOrCreate("{$module}.{$action}", 'web');
            }
        }

        $all = Permission::query()->pluck('name')->all();

        $roles = [
            'Admin' => $all,
            'Managing Director' => $all,
            'Chief Accountant' => [
                'customers.view', 'sales_orders.view', 'clearances.view', 'clearances.update',
                'challans.view', 'invoices.view', 'invoices.create', 'invoices.update',
                'payments.view', 'payments.create', 'finished_goods.view',
                'accounts.view', 'accounts.create', 'accounts.update',
                'journals.view', 'journals.create', 'journals.update',
                'accounting_reports.view',
                'currencies.view', 'currencies.create', 'currencies.update',
                'fiscal_years.view', 'fiscal_years.update',
                'supplier_bills.view', 'supplier_bills.create', 'supplier_bills.update',
                'supplier_payments.view', 'supplier_payments.create', 'supplier_payments.update',
            ],
            'Marketing' => [
                'customers.view', 'customers.create', 'customers.update',
                'products.view', 'products.create', 'products.update',
                'sales_orders.view', 'sales_orders.create', 'sales_orders.update',
                'samples.view', 'samples.create', 'samples.update', 'production.view',
            ],
            'Merchandiser' => [
                'customers.view', 'customers.create', 'customers.update',
                'products.view', 'sales_orders.view', 'sales_orders.create', 'sales_orders.update',
                'samples.view', 'samples.create', 'samples.update', 'production.view',
            ],
            'Production Manager' => [
                'products.view', 'materials.view', 'production.view', 'production.create', 'production.update',
                'qc.view', 'packing.view', 'finished_goods.view', 'sales_orders.view',
            ],
            'Designer' => ['production.view', 'production.update', 'products.view'],
            'QC Inspector' => ['production.view', 'qc.view', 'qc.create', 'qc.update', 'packing.view', 'packing.create', 'finished_goods.view'],
            'Accounts Officer' => [
                'customers.view', 'sales_orders.view', 'clearances.view', 'clearances.create', 'clearances.update',
                'challans.view', 'challans.create', 'challans.update', 'invoices.view', 'invoices.create',
                'invoices.update', 'payments.view', 'payments.create', 'finished_goods.view',
                'accounts.view', 'accounts.create', 'accounts.update',
                'journals.view', 'journals.create', 'journals.update',
                'accounting_reports.view',
                'currencies.view', 'currencies.create', 'currencies.update',
                'fiscal_years.view', 'fiscal_years.update',
                'supplier_bills.view', 'supplier_bills.create', 'supplier_bills.update',
                'supplier_payments.view', 'supplier_payments.create', 'supplier_payments.update',
            ],
            'Store Keeper' => ['materials.view', 'materials.update', 'finished_goods.view', 'packing.view', 'challans.view'],
        ];

        foreach ($roles as $name => $permissions) {
            $role = Role::findOrCreate($name, 'web');
            $role->syncPermissions($permissions);
        }

        $departments = [
            ['code' => 'MKT', 'name' => 'Marketing'],
            ['code' => 'COM', 'name' => 'Commercial & Merchandising'],
            ['code' => 'PM', 'name' => 'Production (Polymer)'],
            ['code' => 'DES', 'name' => 'Tooling & Design'],
            ['code' => 'QC', 'name' => 'Quality Control & Packing'],
            ['code' => 'ACC', 'name' => 'Accounts & Finance'],
            ['code' => 'WH', 'name' => 'Warehouse & Logistics'],
        ];

        foreach ($departments as $department) {
            Department::updateOrCreate(['code' => $department['code']], $department);
        }

        $users = [
            ['employee_code' => 'EMP-001', 'name' => 'System Administrator', 'email' => 'admin@alam.com', 'role' => 'Admin', 'department' => 'COM', 'designation' => 'System Admin'],
            ['employee_code' => 'EMP-002', 'name' => 'Managing Director', 'email' => 'md@alam.com', 'role' => 'Managing Director', 'department' => 'COM', 'designation' => 'Managing Director'],
            ['employee_code' => 'EMP-003', 'name' => 'Chief Accountant', 'email' => 'accounts@alam.com', 'role' => 'Chief Accountant', 'department' => 'ACC', 'designation' => 'Chief Accountant'],
            ['employee_code' => 'EMP-004', 'name' => 'Merchandiser', 'email' => 'merch@alam.com', 'role' => 'Merchandiser', 'department' => 'COM', 'designation' => 'Senior Merchandiser'],
            ['employee_code' => 'EMP-005', 'name' => 'Production Manager', 'email' => 'pm@alam.com', 'role' => 'Production Manager', 'department' => 'PM', 'designation' => 'Production Manager'],
            ['employee_code' => 'EMP-006', 'name' => 'Designer', 'email' => 'designer@alam.com', 'role' => 'Designer', 'department' => 'DES', 'designation' => 'Tooling Designer'],
            ['employee_code' => 'EMP-007', 'name' => 'QC Inspector', 'email' => 'qc@alam.com', 'role' => 'QC Inspector', 'department' => 'QC', 'designation' => 'QC Inspector'],
        ];

        foreach ($users as $row) {
            $department = Department::query()->where('code', $row['department'])->first();

            $user = User::updateOrCreate(
                ['email' => $row['email']],
                [
                    'employee_code' => $row['employee_code'],
                    'name' => $row['name'],
                    'password' => Hash::make('password'),
                    'department_id' => $department?->id,
                    'designation' => $row['designation'],
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );

            $user->syncRoles([$row['role']]);
        }
    }
}
