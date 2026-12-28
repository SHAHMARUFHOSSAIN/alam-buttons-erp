<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        Permission::findOrCreate('customers.view', 'web');
        Permission::findOrCreate('customers.create', 'web');
        Permission::findOrCreate('sales_orders.view', 'web');

        $this->admin = User::factory()->create();
        $this->admin->assignRole('Admin');
    }

    public function test_admin_can_create_marketing_user_with_marketing_department(): void
    {
        $createPage = $this->actingAs($this->admin)->get(route('users.create'));
        $createPage->assertOk();
        $props = $createPage->original->getData()['page']['props'];

        $marketingDept = collect($props['departments'])->firstWhere('code', 'MKT');
        $this->assertNotNull($marketingDept);
        $this->assertEquals('Marketing', $marketingDept['name']);

        $response = $this->actingAs($this->admin)->post(route('users.store'), [
            'name' => 'Tanvir Ahmed',
            'email' => 'tanvir@alambuttons.com',
            'employee_code' => 'MKT-002',
            'department_id' => $marketingDept['id'],
            'designation' => 'Marketing Executive',
            'phone' => '+8801819000000',
            'role' => 'Marketing',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $response->assertRedirect(route('users.index'));

        $created = User::query()->where('email', 'tanvir@alambuttons.com')->first();
        $this->assertNotNull($created);
        $this->assertEquals($marketingDept['id'], $created->department_id);
        $this->assertTrue($created->hasRole('Marketing'));
        $this->assertTrue($created->can('customers.view'));

        $this->actingAs($created)->get(route('customers.index'))->assertOk();
    }

    public function test_admin_can_create_custom_department(): void
    {
        $response = $this->actingAs($this->admin)->post(route('users.departments.store'), [
            'name' => 'Elastic Unit',
            'code' => 'ELAS',
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('departments', [
            'code' => 'ELAS',
            'name' => 'Elastic Unit',
            'is_active' => 1,
        ]);
    }
}
