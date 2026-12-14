<?php

namespace Tests\Feature;

use App\Models\SparePart;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SparePartsManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $storeKeeper;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Store Keeper', 'guard_name' => 'web']);

        $this->storeKeeper = User::factory()->create();
        $this->storeKeeper->assignRole('Store Keeper');
    }

    public function test_store_keeper_can_add_new_spare_part_and_manage_stock(): void
    {
        $response = $this->actingAs($this->storeKeeper)->post(route('monthly-parts-statements.parts.store'), [
            'name' => 'Tool Bit 10 mm',
            'section' => 'Spare Parts Items (Button)',
            'uom' => 'Pis',
            'unit_price' => 350,
            'opening_stock' => 20,
            'reorder_level' => 5,
            'shelf_location' => 'Rack A-1',
        ]);

        $response->assertRedirect();

        $part = SparePart::query()->where('name', 'Tool Bit 10 mm')->first();
        $this->assertNotNull($part);
        $this->assertEquals(20.0, (float) $part->current_stock);
        $this->assertEquals(350.0, (float) $part->unit_price);

        $this->assertDatabaseHas('spare_part_ledgers', [
            'spare_part_id' => $part->id,
            'transaction_type' => 'receipt',
            'reference_type' => 'opening_stock',
            'quantity_in' => 20.0,
        ]);

        // Stock In +5
        $this->actingAs($this->storeKeeper)->post(route('monthly-parts-statements.stock-in'), [
            'spare_part_id' => $part->id,
            'quantity' => 5,
            'unit_cost' => 360,
        ])->assertRedirect();

        $this->assertEquals(25.0, (float) $part->fresh()->current_stock);

        // Issue -3
        $this->actingAs($this->storeKeeper)->post(route('monthly-parts-statements.issue'), [
            'spare_part_id' => $part->id,
            'quantity' => 3,
            'issued_to' => 'Technician Karim',
        ])->assertRedirect();

        $this->assertEquals(22.0, (float) $part->fresh()->current_stock);

        // Update Master Part info
        $this->actingAs($this->storeKeeper)->patch(route('monthly-parts-statements.parts.update', $part->id), [
            'name' => 'Tool Bit 10 mm (Carbide)',
            'section' => 'Spare Parts Items (Button)',
            'uom' => 'Pis',
            'unit_price' => 400,
            'reorder_level' => 8,
            'shelf_location' => 'Rack A-2',
        ])->assertRedirect();

        $this->assertEquals('Tool Bit 10 mm (Carbide)', $part->fresh()->name);
        $this->assertEquals(400.0, (float) $part->fresh()->unit_price);

        // Index renders the new part cleanly on live dynamic month
        $indexResponse = $this->actingAs($this->storeKeeper)->get(route('monthly-parts-statements.index'));
        $indexResponse->assertOk();
        $props = $indexResponse->original->getData()['page']['props'];
        $this->assertArrayHasKey('Spare Parts Items (Button)', $props['groupedItems']);
    }
}
