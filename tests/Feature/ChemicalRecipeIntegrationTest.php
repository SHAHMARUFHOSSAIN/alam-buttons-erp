<?php

namespace Tests\Feature;

use App\Actions\Production\IssueChemicalBatchAction;
use App\Models\Customer;
use App\Models\Material;
use App\Models\MaterialCategory;
use App\Models\ProductionJob;
use App\Models\ProductionOrder;
use App\Models\ProductionOrderRecipe;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\SampleRecipe;
use App\Models\SampleRequest;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ChemicalRecipeIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        \App\Models\Warehouse::create([
            'code' => 'WH-RM',
            'name' => 'Raw Materials Store',
            'type' => 'raw_material',
            'is_active' => true,
        ]);
    }

    public function test_sample_recipe_can_be_formulated_with_dynamic_store_chemicals()
    {
        $user = User::factory()->create();
        $user->assignRole('Admin');

        $customer = Customer::create([
            'company_name' => 'Test Buyer Co',
            'buyer_code' => 'TBC01',
            'is_active' => true,
        ]);

        $sample = SampleRequest::create([
            'sample_number' => 'SMP-TEST-001',
            'customer_id' => $customer->id,
            'requested_by' => $user->id,
            'style_code' => 'STYLE-TEST-01',
            'button_type' => 'polyester_sheet',
            'ligne' => 18,
            'holes' => '4_hole',
            'finish' => 'glossy',
            'requested_quantity_pieces' => 100,
            'target_price_per_gg' => 2.50,
            'status' => 'pending',
        ]);

        $catChem = MaterialCategory::create(['code' => 'CHEM', 'name' => 'Chemical Items', 'is_active' => true]);

        $resin = Material::create([
            'code' => 'UPR',
            'name' => 'Resin (Polyster)',
            'material_category_id' => $catChem->id,
            'current_stock' => 100,
            'standard_cost' => 50000,
            'is_active' => true,
        ]);

        $styrene = Material::create([
            'code' => 'STY',
            'name' => 'Styrine Monomer',
            'material_category_id' => $catChem->id,
            'current_stock' => 500,
            'standard_cost' => 280,
            'is_active' => true,
        ]);

        $cobalt = Material::create([
            'code' => 'COB',
            'name' => 'Cobalt 6%',
            'material_category_id' => $catChem->id,
            'current_stock' => 100,
            'standard_cost' => 1100,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->post(route('samples.recipes.store', $sample->id), [
            'name' => 'Test Recipe with Dynamic Items',
            'resin_material_id' => $resin->id,
            'resin_kg' => 1.5,
            'gel_time_minutes' => 9,
            'cure_time_minutes' => 22,
            'remarks' => 'Test formulation',
            'items' => [
                ['material_id' => $styrene->id, 'ratio_pct' => 7.5, 'notes' => 'Styrene addition'],
                ['material_id' => $cobalt->id, 'ratio_pct' => 0.35, 'notes' => 'Cobalt accelerator'],
            ],
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('sample_recipes', [
            'sample_request_id' => $sample->id,
            'name' => 'Test Recipe with Dynamic Items',
            'resin_material_id' => $resin->id,
        ]);

        $recipe = SampleRecipe::where('sample_request_id', $sample->id)->first();
        $this->assertCount(2, $recipe->items);
        $this->assertDatabaseHas('sample_recipe_items', [
            'sample_recipe_id' => $recipe->id,
            'material_id' => $styrene->id,
            'ratio_pct' => 7.5,
        ]);

        // Test sample recipe print page
        $printResponse = $this->actingAs($user)->get(route('samples.recipes.print', $recipe->id));
        $printResponse->assertOk();
    }

    public function test_production_order_recipe_can_be_saved_and_printed()
    {
        $user = User::factory()->create();
        $user->assignRole('Admin');

        $customer = Customer::create([
            'company_name' => 'Test Buyer Co',
            'buyer_code' => 'TBC01',
            'is_active' => true,
        ]);

        $salesOrder = SalesOrder::create([
            'order_number' => 'SO-TEST-REC-01',
            'customer_id' => $customer->id,
            'total_amount' => 500,
            'status' => 'confirmed',
            'order_date' => now()->toDateString(),
            'delivery_due_date' => now()->addDays(7)->toDateString(),
        ]);

        $orderItem = SalesOrderItem::create([
            'sales_order_id' => $salesOrder->id,
            'button_style_code' => 'STYLE-REC-01',
            'button_type' => 'polyester_sheet',
            'ligne' => 18,
            'holes' => '4_hole',
            'color_code' => 'BLK',
            'finish' => 'glossy',
            'quantity_gg' => 10,
            'unit_price_per_gg' => 2.50,
            'line_total' => 25,
        ]);

        $productionOrder = ProductionOrder::create([
            'production_order_number' => 'PO-TEST-REC-01',
            'sales_order_id' => $salesOrder->id,
            'sales_order_item_id' => $orderItem->id,
            'target_quantity_pieces' => 17280,
            'buffer_percentage' => 8,
            'planned_production_pieces' => 18663,
            'status' => 'planned',
        ]);

        $catChem = MaterialCategory::create(['code' => 'CHEM', 'name' => 'Chemical Items', 'is_active' => true]);
        $catPig = MaterialCategory::create(['code' => 'PIGMENT', 'name' => 'Pigments', 'is_active' => true]);

        $resin = Material::create([
            'code' => 'UPR',
            'name' => 'Resin (Polyster)',
            'material_category_id' => $catChem->id,
            'current_stock' => 100,
            'standard_cost' => 50000,
            'is_active' => true,
        ]);

        $styrene = Material::create([
            'code' => 'STY',
            'name' => 'Styrine Monomer',
            'material_category_id' => $catChem->id,
            'current_stock' => 500,
            'standard_cost' => 280,
            'is_active' => true,
        ]);

        $pigment = Material::create([
            'code' => 'PIG-01',
            'name' => 'Pigment Red',
            'material_category_id' => $catPig->id,
            'current_stock' => 50,
            'standard_cost' => 1500,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->post(route('production-orders.recipe.save', $productionOrder->id), [
            'resin_material_id' => $resin->id,
            'total_resin_kg' => 22.0,
            'batch_resin_kg' => 11.0,
            'planned_batches_count' => 2,
            'gel_time_minutes' => 8,
            'cure_time_minutes' => 25,
            'notes' => 'Production chemical requirement notes',
            'items' => [
                ['material_id' => $styrene->id, 'ratio_pct' => 8.0, 'notes' => 'Monomer'],
                ['material_id' => $pigment->id, 'ratio_pct' => 1.2, 'notes' => 'Pigment shade'],
            ],
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('production_order_recipes', [
            'production_order_id' => $productionOrder->id,
            'total_resin_kg' => 22.0,
            'batch_resin_kg' => 11.0,
        ]);

        $recipe = ProductionOrderRecipe::where('production_order_id', $productionOrder->id)->first();
        $this->assertCount(2, $recipe->items);

        // Test production order recipe print voucher
        $printResponse = $this->actingAs($user)->get(route('production-orders.recipe.print', $productionOrder->id));
        $printResponse->assertOk();
    }

    public function test_issue_chemical_batch_action_with_dynamic_store_items()
    {
        $user = User::factory()->create();
        $user->assignRole('Admin');

        $customer = Customer::create([
            'company_name' => 'Test Buyer Co',
            'buyer_code' => 'TBC01',
            'is_active' => true,
        ]);

        $salesOrder = SalesOrder::create([
            'order_number' => 'SO-BATCH-01',
            'customer_id' => $customer->id,
            'total_amount' => 500,
            'status' => 'confirmed',
            'order_date' => now()->toDateString(),
            'delivery_due_date' => now()->addDays(7)->toDateString(),
        ]);

        $orderItem = SalesOrderItem::create([
            'sales_order_id' => $salesOrder->id,
            'button_style_code' => 'STYLE-BAT-01',
            'button_type' => 'polyester_sheet',
            'ligne' => 18,
            'holes' => '4_hole',
            'color_code' => 'RED',
            'finish' => 'glossy',
            'quantity_gg' => 10,
            'unit_price_per_gg' => 2.50,
            'line_total' => 25,
        ]);

        $productionOrder = ProductionOrder::create([
            'production_order_number' => 'PO-BATCH-01',
            'sales_order_id' => $salesOrder->id,
            'sales_order_item_id' => $orderItem->id,
            'target_quantity_pieces' => 17280,
            'buffer_percentage' => 8,
            'planned_production_pieces' => 18663,
            'status' => 'planned',
        ]);

        $job = ProductionJob::create([
            'production_order_id' => $productionOrder->id,
            'job_card_number' => 'JC-BATCH-01',
            'stage' => 'STAGE_PM',
            'operation_code' => 'OP-PM-01',
            'sequence' => 1,
            'status' => 'pending',
        ]);

        $catChem = MaterialCategory::create(['code' => 'CHEM', 'name' => 'Chemical Items', 'is_active' => true]);
        $catPig = MaterialCategory::create(['code' => 'PIGMENT', 'name' => 'Pigments', 'is_active' => true]);

        $resin = Material::create([
            'code' => 'UPR',
            'name' => 'Resin (Polyster)',
            'material_category_id' => $catChem->id,
            'current_stock' => 100,
            'standard_cost' => 50000,
            'is_active' => true,
        ]);

        $styrene = Material::create([
            'code' => 'STY',
            'name' => 'Styrine Monomer',
            'material_category_id' => $catChem->id,
            'current_stock' => 500,
            'standard_cost' => 280,
            'is_active' => true,
        ]);

        $pigment = Material::create([
            'code' => 'PIG-01',
            'name' => 'Pigment Red',
            'material_category_id' => $catPig->id,
            'current_stock' => 50,
            'standard_cost' => 1500,
            'is_active' => true,
        ]);

        $action = app(IssueChemicalBatchAction::class);
        $batch = $action->execute($job, [
            'resin_material_id' => $resin->id,
            'resin_kg' => 10.0,
            'gel_time_minutes' => 7,
            'items' => [
                ['material_id' => $styrene->id, 'ratio_pct' => 8.0],
                ['material_id' => $pigment->id, 'ratio_pct' => 1.5],
            ],
        ], $user);

        $this->assertNotNull($batch);
        $this->assertEquals(10.0, (float) $batch->resin_kg);
        $this->assertEquals(round(10.0 + (10.0 * 0.08) + (10.0 * 0.015), 3), (float) $batch->total_mixture_weight_kg);

        // Verify stock deductions
        $this->assertEquals(90.0, (float) $resin->fresh()->current_stock);
        $this->assertEquals(round(500.0 - 0.8, 3), round((float) $styrene->fresh()->current_stock, 3));
        $this->assertEquals(round(50.0 - 0.15, 3), round((float) $pigment->fresh()->current_stock, 3));

        // Verify stock ledgers created
        $this->assertDatabaseHas('stock_ledgers', [
            'material_id' => $resin->id,
            'reference_type' => 'chemical_batch',
            'reference_id' => $batch->id,
            'quantity_out' => 10.0,
        ]);
        $this->assertDatabaseHas('stock_ledgers', [
            'material_id' => $styrene->id,
            'reference_type' => 'chemical_batch',
            'reference_id' => $batch->id,
            'quantity_out' => 0.8,
        ]);
    }
}
