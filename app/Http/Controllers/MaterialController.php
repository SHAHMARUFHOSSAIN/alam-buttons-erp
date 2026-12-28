<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\MaterialCategory;
use App\Models\SampleRecipe;
use App\Models\SampleRecipeItem;
use App\Models\StockLedger;
use App\Models\Supplier;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MaterialController extends Controller
{
    public const UOMS = ['kg', 'drum', 'litre', 'gram', 'piece', 'meter', 'bag', 'can', 'set'];

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $categoryId = $request->query('category_id');
        $stockStatus = (string) $request->query('stock_status', 'all');
        $tab = (string) $request->query('tab', 'inventory');

        $materialsQuery = Material::query()
            ->with('category:id,name,code')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%");
                });
            })
            ->when(! empty($categoryId), function ($query) use ($categoryId) {
                $query->where('material_category_id', $categoryId);
            })
            ->when($stockStatus === 'low', function ($query) {
                $query->whereColumn('current_stock', '<=', 'reorder_level')
                    ->where('current_stock', '>', 0);
            })
            ->when($stockStatus === 'out', function ($query) {
                $query->where('current_stock', '<=', 0);
            })
            ->when($stockStatus === 'available', function ($query) {
                $query->whereColumn('current_stock', '>', 'reorder_level');
            })
            ->orderBy('code');

        $materials = $materialsQuery->paginate(20)->withQueryString();

        // High-level store metrics
        $all = Material::query()->get(['id', 'current_stock', 'reorder_level', 'standard_cost']);
        $totalItems = $all->count();
        $lowStockCount = $all->filter(fn ($m) => (float) $m->current_stock <= (float) $m->reorder_level && (float) $m->current_stock > 0)->count();
        $outOfStockCount = $all->filter(fn ($m) => (float) $m->current_stock <= 0)->count();
        $totalValuation = (float) $all->sum(fn ($m) => (float) $m->current_stock * (float) $m->standard_cost);

        // Recent stock movements (Ledger history: stock in, manual issues, auto recipe deductions)
        $ledgersQuery = StockLedger::query()
            ->with(['material:id,code,name,uom,material_category_id', 'material.category:id,name', 'warehouse:id,code,name', 'createdBy:id,name,email'])
            ->whereNotNull('material_id')
            ->when($search !== '', function ($query) use ($search) {
                $query->whereHas('material', function ($q) use ($search) {
                    $q->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%");
                })->orWhere('notes', 'like', "%{$search}%");
            })
            ->latest('id');

        $ledgers = $ledgersQuery->paginate(25)->withQueryString();

        // Simplified list of all materials for modal dropdowns
        $allMaterials = Material::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'uom', 'current_stock', 'reorder_level', 'standard_cost']);

        return Inertia::render('Masters/Materials/Index', [
            'materials' => $materials,
            'ledgers' => $ledgers,
            'allMaterials' => $allMaterials,
            'categories' => MaterialCategory::query()->orderBy('name')->get(['id', 'code', 'name']),
            'suppliers' => Supplier::query()->where('is_active', true)->orderBy('company_name')->get(['id', 'code', 'company_name']),
            'warehouses' => Warehouse::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name', 'type']),
            'metrics' => [
                'total_items' => $totalItems,
                'low_stock_count' => $lowStockCount,
                'out_of_stock_count' => $outOfStockCount,
                'healthy_stock_count' => max(0, $totalItems - $lowStockCount - $outOfStockCount),
                'total_valuation' => round($totalValuation, 2),
            ],
            'filters' => [
                'search' => $search,
                'category_id' => $categoryId ? (int) $categoryId : null,
                'stock_status' => $stockStatus,
                'tab' => $tab,
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Masters/Materials/Form', $this->formData(null));
    }

    public function store(Request $request)
    {
        Material::create($this->validated($request));

        return redirect()->route('materials.index')->with('success', 'Material created successfully.');
    }

    public function edit(Material $material): Response
    {
        return Inertia::render('Masters/Materials/Form', $this->formData($material));
    }

    public function update(Request $request, Material $material)
    {
        $material->update($this->validated($request, $material));

        return redirect()->route('materials.index')->with('success', 'Material updated successfully.');
    }

    public function destroy(Material $material)
    {
        $hasHistory = $material->stockLedgers()->exists()
            || SampleRecipe::query()->where('resin_material_id', $material->id)->exists()
            || SampleRecipeItem::query()->where('material_id', $material->id)->exists();

        if ($hasHistory) {
            return back()->with('error', "Cannot delete '{$material->name}' because it has stock ledger or recipe history.");
        }

        $name = $material->name;
        $material->delete();

        return redirect()->route('materials.index')->with('success', "Material '{$name}' deleted.");
    }

    /**
     * Store Keeper / Factory Store: Record incoming stock (Purchase / Supply Arrival)
     */
    public function stockIn(Request $request, Material $material)
    {
        $data = $request->validate([
            'quantity' => ['required', 'numeric', 'min:0.001'],
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
            'warehouse_id' => ['nullable', 'exists:warehouses,id'],
            'supplier_name' => ['nullable', 'string', 'max:150'],
            'challan_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $quantity = (float) $data['quantity'];
        $unitCost = ! empty($data['unit_cost']) ? (float) $data['unit_cost'] : (float) $material->standard_cost;

        $warehouse = ! empty($data['warehouse_id'])
            ? Warehouse::find($data['warehouse_id'])
            : (Warehouse::where('type', 'raw_material')->first() ?? Warehouse::first());

        DB::transaction(function () use ($material, $quantity, $unitCost, $warehouse, $data) {
            $material->increment('current_stock', $quantity);

            $noteDetails = [];
            if (! empty($data['challan_number'])) {
                $noteDetails[] = 'Challan/Memo: '.$data['challan_number'];
            }
            if (! empty($data['supplier_name'])) {
                $noteDetails[] = 'Supplier: '.$data['supplier_name'];
            }
            if (! empty($data['notes'])) {
                $noteDetails[] = $data['notes'];
            }

            $compiledNotes = ! empty($noteDetails)
                ? 'Stock In · '.implode(' · ', $noteDetails)
                : 'Stock In · Received to Factory Store';

            if ($warehouse) {
                StockLedger::create([
                    'warehouse_id' => $warehouse->id,
                    'material_id' => $material->id,
                    'transaction_type' => 'receipt',
                    'reference_type' => 'manual_stock_in',
                    'quantity_in' => $quantity,
                    'quantity_out' => 0,
                    'balance_after' => (float) $material->fresh()->current_stock,
                    'unit_cost' => $unitCost,
                    'notes' => $compiledNotes,
                    'created_by' => auth()->id(),
                ]);
            }
        });

        $balance = (float) $material->fresh()->current_stock;

        return redirect()->back()->with('success', "Stock In recorded! Added {$quantity} {$material->uom} to {$material->name} (Code: {$material->code}). Current stock balance: {$balance} {$material->uom}.");
    }

    /**
     * Store Keeper / Factory Store: Record manual material issue (Floor use, maintenance, cleaning, damage, etc.)
     */
    public function stockOut(Request $request, Material $material)
    {
        $currentStock = (float) $material->current_stock;

        $data = $request->validate([
            'quantity' => ['required', 'numeric', 'min:0.001', 'max:'.$currentStock],
            'purpose' => ['required', 'string', 'max:100'],
            'issued_to' => ['nullable', 'string', 'max:150'],
            'warehouse_id' => ['nullable', 'exists:warehouses,id'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $quantity = (float) $data['quantity'];
        $warehouse = ! empty($data['warehouse_id'])
            ? Warehouse::find($data['warehouse_id'])
            : (Warehouse::where('type', 'raw_material')->first() ?? Warehouse::first());

        DB::transaction(function () use ($material, $quantity, $warehouse, $data) {
            $material->decrement('current_stock', $quantity);

            $noteDetails = ['Purpose: '.$data['purpose']];
            if (! empty($data['issued_to'])) {
                $noteDetails[] = 'Issued To: '.$data['issued_to'];
            }
            if (! empty($data['notes'])) {
                $noteDetails[] = $data['notes'];
            }

            $compiledNotes = 'Manual Stock Out · '.implode(' · ', $noteDetails);

            if ($warehouse) {
                StockLedger::create([
                    'warehouse_id' => $warehouse->id,
                    'material_id' => $material->id,
                    'transaction_type' => 'issue',
                    'reference_type' => 'manual_stock_out',
                    'quantity_in' => 0,
                    'quantity_out' => $quantity,
                    'balance_after' => (float) $material->fresh()->current_stock,
                    'unit_cost' => (float) $material->standard_cost,
                    'notes' => $compiledNotes,
                    'created_by' => auth()->id(),
                ]);
            }
        });

        $balance = (float) $material->fresh()->current_stock;

        return redirect()->back()->with('success', "Stock Out recorded! Issued {$quantity} {$material->uom} from {$material->name} (Code: {$material->code}). Remaining stock balance: {$balance} {$material->uom}.");
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(?Material $material): array
    {
        return [
            'material' => $material,
            'categories' => MaterialCategory::query()->orderBy('name')->get(),
            'uoms' => self::UOMS,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Material $material = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('materials', 'code')->ignore($material?->id)],
            'name' => ['required', 'string', 'max:150'],
            'material_category_id' => ['nullable', 'exists:material_categories,id'],
            'uom' => ['required', Rule::in(self::UOMS)],
            'standard_cost' => ['required', 'numeric', 'min:0'],
            'current_stock' => ['required', 'numeric', 'min:0'],
            'reorder_level' => ['required', 'numeric', 'min:0'],
            'is_active' => ['boolean'],
        ]);
    }
}
