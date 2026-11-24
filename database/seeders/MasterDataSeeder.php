<?php

namespace Database\Seeders;

use App\Models\Color;
use App\Models\Material;
use App\Models\MaterialCategory;
use App\Models\Machine;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\QcDefectCode;
use App\Models\Supplier;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['code' => 'BTN', 'name' => 'Garment Buttons'],
            ['code' => 'SPC', 'name' => 'Special Buttons'],
        ];
        foreach ($categories as $category) {
            ProductCategory::updateOrCreate(['code' => $category['code']], $category);
        }

        $colors = [
            ['code' => 'CHALK', 'name' => 'Chalk White'],
            ['code' => 'IVORY', 'name' => 'Ivory'],
            ['code' => 'BLACK', 'name' => 'Jet Black'],
            ['code' => 'NAVY', 'name' => 'Navy Blue'],
            ['code' => 'BROWN', 'name' => 'Dark Brown'],
            ['code' => 'CREAM', 'name' => 'Cream'],
        ];
        foreach ($colors as $color) {
            Color::updateOrCreate(['code' => $color['code']], $color);
        }

        $matCats = [
            ['code' => 'RES', 'name' => 'Resin & Polymers'],
            ['code' => 'CHEM', 'name' => 'Chemicals & Catalysts'],
            ['code' => 'ADD', 'name' => 'Additives & Pigments'],
            ['code' => 'PKG', 'name' => 'Packaging Materials'],
        ];
        foreach ($matCats as $cat) {
            MaterialCategory::updateOrCreate(['code' => $cat['code']], $cat);
        }

        $resin = MaterialCategory::query()->where('code', 'RES')->first();
        $chem = MaterialCategory::query()->where('code', 'CHEM')->first();
        $add = MaterialCategory::query()->where('code', 'ADD')->first();
        $pkg = MaterialCategory::query()->where('code', 'PKG')->first();

        $materials = [
            ['code' => 'UPR', 'name' => 'Unsaturated Polyester Resin', 'material_category_id' => $resin?->id, 'uom' => 'kg', 'standard_cost' => 95.00, 'current_stock' => 5000, 'reorder_level' => 500],
            ['code' => 'STY', 'name' => 'Styrene Monomer', 'material_category_id' => $chem?->id, 'uom' => 'kg', 'standard_cost' => 85.00, 'current_stock' => 800, 'reorder_level' => 100],
            ['code' => 'COB', 'name' => 'Cobalt Octoate Accelerator', 'material_category_id' => $chem?->id, 'uom' => 'kg', 'standard_cost' => 450.00, 'current_stock' => 50, 'reorder_level' => 10],
            ['code' => 'MEKP', 'name' => 'MEKP Catalyst', 'material_category_id' => $chem?->id, 'uom' => 'kg', 'standard_cost' => 380.00, 'current_stock' => 60, 'reorder_level' => 12],
            ['code' => 'PRL', 'name' => 'Pearl Powder', 'material_category_id' => $add?->id, 'uom' => 'kg', 'standard_cost' => 650.00, 'current_stock' => 40, 'reorder_level' => 8],
            ['code' => 'PIG', 'name' => 'Color Pigment Paste', 'material_category_id' => $add?->id, 'uom' => 'kg', 'standard_cost' => 520.00, 'current_stock' => 75, 'reorder_level' => 15],
            ['code' => 'PB001', 'name' => 'Polybag 25x35', 'material_category_id' => $pkg?->id, 'uom' => 'piece', 'standard_cost' => 0.25, 'current_stock' => 50000, 'reorder_level' => 5000],
            ['code' => 'CTN001', 'name' => 'Export Carton', 'material_category_id' => $pkg?->id, 'uom' => 'piece', 'standard_cost' => 35.00, 'current_stock' => 2000, 'reorder_level' => 200],
        ];
        foreach ($materials as $material) {
            Material::updateOrCreate(['code' => $material['code']], $material);
        }

        $warehouses = [
            ['code' => 'RMWH', 'name' => 'Raw Material Warehouse', 'type' => 'raw_material'],
            ['code' => 'WIP', 'name' => 'WIP Store', 'type' => 'wip'],
            ['code' => 'FGWH', 'name' => 'Finished Goods Warehouse', 'type' => 'finished_goods'],
            ['code' => 'PKG', 'name' => 'Packaging Store', 'type' => 'packaging'],
        ];
        foreach ($warehouses as $warehouse) {
            Warehouse::updateOrCreate(['code' => $warehouse['code']], $warehouse);
        }

        $machines = [
            ['code' => 'PM-CAST-01', 'name' => 'Resin Casting Machine 1', 'stage' => 'PM'],
            ['code' => 'PM-PUNCH-01', 'name' => 'Hydraulic Punching Press 1', 'stage' => 'PM'],
            ['code' => 'DS-TURN-01', 'name' => 'Automatic Turning Lathe 1', 'stage' => 'DESIGN'],
            ['code' => 'DS-DRILL-01', 'name' => 'Multi-Spindle Drilling Machine', 'stage' => 'DESIGN'],
            ['code' => 'DS-LASER-01', 'name' => 'Laser Engraving Unit', 'stage' => 'DESIGN'],
            ['code' => 'DS-POL-01', 'name' => 'Barrel Polishing Machine', 'stage' => 'DESIGN'],
            ['code' => 'QC-LINE-01', 'name' => 'QC Inspection Table', 'stage' => 'QC'],
        ];
        foreach ($machines as $machine) {
            Machine::updateOrCreate(['code' => $machine['code']], $machine);
        }

        $btnCat = ProductCategory::query()->where('code', 'BTN')->first();
        $chalk = Color::query()->where('code', 'CHALK')->first();
        $ivory = Color::query()->where('code', 'IVORY')->first();
        $black = Color::query()->where('code', 'BLACK')->first();

        $products = [
            ['style_code' => 'AB-POLY-CHALK-01', 'name' => 'Polyester 4-Hole Button Chalk', 'button_type' => 'polyester_sheet', 'ligne' => 18, 'holes' => '4_hole', 'finish' => 'chalk', 'color_id' => $chalk?->id, 'product_category_id' => $btnCat?->id, 'default_price_per_gg' => 12.50],
            ['style_code' => 'AB-POLY-IVORY-02', 'name' => 'Polyester 2-Hole Button Ivory', 'button_type' => 'polyester_sheet', 'ligne' => 16, 'holes' => '2_hole', 'finish' => 'glossy', 'color_id' => $ivory?->id, 'product_category_id' => $btnCat?->id, 'default_price_per_gg' => 11.25],
            ['style_code' => 'AB-POLY-BLK-03', 'name' => 'Polyester Shank Button Black', 'button_type' => 'polyester_sheet', 'ligne' => 24, 'holes' => 'shank', 'finish' => 'glossy', 'color_id' => $black?->id, 'product_category_id' => $btnCat?->id, 'default_price_per_gg' => 14.00],
            ['style_code' => 'AB-ROD-PEARL-01', 'name' => 'Polyester Rod Pearl Button', 'button_type' => 'polyester_rod', 'ligne' => 20, 'holes' => '4_hole', 'finish' => 'pearl', 'color_id' => $ivory?->id, 'product_category_id' => $btnCat?->id, 'default_price_per_gg' => 16.50],
        ];
        foreach ($products as $product) {
            Product::updateOrCreate(['style_code' => $product['style_code']], $product);
        }

        $defects = [
            ['code' => 'PINHOLES', 'name' => 'Pin Holes', 'severity' => 'minor'],
            ['code' => 'OFF_CENTER', 'name' => 'Off Center Hole', 'severity' => 'major'],
            ['code' => 'FLASH', 'name' => 'Excess Flash', 'severity' => 'minor'],
            ['code' => 'CRACK', 'name' => 'Crack / Chipping', 'severity' => 'critical'],
            ['code' => 'COLOR_VAR', 'name' => 'Color Variation', 'severity' => 'minor'],
            ['code' => 'ROUGH_EDGE', 'name' => 'Rough Edge / Burr', 'severity' => 'minor'],
        ];
        foreach ($defects as $defect) {
            QcDefectCode::updateOrCreate(['code' => $defect['code']], $defect);
        }

        Supplier::updateOrCreate(['code' => 'SUP-001'], [
            'company_name' => 'ChemSource BD',
            'contact_person' => 'Mr. Karim',
            'phone' => '+880-1234-567890',
            'email' => 'sales@chemsource.example.com',
            'payment_terms' => 'Net 30 Days',
        ]);
    }
}
