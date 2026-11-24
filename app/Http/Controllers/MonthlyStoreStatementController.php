<?php

namespace App\Http\Controllers;

use App\Models\ChemicalBatch;
use App\Models\Material;
use App\Models\MaterialCategory;
use App\Models\MonthlyStoreStatement;
use App\Models\MonthlyStoreStatementItem;
use App\Models\StockLedger;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class MonthlyStoreStatementController extends Controller
{
    public function index(Request $request): Response
    {
        $tab = (string) $request->query('tab', 'monthly');
        $rawMonth = trim((string) $request->query('month', ''));
        $rawDate = trim((string) $request->query('date', ''));

        // Standardize date (defaults to today)
        $selectedDate = ! empty($rawDate) ? $rawDate : now()->toDateString();

        // Standardize month (e.g. "2026-08" or "2026-11")
        $carbonMonth = $this->parseMonthInput($rawMonth);
        $monthKey = $carbonMonth->format('Y-m'); // e.g. "2026-08"
        $monthLabel = $carbonMonth->format('F - Y'); // e.g. "August - 2026"

        // Available saved statements
        $savedStatements = MonthlyStoreStatement::query()
            ->latest('id')
            ->get(['id', 'month_year', 'title', 'total_stock_price', 'total_used_price', 'total_balance_price', 'created_at']);

        // Generate clean list of selectable month options (all values strictly YYYY-MM)
        $monthOptions = $this->buildMonthOptions($savedStatements);

        // Fetch or dynamically compute monthly statement
        $statementData = $this->resolveMonthlyStatement($carbonMonth);

        // Fetch Daily Consumption Data for $selectedDate
        $dailyData = $this->resolveDailyConsumption($selectedDate);

        return Inertia::render('Warehouse/MonthlyStatement/Index', [
            'tab' => $tab,
            'selectedMonth' => $statementData['month_key'],
            'selectedMonthLabel' => $statementData['month_label'],
            'selectedDate' => $selectedDate,
            'formattedDate' => Carbon::parse($selectedDate)->format('l, d F Y'),
            'monthOptions' => $monthOptions,
            'savedStatements' => $savedStatements,
            'currentStatement' => $statementData['statement'],
            'groupedItems' => $statementData['grouped_items'],
            'isSavedSnapshot' => $statementData['is_saved_snapshot'],
            'dailyData' => $dailyData,
        ]);
    }

    public function show(MonthlyStoreStatement $statement): Response
    {
        // Try parsing statement's month_year into YYYY-MM
        $carbon = $this->parseMonthInput($statement->month_year);

        return redirect()->route('monthly-statements.index', [
            'tab' => 'monthly',
            'month' => $carbon->format('Y-m'),
        ]);
    }

    public function print(Request $request, $id = null): Response
    {
        $rawMonth = $request->query('month');
        $statement = null;

        if ($id && is_numeric($id)) {
            $statement = MonthlyStoreStatement::with('items')->find($id);
            if ($statement) {
                $carbon = $this->parseMonthInput($statement->month_year);
                $statementData = $this->resolveMonthlyStatement($carbon);
                $statement = $statementData['statement'];
                $groupedItems = $statementData['grouped_items'];
            }
        }

        if (! $statement) {
            $carbon = $this->parseMonthInput($rawMonth);
            $statementData = $this->resolveMonthlyStatement($carbon);
            $statement = $statementData['statement'];
            $groupedItems = $statementData['grouped_items'];
        }

        return Inertia::render('Warehouse/MonthlyStatement/Print', [
            'statement' => $statement,
            'groupedItems' => $groupedItems ?? [],
        ]);
    }

    public function printDaily(Request $request): Response
    {
        $date = $request->query('date', now()->toDateString());
        $dailyData = $this->resolveDailyConsumption($date);

        return Inertia::render('Warehouse/MonthlyStatement/PrintDaily', [
            'date' => $date,
            'formattedDate' => Carbon::parse($date)->format('l, d F Y'),
            'dailyData' => $dailyData,
        ]);
    }

    /**
     * Freeze / Save a dynamically calculated monthly statement into database
     */
    public function saveSnapshot(Request $request)
    {
        $monthInput = $request->validate([
            'month' => ['required', 'string'],
        ])['month'];

        $carbon = $this->parseMonthInput($monthInput);
        $statementData = $this->resolveMonthlyStatement($carbon);
        $st = (array) $statementData['statement'];

        DB::transaction(function () use ($statementData, $st) {
            $saved = MonthlyStoreStatement::updateOrCreate(
                ['month_year' => $statementData['month_label']],
                [
                    'title' => 'Monthly Statement Of Store (Chemical & Ohters)',
                    'total_prvs_stock_price' => $st['total_prvs_stock_price'],
                    'total_store_in_price' => $st['total_store_in_price'],
                    'total_stock_price' => $st['total_stock_price'],
                    'total_used_price' => $st['total_used_price'],
                    'total_balance_price' => $st['total_balance_price'],
                    'notes' => 'Audited monthly store statement for '.$statementData['month_label'],
                    'created_by' => auth()->id(),
                ]
            );

            $saved->items()->delete();

            $items = is_array($st['items']) ? $st['items'] : $st['items']->toArray();

            foreach ($items as $item) {
                $itemArr = (array) $item;
                MonthlyStoreStatementItem::create([
                    'monthly_store_statement_id' => $saved->id,
                    'material_id' => $itemArr['material_id'] ?? null,
                    'sl_no' => $itemArr['sl_no'],
                    'section' => $itemArr['section'],
                    'item_name' => $itemArr['item_name'],
                    'uom' => $itemArr['uom'] ?? 'kg',
                    'unit_price' => $itemArr['unit_price'],
                    'prvs_stock' => $itemArr['prvs_stock'],
                    'prvs_stock_price' => $itemArr['prvs_stock_price'],
                    'new_unit_price' => $itemArr['new_unit_price'],
                    'store_in' => $itemArr['store_in'],
                    'store_in_price' => $itemArr['store_in_price'],
                    'total_stock' => $itemArr['total_stock'],
                    'total_stock_price' => $itemArr['total_stock_price'],
                    'used' => $itemArr['used'],
                    'used_price' => $itemArr['used_price'],
                    'new_balance' => $itemArr['new_balance'],
                    'balance_price' => $itemArr['balance_price'],
                    'remarks' => $itemArr['remarks'] ?? null,
                ]);
            }
        });

        return redirect()->back()->with('success', "Monthly store statement for {$statementData['month_label']} saved as an audited snapshot.");
    }

    /**
     * Parse any month input (e.g. "2026-08", "August - 2026", "2026-11", "") into Carbon
     */
    private function parseMonthInput(?string $input): Carbon
    {
        if (empty($input)) {
            // Default to August 2026 if saved statement exists, or current month
            $hasAugust = MonthlyStoreStatement::where('month_year', 'like', '%August%2026%')->exists();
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
     * Resolve saved statement or calculate dynamically from StockLedger
     *
     * @return array<string, mixed>
     */
    private function resolveMonthlyStatement(Carbon $carbon): array
    {
        $monthKey = $carbon->format('Y-m'); // e.g. "2026-08"
        $monthLabel = $carbon->format('F - Y'); // e.g. "August - 2026"
        $monthName = $carbon->format('F');
        $year = $carbon->format('Y');

        // 1. Try to find existing saved statement by month_year
        $saved = MonthlyStoreStatement::with('items')
            ->where(function ($query) use ($monthLabel, $monthKey, $monthName, $year) {
                $query->where('month_year', $monthLabel)
                    ->orWhere('month_year', $monthKey)
                    ->orWhere('month_year', 'like', "%{$monthName}%{$year}%");
            })
            ->first();

        if ($saved) {
            $groupedItems = [];
            foreach ($saved->items as $item) {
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

        // 2. Dynamically calculate from Materials & StockLedger
        $startDate = $carbon->copy()->startOfMonth();
        $endDate = $carbon->copy()->endOfMonth();

        $materials = Material::with('category')
            ->where('is_active', true)
            ->orderBy('code')
            ->get();

        $items = [];
        $sl = 1;
        $totalPrvsPrice = 0;
        $totalStoreInPrice = 0;
        $totalStockPrice = 0;
        $totalUsedPrice = 0;
        $totalBalancePrice = 0;

        foreach ($materials as $mat) {
            $catName = $mat->category?->name ?? 'Chemical Items';
            $section = 'Chemical Items';
            if (stripos($catName, 'Pearl') !== false) {
                $section = 'Pearl Items';
            } elseif (stripos($catName, 'Pigment') !== false) {
                $section = 'Pigment Taiwan & Others';
            }

            // Receipts during this month
            $storeIn = (float) StockLedger::where('material_id', $mat->id)
                ->where('transaction_type', 'receipt')
                ->whereBetween('created_at', [$startDate, $endDate])
                ->sum('quantity_in');

            $storeInPrice = (float) StockLedger::where('material_id', $mat->id)
                ->where('transaction_type', 'receipt')
                ->whereBetween('created_at', [$startDate, $endDate])
                ->selectRaw('SUM(quantity_in * unit_cost) as val')
                ->value('val') ?? ($storeIn * (float) $mat->standard_cost);

            // Used during this month (Manual issues + recipe deductions)
            $used = (float) StockLedger::where('material_id', $mat->id)
                ->whereIn('transaction_type', ['issue', 'scrap'])
                ->whereBetween('created_at', [$startDate, $endDate])
                ->sum('quantity_out');

            $usedPrice = (float) StockLedger::where('material_id', $mat->id)
                ->whereIn('transaction_type', ['issue', 'scrap'])
                ->whereBetween('created_at', [$startDate, $endDate])
                ->selectRaw('SUM(quantity_out * unit_cost) as val')
                ->value('val') ?? ($used * (float) $mat->standard_cost);

            // Balance at end of this month
            if ($endDate->isFuture() || $startDate->isCurrentMonth()) {
                $newBalance = (float) $mat->current_stock;
            } else {
                $lastLedger = StockLedger::where('material_id', $mat->id)
                    ->where('created_at', '<=', $endDate)
                    ->latest('id')
                    ->first();
                $newBalance = $lastLedger ? (float) $lastLedger->balance_after : (float) $mat->current_stock;
            }

            $totalStock = $newBalance + $used;
            $prvsStock = max(0, $totalStock - $storeIn);

            $unitPrice = (float) $mat->standard_cost;
            $prvsStockPrice = $prvsStock * $unitPrice;
            $calculatedTotalStockPrice = $totalStock * $unitPrice;
            $balancePrice = $newBalance * $unitPrice;
            $newUnitPrice = ($storeIn > 0 && $storeInPrice > 0) ? round($storeInPrice / $storeIn, 2) : $unitPrice;

            $totalPrvsPrice += $prvsStockPrice;
            $totalStoreInPrice += $storeInPrice;
            $totalStockPrice += $calculatedTotalStockPrice;
            $totalUsedPrice += $usedPrice;
            $totalBalancePrice += $balancePrice;

            $items[] = [
                'id' => $mat->id,
                'material_id' => $mat->id,
                'sl_no' => $sl++,
                'section' => $section,
                'item_name' => $mat->name,
                'uom' => $mat->uom,
                'unit_price' => $unitPrice,
                'prvs_stock' => $prvsStock,
                'prvs_stock_price' => $prvsStockPrice,
                'new_unit_price' => $newUnitPrice,
                'store_in' => $storeIn,
                'store_in_price' => $storeInPrice,
                'total_stock' => $totalStock,
                'total_stock_price' => $calculatedTotalStockPrice,
                'used' => $used,
                'used_price' => $usedPrice,
                'new_balance' => $newBalance,
                'balance_price' => $balancePrice,
                'remarks' => null,
            ];
        }

        $groupedItems = [];
        foreach ($items as $item) {
            $groupedItems[$item['section']][] = (object) $item;
        }

        $virtualStatement = [
            'id' => null,
            'month_year' => $monthLabel,
            'title' => 'Monthly Statement Of Store (Chemical & Ohters)',
            'total_prvs_stock_price' => round($totalPrvsPrice, 2),
            'total_store_in_price' => round($totalStoreInPrice, 2),
            'total_stock_price' => round($totalStockPrice, 2),
            'total_used_price' => round($totalUsedPrice, 2),
            'total_balance_price' => round($totalBalancePrice, 2),
            'notes' => 'Live calculated statement for '.$monthLabel,
            'items' => array_map(fn ($i) => (object) $i, $items),
        ];

        return [
            'month_key' => $monthKey,
            'month_label' => $monthLabel,
            'statement' => (object) $virtualStatement,
            'grouped_items' => $groupedItems,
            'is_saved_snapshot' => false,
        ];
    }

    /**
     * Resolve daily consumption logs and statistics for $selectedDate
     *
     * @return array<string, mixed>
     */
    private function resolveDailyConsumption(string $date): array
    {
        $logs = StockLedger::query()
            ->with(['material.category', 'warehouse', 'createdBy'])
            ->whereNotNull('material_id')
            ->whereDate('created_at', $date)
            ->latest('id')
            ->get();

        $batches = ChemicalBatch::query()
            ->with(['productionJob.productionOrder.salesOrder.customer', 'mixedBy'])
            ->whereDate('created_at', $date)
            ->latest('id')
            ->get();

        $totalUsedQty = 0;
        $totalUsedCost = 0;
        $totalInQty = 0;
        $totalInCost = 0;
        $usedItemNames = [];

        foreach ($logs as $log) {
            $qtyOut = (float) $log->quantity_out;
            $qtyIn = (float) $log->quantity_in;
            $cost = (float) ($log->unit_cost ?: ($log->material?->standard_cost ?? 0));

            if ($qtyOut > 0) {
                $totalUsedQty += $qtyOut;
                $totalUsedCost += ($qtyOut * $cost);
                if ($log->material) {
                    $usedItemNames[$log->material->name] = ($usedItemNames[$log->material->name] ?? 0) + $qtyOut;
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
            'total_used_qty' => round($totalUsedQty, 3),
            'total_used_cost' => round($totalUsedCost, 2),
            'total_in_qty' => round($totalInQty, 3),
            'total_in_cost' => round($totalInCost, 2),
            'recipe_batches_count' => $batches->count(),
            'total_logs_count' => $logs->count(),
            'distinct_items_used' => count($usedItemNames),
            'used_breakdown' => $usedItemNames,
            'logs' => $logs,
            'batches' => $batches,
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
        $savedKeys = [];

        // 1. Identify which YYYY-MM months are saved
        foreach ($savedStatements as $st) {
            $carbon = $this->parseMonthInput($st->month_year);
            $key = $carbon->format('Y-m');
            $savedKeys[$key] = $st->month_year;
        }

        // 2. Build 2026 months (Jan - Dec)
        for ($m = 1; $m <= 12; $m++) {
            $date = Carbon::create(2026, $m, 1);
            $key = $date->format('Y-m');
            $monthName = $date->format('F Y');

            $isSaved = isset($savedKeys[$key]);
            $isCurrent = $date->isCurrentMonth();

            $suffix = '';
            if ($isSaved) {
                $suffix = ' · [Audited Statement 🔒]';
            } elseif ($isCurrent) {
                $suffix = ' · [Current Month · Live 🟢]';
            }

            $options[] = [
                'value' => $key,
                'label' => $monthName.$suffix,
                'is_saved' => $isSaved,
            ];
        }

        // 3. Add late 2025 months
        for ($m = 11; $m <= 12; $m++) {
            $date = Carbon::create(2025, $m, 1);
            $key = $date->format('Y-m');
            $options[] = [
                'value' => $key,
                'label' => $date->format('F Y'),
                'is_saved' => isset($savedKeys[$key]),
            ];
        }

        return $options;
    }
}
