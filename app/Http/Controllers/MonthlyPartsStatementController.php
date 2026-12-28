<?php

namespace App\Http\Controllers;

use App\Models\Machine;
use App\Models\MonthlyPartsStatement;
use App\Models\MonthlyPartsStatementItem;
use App\Models\SparePart;
use App\Models\SparePartLedger;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class MonthlyPartsStatementController extends Controller
{
    public function index(Request $request): Response
    {
        $tab = (string) $request->query('tab', 'monthly');
        $rawMonth = trim((string) $request->query('month', ''));
        $rawDate = trim((string) $request->query('date', ''));
        $search = trim((string) $request->query('search', ''));
        $sectionFilter = trim((string) $request->query('section', ''));

        // Standardize date (defaults to today)
        $selectedDate = ! empty($rawDate) ? $rawDate : now()->toDateString();

        // Standardize month (e.g. "2026-08" or "2026-11")
        $carbonMonth = $this->parseMonthInput($rawMonth);
        $monthKey = $carbonMonth->format('Y-m'); // e.g. "2026-08"
        $monthLabel = $carbonMonth->format('F - Y'); // e.g. "August - 2026"

        // Available saved statements
        $savedStatements = MonthlyPartsStatement::query()
            ->latest('id')
            ->get(['id', 'month_year', 'title', 'total_stock', 'total_used', 'total_balance', 'total_stock_price', 'total_used_price', 'total_balance_price', 'created_at']);

        // Generate clean list of selectable month options (all values strictly YYYY-MM)
        $monthOptions = $this->buildMonthOptions($savedStatements);

        // Fetch or dynamically compute monthly statement
        $statementData = $this->resolveMonthlyStatement($carbonMonth, $search, $sectionFilter);

        // Fetch Daily Issuance / Consumption Data for $selectedDate
        $dailyData = $this->resolveDailyPartsUsage($selectedDate);

        // List of spare parts and machines for modal actions
        $spareParts = SparePart::where('is_active', true)->orderBy('name')->get(['id', 'code', 'name', 'section', 'uom', 'unit_price', 'current_stock', 'reorder_level', 'shelf_location']);
        $machines = Machine::where('is_active', true)->orderBy('name')->get(['id', 'code', 'name', 'stage', 'status']);

        $sections = [
            'Spare Parts Items (Button)',
            'Belt Items',
            'Bearing Items',
            'Otherts Items',
            'Documents Items',
            'Elastic Spare Parts Items',
        ];

        return Inertia::render('Warehouse/PartsStatement/Index', [
            'tab' => $tab,
            'selectedMonth' => $statementData['month_key'],
            'selectedMonthLabel' => $statementData['month_label'],
            'selectedDate' => $selectedDate,
            'formattedDate' => Carbon::parse($selectedDate)->format('l, d F Y'),
            'monthOptions' => $monthOptions,
            'savedStatements' => $savedStatements,
            'currentStatement' => $statementData['statement'],
            'groupedItems' => $statementData['grouped_items'],
            'sections' => $sections,
            'isSavedSnapshot' => $statementData['is_saved_snapshot'],
            'dailyData' => $dailyData,
            'spareParts' => $spareParts,
            'machines' => $machines,
            'search' => $search,
            'sectionFilter' => $sectionFilter,
        ]);
    }

    public function show(MonthlyPartsStatement $statement): Response
    {
        $carbon = $this->parseMonthInput($statement->month_year);

        return redirect()->route('monthly-parts-statements.index', [
            'tab' => 'monthly',
            'month' => $carbon->format('Y-m'),
        ]);
    }

    public function print(Request $request, $id = null): Response
    {
        $rawMonth = $request->query('month');
        $statement = null;

        if ($id && is_numeric($id)) {
            $statement = MonthlyPartsStatement::with('items')->find($id);
            if ($statement) {
                $carbon = $this->parseMonthInput($statement->month_year);
                $statementData = $this->resolveMonthlyStatement($carbon, '', '');
                $statement = $statementData['statement'];
                $groupedItems = $statementData['grouped_items'];
            }
        }

        if (! $statement) {
            $carbon = $this->parseMonthInput($rawMonth);
            $statementData = $this->resolveMonthlyStatement($carbon, '', '');
            $statement = $statementData['statement'];
            $groupedItems = $statementData['grouped_items'];
        }

        $showValuation = filter_var($request->query('show_price', false), FILTER_VALIDATE_BOOLEAN);

        return Inertia::render('Warehouse/PartsStatement/Print', [
            'statement' => $statement,
            'groupedItems' => $groupedItems ?? [],
            'showValuation' => $showValuation,
        ]);
    }

    public function printDaily(Request $request): Response
    {
        $date = $request->query('date', now()->toDateString());
        $dailyData = $this->resolveDailyPartsUsage($date);

        return Inertia::render('Warehouse/PartsStatement/PrintDaily', [
            'date' => $date,
            'formattedDate' => Carbon::parse($date)->format('l, d F Y'),
            'dailyData' => $dailyData,
        ]);
    }

    /**
     * Create a new master spare part item (with optional opening stock).
     */
    public function storePart(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => ['nullable', 'string', 'max:50', 'unique:spare_parts,code'],
            'section' => ['required', 'string', 'max:100'],
            'uom' => ['required', 'string', 'max:20'],
            'unit_price' => ['nullable', 'numeric', 'min:0'],
            'opening_stock' => ['nullable', 'numeric', 'min:0'],
            'reorder_level' => ['nullable', 'numeric', 'min:0'],
            'shelf_location' => ['nullable', 'string', 'max:100'],
        ]);

        $part = DB::transaction(function () use ($validated) {
            $baseSlug = strtoupper(Str::slug(substr($validated['section'], 0, 4) . '-' . $validated['name']));
            $baseCode = substr('PRT-' . ($baseSlug ?: 'ITEM'), 0, 45);
            $code = ! empty($validated['code']) ? strtoupper(trim($validated['code'])) : $baseCode;
            $suffix = 1;
            while (SparePart::where('code', $code)->exists()) {
                $code = substr($baseCode, 0, 42) . '-' . $suffix++;
            }

            $openingStock = round((float) ($validated['opening_stock'] ?? 0), 2);
            $unitPrice = round((float) ($validated['unit_price'] ?? 0), 2);
            $reorderLevel = round((float) ($validated['reorder_level'] ?? 5), 2);

            $part = SparePart::create([
                'code' => $code,
                'name' => trim($validated['name']),
                'section' => trim($validated['section']),
                'uom' => trim($validated['uom']) ?: 'Pis',
                'unit_price' => $unitPrice,
                'current_stock' => $openingStock,
                'reorder_level' => $reorderLevel,
                'shelf_location' => ! empty($validated['shelf_location']) ? trim($validated['shelf_location']) : null,
                'is_active' => true,
            ]);

            if ($openingStock > 0) {
                SparePartLedger::create([
                    'spare_part_id' => $part->id,
                    'transaction_type' => 'receipt',
                    'reference_type' => 'opening_stock',
                    'quantity_in' => $openingStock,
                    'quantity_out' => 0,
                    'balance_after' => $openingStock,
                    'unit_cost' => $unitPrice,
                    'purpose' => 'Initial / Opening Stock',
                    'notes' => 'Added new spare part to store catalog',
                    'created_by' => auth()->id(),
                ]);
            }

            // If a saved snapshot already exists for the current month, sync it there too
            $currentMonthKey = now()->format('Y-m');
            $statement = MonthlyPartsStatement::where('month_year', $currentMonthKey)
                ->orWhere('month_year', now()->format('F - Y'))
                ->first();

            if ($statement) {
                $nextSl = ((int) $statement->items()->max('sl_no')) + 1;
                $lineTotal = round($openingStock * $unitPrice, 2);

                MonthlyPartsStatementItem::create([
                    'monthly_parts_statement_id' => $statement->id,
                    'spare_part_id' => $part->id,
                    'sl_no' => $nextSl,
                    'section' => $part->section,
                    'item_name' => $part->name,
                    'uom' => $part->uom,
                    'unit_price' => $unitPrice,
                    'prvs_stock' => 0,
                    'prvs_stock_price' => 0,
                    'store_in' => $openingStock,
                    'store_in_price' => $lineTotal,
                    'total_stock' => $openingStock,
                    'total_stock_price' => $lineTotal,
                    'used' => 0,
                    'used_price' => 0,
                    'new_balance' => $openingStock,
                    'balance_price' => $lineTotal,
                ]);

                $statement->recalculateTotals();
            }

            return $part;
        });

        return redirect()->back()->with('success', "Spare part '{$part->name}' ({$part->code}) added successfully.");
    }

    /**
     * Update a master spare part directly (used for dynamic live months).
     */
    public function updatePart(Request $request, SparePart $sparePart)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'section' => ['required', 'string', 'max:100'],
            'uom' => ['required', 'string', 'max:20'],
            'unit_price' => ['required', 'numeric', 'min:0'],
            'reorder_level' => ['nullable', 'numeric', 'min:0'],
            'shelf_location' => ['nullable', 'string', 'max:100'],
        ]);

        $sparePart->update([
            'name' => trim($validated['name']),
            'section' => trim($validated['section']),
            'uom' => trim($validated['uom']) ?: 'Pis',
            'unit_price' => round((float) $validated['unit_price'], 2),
            'reorder_level' => round((float) ($validated['reorder_level'] ?? $sparePart->reorder_level), 2),
            'shelf_location' => array_key_exists('shelf_location', $validated)
                ? (! empty($validated['shelf_location']) ? trim($validated['shelf_location']) : null)
                : $sparePart->shelf_location,
        ]);

        return redirect()->back()->with('success', "Updated spare part '{$sparePart->name}' successfully.");
    }

    /**
     * Delete or archive a master spare part.
     */
    public function destroyPart(SparePart $sparePart)
    {
        $hasHistory = $sparePart->ledgers()->exists() || $sparePart->statementItems()->exists();

        if ($hasHistory) {
            $sparePart->update(['is_active' => false]);

            return redirect()->back()->with('success', "Spare part '{$sparePart->name}' has history and was removed from active store.");
        }

        $name = $sparePart->name;
        $sparePart->delete();

        return redirect()->back()->with('success', "Spare part '{$name}' deleted.");
    }

    /**
     * Update unit price for a specific statement item and master spare part
     */
    public function updatePrice(Request $request, $itemId)
    {
        $validated = $request->validate([
            'unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        $item = MonthlyPartsStatementItem::with('statement')->findOrFail($itemId);
        $newPrice = (float) $validated['unit_price'];

        $item->recalculateWithUnitPrice($newPrice);

        if ($item->statement) {
            $item->statement->recalculateTotals();
        }

        return redirect()->back()->with('success', "Price updated for '{$item->item_name}' to ৳" . number_format($newPrice, 2));
    }

    /**
     * Update an entire statement item (rates, quantities, remarks)
     */
    public function updateItem(Request $request, $itemId)
    {
        $validated = $request->validate([
            'unit_price' => ['nullable', 'numeric', 'min:0'],
            'prvs_stock' => ['nullable', 'numeric', 'min:0'],
            'store_in' => ['nullable', 'numeric', 'min:0'],
            'used' => ['nullable', 'numeric', 'min:0'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);

        $item = MonthlyPartsStatementItem::with(['statement', 'sparePart'])->findOrFail($itemId);

        DB::transaction(function () use ($item, $validated) {
            if (isset($validated['unit_price'])) {
                $item->unit_price = round((float) $validated['unit_price'], 2);
                if ($item->sparePart) {
                    $item->sparePart->update(['unit_price' => $item->unit_price]);
                }
            }

            if (isset($validated['prvs_stock'])) {
                $item->prvs_stock = (float) $validated['prvs_stock'];
            }

            if (isset($validated['store_in'])) {
                $item->store_in = (float) $validated['store_in'];
            }

            if (isset($validated['used'])) {
                $item->used = (float) $validated['used'];
            }

            if (array_key_exists('remarks', $validated)) {
                $item->remarks = $validated['remarks'];
            }

            $item->total_stock = $item->prvs_stock + $item->store_in;
            $item->new_balance = max(0, $item->total_stock - $item->used);

            $rate = (float) $item->unit_price;
            $item->prvs_stock_price = round($item->prvs_stock * $rate, 2);
            $item->store_in_price = round($item->store_in * $rate, 2);
            $item->total_stock_price = round($item->total_stock * $rate, 2);
            $item->used_price = round($item->used * $rate, 2);
            $item->balance_price = round($item->new_balance * $rate, 2);
            $item->save();

            if ($item->sparePart) {
                $item->sparePart->update(['current_stock' => $item->new_balance]);
            }

            if ($item->statement) {
                $item->statement->recalculateTotals();
            }
        });

        return redirect()->back()->with('success', "Updated item '{$item->item_name}' successfully.");
    }

    /**
     * Bulk update unit prices
     */
    public function bulkUpdatePrices(Request $request)
    {
        $validated = $request->validate([
            'prices' => ['required', 'array'],
            'prices.*.id' => ['required', 'integer'],
            'prices.*.unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        $statement = null;

        DB::transaction(function () use ($validated, &$statement) {
            foreach ($validated['prices'] as $p) {
                $item = MonthlyPartsStatementItem::find($p['id']);
                if ($item) {
                    $item->recalculateWithUnitPrice((float) $p['unit_price']);
                    $statement = $item->statement;
                }
            }

            if ($statement) {
                $statement->recalculateTotals();
            }
        });

        return redirect()->back()->with('success', 'Parts prices updated successfully.');
    }

    /**
     * Record parts stock in (Receipt)
     */
    public function stockIn(Request $request)
    {
        $validated = $request->validate([
            'spare_part_id' => ['nullable', 'exists:spare_parts,id'],
            'statement_item_id' => ['nullable', 'exists:monthly_parts_statement_items,id'],
            'statement_id' => ['nullable', 'exists:monthly_parts_statements,id'],
            'quantity' => ['required', 'numeric', 'min:0.01'],
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
            'supplier' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $item = null;
        if (! empty($validated['statement_item_id'])) {
            $item = MonthlyPartsStatementItem::find($validated['statement_item_id']);
        }

        $part = null;
        if ($item && $item->spare_part_id) {
            $part = SparePart::find($item->spare_part_id);
        } elseif (! empty($validated['spare_part_id'])) {
            $part = SparePart::find($validated['spare_part_id']);
        }

        if (! $part && ! $item) {
            return redirect()->back()->withErrors(['spare_part_id' => 'Please select a spare part.']);
        }

        $qty = (float) $validated['quantity'];
        $cost = isset($validated['unit_cost']) && $validated['unit_cost'] > 0 
            ? (float) $validated['unit_cost'] 
            : (float) ($part?->unit_price ?? $item?->unit_price ?? 0);

        DB::transaction(function () use ($part, $item, $qty, $cost, $validated) {
            $currentStock = $part ? (float) $part->current_stock : ($item ? (float) $item->new_balance : 0);
            $newStock = $currentStock + $qty;

            if ($part) {
                SparePartLedger::create([
                    'spare_part_id' => $part->id,
                    'transaction_type' => 'receipt',
                    'reference_type' => 'manual_stock_in',
                    'quantity_in' => $qty,
                    'quantity_out' => 0,
                    'balance_after' => $newStock,
                    'unit_cost' => $cost,
                    'purpose' => 'Store In / Purchase Receipt',
                    'notes' => $validated['notes'] ?? (! empty($validated['supplier']) ? "Supplier: {$validated['supplier']}" : null),
                    'created_by' => auth()->id(),
                ]);

                $part->update([
                    'current_stock' => $newStock,
                    'unit_price' => $cost > 0 ? $cost : $part->unit_price,
                ]);
            }

            // Locate active statement
            $statement = null;
            if (! empty($validated['statement_id'])) {
                $statement = MonthlyPartsStatement::find($validated['statement_id']);
            } elseif ($item) {
                $statement = $item->statement;
            }

            if (! $statement) {
                $currentMonthKey = now()->format('Y-m');
                $statement = MonthlyPartsStatement::where('month_year', $currentMonthKey)->orWhere('month_year', now()->format('F - Y'))->first();
            }

            if ($statement && ! $item && $part) {
                $item = MonthlyPartsStatementItem::where('monthly_parts_statement_id', $statement->id)
                    ->where('spare_part_id', $part->id)
                    ->first();
            }

            if ($item) {
                $item->store_in += $qty;
                $item->total_stock = $item->prvs_stock + $item->store_in;
                $item->new_balance = $item->total_stock - $item->used;
                if ($cost > 0) {
                    $item->unit_price = $cost;
                }
                $item->store_in_price = round($item->store_in * $item->unit_price, 2);
                $item->total_stock_price = round($item->total_stock * $item->unit_price, 2);
                $item->balance_price = round($item->new_balance * $item->unit_price, 2);
                $item->save();
            }

            if ($statement) {
                $statement->recalculateTotals();
            }
        });

        $partName = $part?->name ?? $item?->item_name ?? 'Item';
        return redirect()->back()->with('success', "Stock In recorded for {$partName}: +{$qty} Pis.");
    }

    /**
     * Record parts issue (Maintenance / Machine / Floor)
     */
    public function issue(Request $request)
    {
        $validated = $request->validate([
            'spare_part_id' => ['nullable', 'exists:spare_parts,id'],
            'statement_item_id' => ['nullable', 'exists:monthly_parts_statement_items,id'],
            'statement_id' => ['nullable', 'exists:monthly_parts_statements,id'],
            'quantity' => ['required', 'numeric', 'min:0.01'],
            'machine_id' => ['nullable', 'exists:machines,id'],
            'issued_to' => ['nullable', 'string', 'max:150'],
            'purpose' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $item = null;
        if (! empty($validated['statement_item_id'])) {
            $item = MonthlyPartsStatementItem::find($validated['statement_item_id']);
        }

        $part = null;
        if ($item && $item->spare_part_id) {
            $part = SparePart::find($item->spare_part_id);
        } elseif (! empty($validated['spare_part_id'])) {
            $part = SparePart::find($validated['spare_part_id']);
        }

        $qty = (float) $validated['quantity'];
        $availableStock = $part ? (float) $part->current_stock : ($item ? (float) $item->new_balance : 0);

        if ($availableStock < $qty) {
            $partName = $part?->name ?? $item?->item_name ?? 'this item';
            return redirect()->back()->withErrors([
                'quantity' => "Insufficient stock for {$partName}. Available stock: {$availableStock} Pis.",
            ]);
        }

        DB::transaction(function () use ($part, $item, $qty, $validated) {
            $currentStock = $part ? (float) $part->current_stock : ($item ? (float) $item->new_balance : 0);
            $newStock = max(0, $currentStock - $qty);

            if ($part) {
                SparePartLedger::create([
                    'spare_part_id' => $part->id,
                    'transaction_type' => 'issue',
                    'reference_type' => ! empty($validated['machine_id']) ? 'machine_maintenance' : 'floor_issue',
                    'quantity_in' => 0,
                    'quantity_out' => $qty,
                    'balance_after' => $newStock,
                    'unit_cost' => (float) $part->unit_price,
                    'machine_id' => $validated['machine_id'] ?? null,
                    'issued_to' => $validated['issued_to'] ?? null,
                    'purpose' => $validated['purpose'] ?? 'Machine Maintenance / Replacement',
                    'notes' => $validated['notes'] ?? null,
                    'created_by' => auth()->id(),
                ]);

                $part->update(['current_stock' => $newStock]);
            }

            // Locate active statement
            $statement = null;
            if (! empty($validated['statement_id'])) {
                $statement = MonthlyPartsStatement::find($validated['statement_id']);
            } elseif ($item) {
                $statement = $item->statement;
            }

            if (! $statement) {
                $currentMonthKey = now()->format('Y-m');
                $statement = MonthlyPartsStatement::where('month_year', $currentMonthKey)->orWhere('month_year', now()->format('F - Y'))->first();
            }

            if ($statement && ! $item && $part) {
                $item = MonthlyPartsStatementItem::where('monthly_parts_statement_id', $statement->id)
                    ->where('spare_part_id', $part->id)
                    ->first();
            }

            if ($item) {
                $item->used += $qty;
                $item->new_balance = max(0, $item->total_stock - $item->used);
                $item->used_price = round($item->used * $item->unit_price, 2);
                $item->balance_price = round($item->new_balance * $item->unit_price, 2);
                $item->save();
            }

            if ($statement) {
                $statement->recalculateTotals();
            }
        });

        $partName = $part?->name ?? $item?->item_name ?? 'Item';
        return redirect()->back()->with('success', "Parts issued for {$partName}: -{$qty} Pis.");
    }

    /**
     * Freeze / Save a monthly parts statement
     */
    public function saveSnapshot(Request $request)
    {
        $monthInput = $request->validate([
            'month' => ['required', 'string'],
        ])['month'];

        $carbon = $this->parseMonthInput($monthInput);
        $statementData = $this->resolveMonthlyStatement($carbon, '', '');
        $st = (array) $statementData['statement'];

        DB::transaction(function () use ($statementData, $st) {
            $saved = MonthlyPartsStatement::updateOrCreate(
                ['month_year' => $statementData['month_label']],
                [
                    'title' => 'Monthly Statement Of Store (Parts & Ohters)',
                    'total_prvs_stock' => $st['total_prvs_stock'],
                    'total_store_in' => $st['total_store_in'],
                    'total_stock' => $st['total_stock'],
                    'total_used' => $st['total_used'],
                    'total_balance' => $st['total_balance'],
                    'total_prvs_stock_price' => $st['total_prvs_stock_price'],
                    'total_store_in_price' => $st['total_store_in_price'],
                    'total_stock_price' => $st['total_stock_price'],
                    'total_used_price' => $st['total_used_price'],
                    'total_balance_price' => $st['total_balance_price'],
                    'presented_by' => 'MD. Khalilur Rahaman (Store In-Charge Officer)',
                    'notes' => 'Audited monthly parts statement for ' . $statementData['month_label'],
                    'created_by' => auth()->id(),
                ]
            );

            $saved->items()->delete();

            $items = is_array($st['items']) ? $st['items'] : $st['items']->toArray();

            foreach ($items as $item) {
                $itemArr = (array) $item;
                MonthlyPartsStatementItem::create([
                    'monthly_parts_statement_id' => $saved->id,
                    'spare_part_id' => $itemArr['spare_part_id'] ?? null,
                    'sl_no' => $itemArr['sl_no'],
                    'section' => $itemArr['section'],
                    'item_name' => $itemArr['item_name'],
                    'uom' => $itemArr['uom'] ?? 'Pis',
                    'unit_price' => $itemArr['unit_price'] ?? 0,
                    'prvs_stock' => $itemArr['prvs_stock'],
                    'prvs_stock_price' => $itemArr['prvs_stock_price'] ?? 0,
                    'store_in' => $itemArr['store_in'],
                    'store_in_price' => $itemArr['store_in_price'] ?? 0,
                    'total_stock' => $itemArr['total_stock'],
                    'total_stock_price' => $itemArr['total_stock_price'] ?? 0,
                    'used' => $itemArr['used'],
                    'used_price' => $itemArr['used_price'] ?? 0,
                    'new_balance' => $itemArr['new_balance'],
                    'balance_price' => $itemArr['balance_price'] ?? 0,
                    'remarks' => $itemArr['remarks'] ?? null,
                ]);
            }
        });

        return redirect()->back()->with('success', "Monthly parts statement for {$statementData['month_label']} saved as an audited snapshot.");
    }

    /**
     * Parse any month input (e.g. "2026-08", "August - 2026", "2026-11", "") into Carbon
     */
    private function parseMonthInput(?string $input): Carbon
    {
        if (empty($input)) {
            $hasAugust = MonthlyPartsStatement::where('month_year', 'like', '%August%2026%')->orWhere('month_year', '2026-08')->exists();
            if ($hasAugust) {
                return Carbon::create(2026, 8, 1);
            }
            return now()->startOfMonth();
        }

        try {
            $clean = trim(str_replace([' - ', '-', '  '], [' ', ' ', ' '], $input));
            if (preg_match('/^\d{4}\s+\d{1,2}$/', $clean)) {
                return Carbon::createFromFormat('Y m', $clean)->startOfMonth();
            }
            return Carbon::parse($clean)->startOfMonth();
        } catch (\Exception $e) {
            return Carbon::create(2026, 8, 1);
        }
    }

    /**
     * Resolve saved statement or calculate dynamically from SparePartLedger
     *
     * @return array<string, mixed>
     */
    private function resolveMonthlyStatement(Carbon $carbon, string $search = '', string $sectionFilter = ''): array
    {
        $monthKey = $carbon->format('Y-m'); // e.g. "2026-08"
        $monthLabel = $carbon->format('F - Y'); // e.g. "August - 2026"
        $monthName = $carbon->format('F');
        $year = $carbon->format('Y');

        // 1. Try to find existing saved statement by month_year
        $saved = MonthlyPartsStatement::with('items')
            ->where(function ($query) use ($monthLabel, $monthKey, $monthName, $year) {
                $query->where('month_year', $monthLabel)
                    ->orWhere('month_year', $monthKey)
                    ->orWhere('month_year', 'like', "%{$monthName}%{$year}%");
            })
            ->first();

        if ($saved) {
            $items = $saved->items;

            // Apply search & section filters if provided
            if (! empty($search)) {
                $items = $items->filter(function ($item) use ($search) {
                    return stripos($item->item_name, $search) !== false || stripos($item->section, $search) !== false;
                });
            }

            if (! empty($sectionFilter)) {
                $items = $items->filter(function ($item) use ($sectionFilter) {
                    return $item->section === $sectionFilter;
                });
            }

            $groupedItems = [];
            foreach ($items as $item) {
                $groupedItems[$item->section][] = $item;
            }

            return [
                'month_key' => $monthKey,
                'month_label' => $saved->month_year,
                'statement' => $saved,
                'grouped_items' => $groupedItems,
                'is_saved_snapshot' => true,
            ];
        }

        // 2. Dynamically calculate from SparePart & SparePartLedger
        $startDate = $carbon->copy()->startOfMonth();
        $endDate = $carbon->copy()->endOfMonth();

        $parts = SparePart::where('is_active', true)->orderBy('section')->orderBy('name')->get();

        $items = [];
        $sl = 1;
        $totalPrvs = 0;
        $totalIn = 0;
        $totalStock = 0;
        $totalUsed = 0;
        $totalBal = 0;
        $totalPrvsPrice = 0;
        $totalInPrice = 0;
        $totalStockPrice = 0;
        $totalUsedPrice = 0;
        $totalBalPrice = 0;

        foreach ($parts as $part) {
            $inQty = (float) SparePartLedger::where('spare_part_id', $part->id)
                ->where('transaction_type', 'receipt')
                ->whereBetween('created_at', [$startDate, $endDate])
                ->sum('quantity_in');

            $usedQty = (float) SparePartLedger::where('spare_part_id', $part->id)
                ->where('transaction_type', 'issue')
                ->whereBetween('created_at', [$startDate, $endDate])
                ->sum('quantity_out');

            // Previous stock before this month
            $priorIn = (float) SparePartLedger::where('spare_part_id', $part->id)
                ->where('transaction_type', 'receipt')
                ->where('created_at', '<', $startDate)
                ->sum('quantity_in');
            $priorUsed = (float) SparePartLedger::where('spare_part_id', $part->id)
                ->where('transaction_type', 'issue')
                ->where('created_at', '<', $startDate)
                ->sum('quantity_out');

            $prvsQty = max(0, $priorIn - $priorUsed);
            if ($prvsQty == 0 && $inQty == 0 && $usedQty == 0) {
                $prvsQty = (float) $part->current_stock;
            }

            $tStock = $prvsQty + $inQty;
            $newBal = $tStock - $usedQty;
            $unitPrice = (float) $part->unit_price;

            $prvsPrice = round($prvsQty * $unitPrice, 2);
            $inPrice = round($inQty * $unitPrice, 2);
            $stockPrice = round($tStock * $unitPrice, 2);
            $usedPrice = round($usedQty * $unitPrice, 2);
            $balPrice = round($newBal * $unitPrice, 2);

            $itemObj = (object) [
                'id' => null,
                'spare_part_id' => $part->id,
                'code' => $part->code,
                'sl_no' => $sl++,
                'section' => $part->section,
                'item_name' => $part->name,
                'uom' => $part->uom ?? 'Pis',
                'unit_price' => $unitPrice,
                'reorder_level' => (float) $part->reorder_level,
                'shelf_location' => $part->shelf_location,
                'prvs_stock' => $prvsQty,
                'prvs_stock_price' => $prvsPrice,
                'store_in' => $inQty,
                'store_in_price' => $inPrice,
                'total_stock' => $tStock,
                'total_stock_price' => $stockPrice,
                'used' => $usedQty,
                'used_price' => $usedPrice,
                'new_balance' => $newBal,
                'balance_price' => $balPrice,
                'remarks' => null,
            ];

            if (empty($search) || stripos($part->name, $search) !== false) {
                if (empty($sectionFilter) || $part->section === $sectionFilter) {
                    $items[] = $itemObj;
                }
            }

            $totalPrvs += $prvsQty;
            $totalIn += $inQty;
            $totalStock += $tStock;
            $totalUsed += $usedQty;
            $totalBal += $newBal;
            $totalPrvsPrice += $prvsPrice;
            $totalInPrice += $inPrice;
            $totalStockPrice += $stockPrice;
            $totalUsedPrice += $usedPrice;
            $totalBalPrice += $balPrice;
        }

        $dynamicStatement = (object) [
            'id' => null,
            'month_year' => $monthLabel,
            'title' => 'Monthly Statement Of Store (Parts & Ohters)',
            'total_prvs_stock' => $totalPrvs,
            'total_store_in' => $totalIn,
            'total_stock' => $totalStock,
            'total_used' => $totalUsed,
            'total_balance' => $totalBal,
            'total_prvs_stock_price' => $totalPrvsPrice,
            'total_store_in_price' => $totalInPrice,
            'total_stock_price' => $totalStockPrice,
            'total_used_price' => $totalUsedPrice,
            'total_balance_price' => $totalBalPrice,
            'presented_by' => 'MD. Khalilur Rahaman (Store In-Charge Officer)',
            'items' => $items,
        ];

        $groupedItems = [];
        foreach ($items as $item) {
            $groupedItems[$item->section][] = $item;
        }

        return [
            'month_key' => $monthKey,
            'month_label' => $monthLabel,
            'statement' => $dynamicStatement,
            'grouped_items' => $groupedItems,
            'is_saved_snapshot' => false,
        ];
    }

    /**
     * Resolve daily parts usage logs and statistics for $selectedDate
     *
     * @return array<string, mixed>
     */
    private function resolveDailyPartsUsage(string $date): array
    {
        $logs = SparePartLedger::query()
            ->with(['sparePart', 'machine', 'createdBy'])
            ->whereDate('created_at', $date)
            ->latest('id')
            ->get();

        $totalUsedQty = 0;
        $totalUsedCost = 0;
        $totalInQty = 0;
        $totalInCost = 0;
        $usedParts = [];
        $machinesServiced = [];

        foreach ($logs as $log) {
            $qtyOut = (float) $log->quantity_out;
            $qtyIn = (float) $log->quantity_in;
            $cost = (float) ($log->unit_cost ?: ($log->sparePart?->unit_price ?? 0));

            if ($qtyOut > 0) {
                $totalUsedQty += $qtyOut;
                $totalUsedCost += ($qtyOut * $cost);
                if ($log->sparePart) {
                    $usedParts[$log->sparePart->name] = ($usedParts[$log->sparePart->name] ?? 0) + $qtyOut;
                }
                if ($log->machine) {
                    $machinesServiced[$log->machine->name] = ($machinesServiced[$log->machine->name] ?? 0) + $qtyOut;
                }
            }

            if ($qtyIn > 0) {
                $totalInQty += $qtyIn;
                $totalInCost += ($qtyIn * $cost);
            }
        }

        return [
            'date' => $date,
            'formatted_date' => Carbon::parse($date)->format('l, d F Y'),
            'total_used_qty' => round($totalUsedQty, 2),
            'total_used_cost' => round($totalUsedCost, 2),
            'total_in_qty' => round($totalInQty, 2),
            'total_in_cost' => round($totalInCost, 2),
            'total_logs_count' => $logs->count(),
            'distinct_parts_used' => count($usedParts),
            'machines_serviced_count' => count($machinesServiced),
            'used_parts_breakdown' => $usedParts,
            'machines_breakdown' => $machinesServiced,
            'logs' => $logs,
        ];
    }

    /**
     * Generate clean, standardized list of month options (all values strictly YYYY-MM)
     *
     * @param  \Illuminate\Support\Collection  $savedStatements
     * @return array<int, array<string, mixed>>
     */
    private function buildMonthOptions($savedStatements): array
    {
        $options = [];
        $seen = [];

        // 1. Add saved statements first
        foreach ($savedStatements as $saved) {
            $carbon = $this->parseMonthInput($saved->month_year);
            $key = $carbon->format('Y-m');
            if (! isset($seen[$key])) {
                $seen[$key] = true;
                $options[] = [
                    'value' => $key,
                    'label' => $carbon->format('F - Y') . ' (Saved Snapshot)',
                    'is_saved' => true,
                ];
            }
        }

        // 2. Ensure August 2026 is always available
        $augustKey = '2026-08';
        if (! isset($seen[$augustKey])) {
            $seen[$augustKey] = true;
            $options[] = [
                'value' => $augustKey,
                'label' => 'August - 2026 (Store Official)',
                'is_saved' => true,
            ];
        }

        // 3. Current month
        $currentKey = now()->format('Y-m');
        if (! isset($seen[$currentKey])) {
            $seen[$currentKey] = true;
            $options[] = [
                'value' => $currentKey,
                'label' => now()->format('F - Y') . ' (Live Current)',
                'is_saved' => false,
            ];
        }

        // 4. Past 6 months
        for ($i = 1; $i <= 6; $i++) {
            $dt = now()->subMonths($i);
            $k = $dt->format('Y-m');
            if (! isset($seen[$k])) {
                $seen[$k] = true;
                $options[] = [
                    'value' => $k,
                    'label' => $dt->format('F - Y'),
                    'is_saved' => false,
                ];
            }
        }

        return $options;
    }
}
