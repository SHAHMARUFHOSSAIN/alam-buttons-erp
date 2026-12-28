<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\FactoryExpense;
use App\Models\SalesOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ExecutiveReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['Admin', 'Managing Director', 'Marketing', 'Production', 'Store Keeper', 'Chief Accountant'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }
    }

    public function test_admin_and_md_can_view_reports_and_analytics(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $md = User::factory()->create();
        $md->assignRole('Managing Director');

        $customer = Customer::create([
            'buyer_code' => 'BUY-RPT-1',
            'company_name' => 'Executive Buyer Ltd',
            'credit_limit' => 100000,
            'credit_days' => 30,
            'grace_period_days' => 5,
            'currency' => 'USD',
        ]);

        $order = SalesOrder::create([
            'order_number' => 'SO-RPT-001',
            'customer_id' => $customer->id,
            'order_date' => now()->toDateString(),
            'delivery_due_date' => now()->addDays(15)->toDateString(),
            'payment_terms' => 'Advance',
            'status' => 'confirmed',
            'currency' => 'USD',
            'subtotal' => 500,
            'total_amount' => 500,
        ]);

        $order->items()->create([
            'button_style_code' => 'AB-RPT-18L',
            'button_type' => 'polyester_sheet',
            'ligne' => 18,
            'holes' => '4_hole',
            'color_code' => 'CHALK',
            'finish' => 'matte',
            'quantity_gg' => 25,
            'unit_price_per_gg' => 20,
            'line_total' => 500,
        ]);

        FactoryExpense::create([
            'voucher_number' => 'EXP-RPT-001',
            'expense_date' => now()->toDateString(),
            'category' => 'electricity',
            'title' => 'Factory Power Bill',
            'amount' => 15000,
            'payment_method' => 'bank_transfer',
            'status' => 'paid',
        ]);

        $adminRes = $this->actingAs($admin)->get(route('reports-analytics.index', ['preset' => 'this_month']));
        $adminRes->assertOk();
        $props = $adminRes->original->getData()['page']['props'];
        $this->assertEquals(500.0, $props['kpis']['order_value']);
        $this->assertEquals(15000.0, $props['kpis']['expenses_total_bdt']);
        $this->assertCount(6, $props['monthlyTrends']);

        $this->actingAs($md)->get(route('reports-analytics.index', ['preset' => 'all_time']))->assertOk();
    }

    public function test_non_admin_and_non_md_roles_cannot_access_reports_and_analytics(): void
    {
        foreach (['Marketing', 'Production', 'Store Keeper', 'Chief Accountant'] as $role) {
            $user = User::factory()->create();
            $user->assignRole($role);

            $this->actingAs($user)->get(route('reports-analytics.index'))->assertForbidden();
        }
    }
}
