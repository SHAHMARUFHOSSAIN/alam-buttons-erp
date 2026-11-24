<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Department;
use App\Models\Material;
use App\Models\MaterialCategory;
use App\Models\Product;
use App\Models\ProductionJob;
use App\Models\ProductionOrder;
use App\Models\ProductionOrderRecipe;
use App\Models\ProductionOrderRecipeItem;
use App\Models\SampleRecipe;
use App\Models\SampleRecipeItem;
use App\Models\SampleRequest;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RecipeCostingIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $merchandiser;
    private User $operator;
    private Material $resin;
    private Material $styrene;
    private Material $cobalt;
    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        Warehouse::create([
            'code' => 'RM-WH',
            'name' => 'Raw Material Central Warehouse',
            'type' => 'raw_material',
            'is_active' => true,
        ]);

        $adminRole = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $merchRole = Role::firstOrCreate(['name' => 'Merchandiser', 'guard_name' => 'web']);
        $prodRole = Role::firstOrCreate(['name' => 'Production Manager', 'guard_name' => 'web']);

        $dept = Department::firstOrCreate(['code' => 'COM'], ['name' => 'Commercial']);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('Admin');

        $this->merchandiser = User::factory()->create();
        $this->merchandiser->assignRole('Merchandiser');

        $this->operator = User::factory()->create();
        $this->operator->assignRole('Production Manager');

        $chemCat = MaterialCategory::create([
            'name' => 'Chemicals',
            'code' => 'CHEM',
        ]);

        $this->resin = Material::create([
            'material_category_id' => $chemCat->id,
            'code' => 'UPR-TEST',
            'name' => 'Unsaturated Polyester Resin',
            'uom' => 'kg',
            'current_stock' => 500.0,
            'standard_cost' => 200.0, // ৳200/kg
            'is_active' => true,
        ]);

        $this->styrene = Material::create([
            'material_category_id' => $chemCat->id,
            'code' => 'STY-TEST',
            'name' => 'Styrene Monomer',
            'uom' => 'kg',
            'current_stock' => 100.0,
            'standard_cost' => 150.0, // ৳150/kg
            'is_active' => true,
        ]);

        $this->cobalt = Material::create([
            'material_category_id' => $chemCat->id,
            'code' => 'COB-TEST',
            'name' => 'Cobalt Accelerator',
            'uom' => 'kg',
            'current_stock' => 50.0,
            'standard_cost' => 800.0, // ৳800/kg
            'is_active' => true,
        ]);

        $this->customer = Customer::create([
            'company_name' => 'Apex Fashion Test',
            'buyer_code' => 'BUY-APEX',
            'contact_person' => 'Mr. Karim',
            'email' => 'karim@apexfashion.com',
            'phone' => '+8801700000000',
            'currency' => 'USD',
        ]);
    }

    public function test_sample_recipe_cost_and_feasibility_calculations(): void
    {
        $sample = SampleRequest::create([
            'customer_id' => $this->customer->id,
            'requested_by' => $this->merchandiser->id,
            'sample_number' => 'SMP-TEST-001',
            'style_code' => 'ST-18L-01',
            'ligne' => 18,
            'target_price_per_gg' => 350.0, // ৳350 target selling price per GG
            'status' => 'lab_in_progress',
        ]);

        $recipe = SampleRecipe::create([
            'sample_request_id' => $sample->id,
            'recipe_code' => 'RCP-SMP-001',
            'name' => '18L Formulation',
            'resin_material_id' => $this->resin->id,
            'resin_kg' => 10.0, // 10 kg resin * 200 = ৳2,000
            'status' => 'draft',
        ]);

        // Styrene: 0.70 kg * 150 = ৳105
        SampleRecipeItem::create([
            'sample_recipe_id' => $recipe->id,
            'material_id' => $this->styrene->id,
            'ratio_pct' => 7.0,
            'quantity_kg' => 0.70,
        ]);

        // Cobalt: 0.03 kg * 800 = ৳24
        SampleRecipeItem::create([
            'sample_recipe_id' => $recipe->id,
            'material_id' => $this->cobalt->id,
            'ratio_pct' => 0.3,
            'quantity_kg' => 0.03,
        ]);

        // Total weight = 10 + 0.70 + 0.03 = 10.73 kg
        // Total cost = 2000 + 105 + 24 = 2129.00
        $this->assertEquals(10.73, $recipe->totalWeightKg());
        $this->assertEquals(2129.00, $recipe->calculateTotalCost());

        // Cost per kg = 2129 / 10.73 ≈ 198.4157
        $this->assertEquals(round(2129 / 10.73, 4), $recipe->costPerKg());

        // Check feasibility calculation for 18L
        $feasibility = $recipe->costFeasibility();
        $this->assertIsArray($feasibility);
        $this->assertGreaterThan(0, $feasibility['material_cost_per_gg']);
        $this->assertEquals(350.0, $feasibility['target_price_per_gg']);
        $this->assertGreaterThan(0, $feasibility['gross_margin_per_gg']);
        $this->assertGreaterThan(0, $feasibility['margin_percentage']);
    }

    public function test_production_order_budget_vs_actual_cost_and_variance(): void
    {
        $salesOrder = SalesOrder::create([
            'customer_id' => $this->customer->id,
            'created_by' => $this->merchandiser->id,
            'order_number' => 'SO-COST-001',
            'total_amount' => 50000,
            'status' => 'confirmed',
            'order_date' => now(),
            'delivery_due_date' => now()->addDays(14),
        ]);

        $orderItem = SalesOrderItem::create([
            'sales_order_id' => $salesOrder->id,
            'button_type' => 'polyester_sheet',
            'button_style_code' => 'ST-24L-01',
            'color_code' => 'BLK-01',
            'ligne' => 24,
            'quantity_gg' => 100, // 100 GG
            'unit_price_per_gg' => 500.0, // ৳500 / GG
            'line_total' => 50000.0,
        ]);

        $productionOrder = ProductionOrder::create([
            'sales_order_id' => $salesOrder->id,
            'sales_order_item_id' => $orderItem->id,
            'production_order_number' => 'PO-COST-001',
            'target_quantity_pieces' => 172800,
            'planned_production_pieces' => 180000,
            'status' => 'planned',
            'start_date' => now(),
        ]);

        // Create recipe: 110 kg resin * 200 = ৳22,000
        $recipe = ProductionOrderRecipe::create([
            'production_order_id' => $productionOrder->id,
            'resin_material_id' => $this->resin->id,
            'total_resin_kg' => 110.0,
            'batch_resin_kg' => 20.0,
            'planned_batches_count' => 6,
            'status' => 'active',
        ]);

        // Styrene: 7.7 kg * 150 = ৳1,155
        ProductionOrderRecipeItem::create([
            'production_order_recipe_id' => $recipe->id,
            'material_id' => $this->styrene->id,
            'ratio_pct' => 7.0,
            'total_quantity_kg' => 7.7,
            'batch_quantity_kg' => 1.4,
        ]);

        // Cobalt: 0.33 kg * 800 = ৳264
        ProductionOrderRecipeItem::create([
            'production_order_recipe_id' => $recipe->id,
            'material_id' => $this->cobalt->id,
            'ratio_pct' => 0.3,
            'total_quantity_kg' => 0.33,
            'batch_quantity_kg' => 0.06,
        ]);

        // Budgeted cost: 22000 + 1155 + 264 = ৳23,419
        $this->assertEquals(23419.00, $recipe->calculateEstimatedCost());
        $this->assertEquals(234.19, $recipe->costPerGg());

        // Cost Analysis on Order
        $analysis = $productionOrder->fresh()->costAnalysis();
        $this->assertEquals(23419.00, $analysis['budgeted_chemical_cost']);
        $this->assertEquals(0.0, $analysis['actual_chemical_cost']); // No batch issued yet
        $this->assertTrue($analysis['is_under_budget']);
        $this->assertEquals(23419.00, $analysis['variance_cost']);
        $this->assertEquals(50000.0, $analysis['total_revenue']);
        $this->assertEquals(26581.0, $analysis['estimated_gross_profit']); // 50,000 - 23,419
        $this->assertEquals(53.2, $analysis['estimated_margin_pct']);
    }

    public function test_confidentiality_rbac_access(): void
    {
        $sample = SampleRequest::create([
            'customer_id' => $this->customer->id,
            'requested_by' => $this->merchandiser->id,
            'sample_number' => 'SMP-TEST-002',
            'style_code' => 'ST-24L-02',
            'ligne' => 24,
            'target_price_per_gg' => 400.0,
            'status' => 'lab_in_progress',
        ]);

        $recipe = SampleRecipe::create([
            'sample_request_id' => $sample->id,
            'recipe_code' => 'RCP-SMP-002',
            'name' => '24L Formulation',
            'resin_material_id' => $this->resin->id,
            'resin_kg' => 1.0,
            'status' => 'draft',
        ]);

        // Admin request: canViewCosts must be true and feasibility attached
        $response = $this->actingAs($this->admin)->get(route('samples.show', $sample->id));
        $response->assertOk();
        $props = $response->original->getData()['page']['props'];
        $this->assertTrue($props['canViewCosts']);
        $this->assertNotNull($props['sample']['recipes'][0]['feasibility'] ?? null);

        // Store Keeper / Operator request: canViewCosts must be false
        $response = $this->actingAs($this->operator)->get(route('samples.show', $sample->id));
        $response->assertOk();
        $props = $response->original->getData()['page']['props'];
        $this->assertFalse($props['canViewCosts']);
        // Standard costs stripped for security
        $firstMaterial = $props['availableMaterials'][0] ?? [];
        $this->assertArrayNotHasKey('standard_cost', $firstMaterial);
    }
}
