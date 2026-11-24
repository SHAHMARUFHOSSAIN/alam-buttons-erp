<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\FactoryExpense;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class FactoryExpenseTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $accountsOfficer;
    private User $operator;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'Accounts Officer', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'Store Keeper', 'guard_name' => 'web']);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('Admin');

        $this->accountsOfficer = User::factory()->create();
        $this->accountsOfficer->assignRole('Accounts Officer');

        $this->operator = User::factory()->create();
        $this->operator->assignRole('Store Keeper');
    }

    public function test_accounts_officer_can_view_expenses_ledger(): void
    {
        FactoryExpense::create([
            'voucher_number' => 'EXP-2026-0001',
            'expense_date' => now()->toDateString(),
            'category' => 'electricity',
            'title' => 'DESCO October Meter Bill',
            'amount' => 45000.0,
            'payment_method' => 'bank_transfer',
            'vendor_recipient' => 'DESCO',
            'status' => 'paid',
            'created_by' => $this->accountsOfficer->id,
        ]);

        $response = $this->actingAs($this->accountsOfficer)->get(route('expenses.index'));
        $response->assertOk();
        $props = $response->original->getData()['page']['props'];

        $this->assertEquals(45000.0, $props['metrics']['total_amount']);
        $this->assertEquals(45000.0, $props['metrics']['energy_amount']);
        $this->assertCount(1, $props['expenses']['data']);
    }

    public function test_accounts_officer_can_store_new_expense_voucher(): void
    {
        $response = $this->actingAs($this->accountsOfficer)->post(route('expenses.store'), [
            'expense_date' => now()->toDateString(),
            'category' => 'generator_fuel',
            'title' => 'Diesel for 100kVA Generator (200L)',
            'amount' => 22000.0,
            'payment_method' => 'cash',
            'vendor_recipient' => 'Padma Oil Dealer',
            'reference_no' => 'SLIP-98124',
            'status' => 'paid',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('factory_expenses', [
            'category' => 'generator_fuel',
            'title' => 'Diesel for 100kVA Generator (200L)',
            'amount' => 22000.0,
            'vendor_recipient' => 'Padma Oil Dealer',
        ]);

        $expense = FactoryExpense::latest('id')->first();
        $this->assertStringStartsWith('EXP-', $expense->voucher_number);
    }

    public function test_accounts_officer_can_update_expense_voucher(): void
    {
        $expense = FactoryExpense::create([
            'voucher_number' => 'EXP-2026-0002',
            'expense_date' => now()->toDateString(),
            'category' => 'labor_wages',
            'title' => 'Daily Labor Wages - Packing Dept',
            'amount' => 15000.0,
            'payment_method' => 'cash',
            'status' => 'paid',
            'created_by' => $this->accountsOfficer->id,
        ]);

        $response = $this->actingAs($this->accountsOfficer)->put(route('expenses.update', $expense->id), [
            'expense_date' => now()->toDateString(),
            'category' => 'labor_wages',
            'title' => 'Daily Labor Wages - Packing Dept (Revised)',
            'amount' => 16500.0,
            'payment_method' => 'cash',
            'status' => 'paid',
        ]);

        $response->assertRedirect();
        $this->assertEquals(16500.0, $expense->fresh()->amount);
        $this->assertEquals('Daily Labor Wages - Packing Dept (Revised)', $expense->fresh()->title);
    }

    public function test_admin_can_delete_expense_voucher(): void
    {
        $expense = FactoryExpense::create([
            'voucher_number' => 'EXP-2026-0003',
            'expense_date' => now()->toDateString(),
            'category' => 'general_admin',
            'title' => 'Trade License Fee',
            'amount' => 5000.0,
            'payment_method' => 'bank_transfer',
            'status' => 'paid',
            'created_by' => $this->accountsOfficer->id,
        ]);

        $response = $this->actingAs($this->admin)->delete(route('expenses.destroy', $expense->id));
        $response->assertRedirect();
        $this->assertDatabaseMissing('factory_expenses', ['id' => $expense->id]);
    }

    public function test_unauthorized_user_cannot_access_expenses(): void
    {
        $response = $this->actingAs($this->operator)->get(route('expenses.index'));
        $response->assertForbidden();
    }
}
