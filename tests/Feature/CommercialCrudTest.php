<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Machine;
use App\Models\Material;
use App\Models\ProductionOrder;
use App\Models\SalesOrder;
use App\Models\SampleRequest;
use App\Models\SparePart;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CommercialCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $this->admin = User::factory()->create();
        $this->admin->assignRole('Admin');
    }

    public function test_admin_can_crud_samples_and_sales_orders_with_safety_guards(): void
    {
        $customer = Customer::create([
            'buyer_code' => 'BUY-TEST-1',
            'company_name' => 'Apex Apparel Ltd',
            'credit_limit' => 50000,
            'credit_days' => 30,
            'grace_period_days' => 5,
            'currency' => 'USD',
        ]);

        // Create Sample
        $this->actingAs($this->admin)->post(route('samples.store'), [
            'customer_id' => $customer->id,
            'style_code' => 'AB-TEST-01',
            'button_type' => 'polyester_sheet',
            'ligne' => 18,
            'holes' => '4_hole',
            'color_name' => 'Chalk',
            'finish' => 'matte',
            'requested_quantity_pieces' => 120,
            'target_price_per_gg' => 12.50,
        ])->assertRedirect(route('samples.index'));

        $sample = SampleRequest::query()->where('style_code', 'AB-TEST-01')->firstOrFail();

        // Edit & Update Sample
        $this->actingAs($this->admin)->get(route('samples.edit', $sample))->assertOk();
        $this->actingAs($this->admin)->put(route('samples.update', $sample), [
            'customer_id' => $customer->id,
            'style_code' => 'AB-TEST-01-V2',
            'button_type' => 'polyester_sheet',
            'ligne' => 20,
            'holes' => '4_hole',
            'color_name' => 'Ivory',
            'finish' => 'glossy',
            'requested_quantity_pieces' => 200,
            'target_price_per_gg' => 14.00,
        ])->assertRedirect(route('samples.show', $sample));

        $this->assertEquals('AB-TEST-01-V2', $sample->fresh()->style_code);

        // Create Sales Order linked to Sample
        $this->actingAs($this->admin)->post(route('sales-orders.store'), [
            'customer_id' => $customer->id,
            'customer_po_number' => 'PO-1001',
            'order_date' => now()->toDateString(),
            'delivery_due_date' => now()->addDays(10)->toDateString(),
            'payment_terms' => 'Advance',
            'currency' => 'USD',
            'items' => [[
                'sample_request_id' => $sample->id,
                'button_style_code' => 'AB-TEST-01-V2',
                'button_type' => 'polyester_sheet',
                'ligne' => 20,
                'holes' => '4_hole',
                'color_code' => 'IVORY',
                'finish' => 'glossy',
                'quantity_gg' => 10,
                'unit_price_per_gg' => 14.00,
            ]],
        ])->assertRedirect();

        $order = SalesOrder::query()->where('customer_po_number', 'PO-1001')->firstOrFail();
        $this->assertEquals(140.0, (float) $order->total_amount);

        // Sample cannot be deleted while linked to Sales Order
        $this->actingAs($this->admin)->delete(route('samples.destroy', $sample))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('sample_requests', ['id' => $sample->id]);

        // Edit & Update Sales Order (quantity 10 -> 15 GG)
        $this->actingAs($this->admin)->get(route('sales-orders.edit', $order))->assertOk();
        $this->actingAs($this->admin)->put(route('sales-orders.update', $order), [
            'customer_id' => $customer->id,
            'customer_po_number' => 'PO-1001-REV',
            'order_date' => now()->toDateString(),
            'delivery_due_date' => now()->addDays(15)->toDateString(),
            'payment_terms' => 'Net 30 Days',
            'currency' => 'USD',
            'items' => [[
                'sample_request_id' => $sample->id,
                'button_style_code' => 'AB-TEST-01-V2',
                'button_type' => 'polyester_sheet',
                'ligne' => 20,
                'holes' => '4_hole',
                'color_code' => 'IVORY',
                'finish' => 'glossy',
                'quantity_gg' => 15,
                'unit_price_per_gg' => 14.00,
            ]],
        ])->assertRedirect(route('sales-orders.show', $order));

        $this->assertEquals(210.0, (float) $order->fresh()->total_amount);

        // Delete Sales Order, then Sample, then Customer
        $this->actingAs($this->admin)->delete(route('sales-orders.destroy', $order))
            ->assertRedirect(route('sales-orders.index'));
        $this->assertDatabaseMissing('sales_orders', ['id' => $order->id]);

        $this->actingAs($this->admin)->delete(route('samples.destroy', $sample))
            ->assertRedirect(route('samples.index'));
        $this->assertDatabaseMissing('sample_requests', ['id' => $sample->id]);

        $this->actingAs($this->admin)->delete(route('customers.destroy', $customer))
            ->assertRedirect(route('customers.index'));
        $this->assertDatabaseMissing('customers', ['id' => $customer->id]);
    }

    public function test_admin_can_delete_unused_material_machine_and_spare_part(): void
    {
        $material = Material::create([
            'code' => 'TEMP-MAT',
            'name' => 'Temporary Chemical',
            'uom' => 'kg',
            'standard_cost' => 100,
            'current_stock' => 0,
            'reorder_level' => 5,
            'is_active' => true,
        ]);

        $machine = Machine::create([
            'code' => 'TEMP-MCH',
            'name' => 'Temporary Lathe',
            'stage' => 'DESIGN',
            'status' => 'idle',
            'is_active' => true,
        ]);

        $part = SparePart::create([
            'code' => 'TEMP-PRT',
            'name' => 'Temporary Needle',
            'section' => 'Spare Parts Items (Button)',
            'uom' => 'Pis',
            'unit_price' => 50,
            'current_stock' => 0,
            'is_active' => true,
        ]);

        $this->actingAs($this->admin)->delete(route('materials.destroy', $material))
            ->assertRedirect(route('materials.index'));
        $this->assertDatabaseMissing('materials', ['id' => $material->id]);

        $this->actingAs($this->admin)->delete(route('machines.destroy', $machine))
            ->assertRedirect();
        $this->assertDatabaseMissing('machines', ['id' => $machine->id]);

        $this->actingAs($this->admin)->delete(route('monthly-parts-statements.parts.destroy', $part))
            ->assertRedirect();
        $this->assertDatabaseMissing('spare_parts', ['id' => $part->id]);
    }
}
