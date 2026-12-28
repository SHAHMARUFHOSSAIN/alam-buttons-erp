<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\DeliveryChallan;
use App\Models\FactoryExpense;
use App\Models\FinishedGoodLot;
use App\Models\ItAsset;
use App\Models\Machine;
use App\Models\MachineMaintenanceLog;
use App\Models\Material;
use App\Models\ProductionJob;
use App\Models\ProductionOrder;
use App\Models\QcInspection;
use App\Models\QcInspectionResult;
use App\Models\SalesInvoice;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\SampleRequest;
use App\Models\ScrapRecord;
use App\Models\SparePart;
use App\Models\SparePartLedger;
use App\Models\SupplierBill;
use App\Models\SupplierPayment;
use App\Services\ButtonUnits;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ExecutiveReportController extends Controller
{
    public function index(Request $request): Response
    {
        $preset = (string) $request->query('preset', 'this_month');
        $rawFrom = trim((string) $request->query('from', ''));
        $rawTo = trim((string) $request->query('to', ''));
        $activeTab = (string) $request->query('tab', 'overview');

        [$fromDate, $toDate, $resolvedPreset] = $this->resolveDateRange($preset, $rawFrom, $rawTo);

        $applyDateFilter = function ($query, string $column) use ($fromDate, $toDate) {
            if ($fromDate && $toDate) {
                $query->whereBetween($column, [$fromDate->copy()->startOfDay(), $toDate->copy()->endOfDay()]);
            }
            return $query;
        };

        $applyDateColFilter = function ($query, string $column) use ($fromDate, $toDate) {
            if ($fromDate && $toDate) {
                $query->whereBetween($column, [$fromDate->toDateString(), $toDate->toDateString()]);
            }
            return $query;
        };

        // =========================================================================
        // 1. COMMERCIAL & SALES ANALYTICS
        // =========================================================================
        $ordersQuery = SalesOrder::query()->with(['customer:id,company_name,buyer_code', 'items']);
        $applyDateColFilter($ordersQuery, 'order_date');
        $orders = $ordersQuery->get();

        $activeOrders = $orders->where('status', '!=', 'cancelled');
        $totalOrderValue = round((float) $activeOrders->sum('total_amount'), 2);
        $totalOrderedGg = round((float) $activeOrders->sum(fn ($o) => $o->items->sum('quantity_gg')), 4);
        $totalOrderedPieces = ButtonUnits::ggToPieces($totalOrderedGg);

        $orderStatusBreakdown = collect(['draft', 'confirmed', 'in_production', 'partially_delivered', 'completed', 'cancelled'])
            ->map(function (string $status) use ($orders) {
                $subset = $orders->where('status', $status);
                return [
                    'status' => $status,
                    'label' => ucwords(str_replace('_', ' ', $status)),
                    'count' => $subset->count(),
                    'amount' => round((float) $subset->sum('total_amount'), 2),
                ];
            })
            ->values();

        // Top Buyers Leaderboard (period order metrics + current open receivables)
        $openInvoicesByCustomer = SalesInvoice::query()
            ->whereNotIn('status', ['cancelled', 'paid'])
            ->selectRaw('customer_id, SUM(outstanding_amount) as due')
            ->groupBy('customer_id')
            ->pluck('due', 'customer_id');

        $topBuyers = $activeOrders
            ->groupBy('customer_id')
            ->map(function ($group, $customerId) use ($openInvoicesByCustomer) {
                $first = $group->first();
                $gg = (float) $group->sum(fn ($o) => $o->items->sum('quantity_gg'));
                return [
                    'customer_id' => (int) $customerId,
                    'company_name' => $first->customer?->company_name ?? 'Unknown Buyer',
                    'buyer_code' => $first->customer?->buyer_code ?? '—',
                    'orders_count' => $group->count(),
                    'total_gg' => round($gg, 2),
                    'total_pieces' => ButtonUnits::ggToPieces($gg),
                    'total_amount' => round((float) $group->sum('total_amount'), 2),
                    'open_due' => round((float) ($openInvoicesByCustomer[$customerId] ?? 0), 2),
                ];
            })
            ->sortByDesc('total_amount')
            ->take(10)
            ->values();

        // Top Button Types & Styles in Period
        $orderIds = $activeOrders->pluck('id');
        $orderItems = $orderIds->isNotEmpty()
            ? SalesOrderItem::query()->whereIn('sales_order_id', $orderIds)->get()
            : collect();

        $buttonTypeBreakdown = $orderItems
            ->groupBy('button_type')
            ->map(function ($items, $type) {
                $gg = (float) $items->sum('quantity_gg');
                return [
                    'type' => ucwords(str_replace('_', ' ', (string) $type)),
                    'lines_count' => $items->count(),
                    'total_gg' => round($gg, 2),
                    'total_pieces' => ButtonUnits::ggToPieces($gg),
                    'revenue' => round((float) $items->sum('line_total'), 2),
                ];
            })
            ->sortByDesc('revenue')
            ->values();

        $topStyles = $orderItems
            ->groupBy('button_style_code')
            ->map(function ($items, $style) {
                $gg = (float) $items->sum('quantity_gg');
                return [
                    'style_code' => (string) $style,
                    'button_type' => ucwords(str_replace('_', ' ', (string) $items->first()->button_type)),
                    'total_gg' => round($gg, 2),
                    'total_pieces' => ButtonUnits::ggToPieces($gg),
                    'revenue' => round((float) $items->sum('line_total'), 2),
                ];
            })
            ->sortByDesc('revenue')
            ->take(8)
            ->values();

        // Samples Funnel
        $samplesQuery = SampleRequest::query();
        $applyDateFilter($samplesQuery, 'created_at');
        $samples = $samplesQuery->get();
        $samplesTotal = $samples->count();
        $samplesApproved = $samples->whereIn('status', ['approved', 'converted'])->count();
        $samplesRejected = $samples->where('status', 'rejected')->count();
        $samplesConverted = $samples->where('status', 'converted')->count();
        $samplesInProgress = $samples->whereIn('status', ['pending', 'lab_in_progress', 'in_casting', 'in_machining', 'in_polishing', 'sample_ready'])->count();

        $sampleSummary = [
            'total' => $samplesTotal,
            'in_progress' => $samplesInProgress,
            'approved' => $samplesApproved,
            'converted' => $samplesConverted,
            'rejected' => $samplesRejected,
            'approval_rate' => $samplesTotal > 0 ? round(($samplesApproved / $samplesTotal) * 100, 1) : 0,
        ];

        // =========================================================================
        // 2. PRODUCTION FLOOR, QC & WASTAGE ANALYTICS
        // =========================================================================
        $prodOrdersQuery = ProductionOrder::query();
        $applyDateFilter($prodOrdersQuery, 'created_at');
        $prodOrders = $prodOrdersQuery->get();

        $productionStatusBreakdown = collect(['planned', 'in_casting', 'in_machining', 'in_qc', 'completed', 'cancelled'])
            ->map(fn ($st) => [
                'status' => $st,
                'label' => ucwords(str_replace('_', ' ', $st)),
                'count' => $prodOrders->where('status', $st)->count(),
            ])
            ->values();

        $jobsQuery = ProductionJob::query();
        $applyDateFilter($jobsQuery, 'created_at');
        $jobs = $jobsQuery->get();

        $stageLabels = [
            'STAGE_PM' => 'Material Prep & Casting',
            'STAGE_DESIGN' => 'Tooling, Turning & Machining',
            'STAGE_QC_PACKING' => 'QC Inspection & Packing',
        ];

        $floorStageSummary = collect(['STAGE_PM', 'STAGE_DESIGN', 'STAGE_QC_PACKING'])
            ->map(function ($stage) use ($jobs, $stageLabels) {
                $group = $jobs->where('stage', $stage);
                $good = (int) $group->sum('good_output_pieces');
                $defect = (int) $group->sum('defect_pieces');
                return [
                    'stage' => $stage,
                    'label' => $stageLabels[$stage] ?? $stage,
                    'total_jobs' => $group->count(),
                    'pending' => $group->where('status', 'pending')->count(),
                    'in_progress' => $group->where('status', 'in_progress')->count(),
                    'completed' => $group->where('status', 'completed')->count(),
                    'good_pieces' => $good,
                    'defect_pieces' => $defect,
                    'defect_rate' => ($good + $defect) > 0 ? round(($defect / ($good + $defect)) * 100, 1) : 0,
                ];
            })
            ->values();

        // Finished Goods Output in Period
        $lotsQuery = FinishedGoodLot::query();
        $applyDateFilter($lotsQuery, 'created_at');
        $periodLots = $lotsQuery->get();
        $producedPiecesPeriod = (int) $periodLots->sum('total_pieces_produced');

        // Live All-Time Finished Goods & Extra Free Stock Snapshot
        $allLots = FinishedGoodLot::query()->get(['total_pieces_produced', 'order_allocated_pieces', 'excess_free_stock_pieces']);
        $fgTotalProduced = (int) $allLots->sum('total_pieces_produced');
        $fgOrderAllocated = (int) $allLots->sum('order_allocated_pieces');
        $fgExtraFreeStock = (int) $allLots->sum('excess_free_stock_pieces');

        // QC Inspections in Period
        $qcQuery = QcInspection::query();
        $applyDateFilter($qcQuery, 'created_at');
        $qcInspections = $qcQuery->get();
        $qcPassedPieces = (int) $qcInspections->sum('passed_pieces');
        $qcRejectedPieces = (int) $qcInspections->sum('rejected_pieces');
        $qcReworkPieces = (int) $qcInspections->sum('rework_pieces');
        $qcTotalChecked = $qcPassedPieces + $qcRejectedPieces + $qcReworkPieces;

        $qcSummary = [
            'total_inspections' => $qcInspections->count(),
            'passed_pieces' => $qcPassedPieces,
            'rejected_pieces' => $qcRejectedPieces,
            'rework_pieces' => $qcReworkPieces,
            'pass_rate' => $qcTotalChecked > 0 ? round(($qcPassedPieces / $qcTotalChecked) * 100, 1) : 100,
        ];

        $topDefectsQuery = QcInspectionResult::query()
            ->with('defectCode:id,code,name,severity');
        if ($fromDate && $toDate) {
            $topDefectsQuery->whereHas('inspection', fn ($q) => $q->whereBetween('created_at', [$fromDate->copy()->startOfDay(), $toDate->copy()->endOfDay()]));
        }
        $topDefects = $topDefectsQuery->get()
            ->groupBy('qc_defect_code_id')
            ->map(function ($rows) {
                $code = $rows->first()->defectCode;
                return [
                    'code' => $code?->code ?? 'N/A',
                    'name' => $code?->name ?? 'Unknown Defect',
                    'severity' => $code?->severity ?? 'minor',
                    'pieces' => (int) $rows->sum('quantity_pieces'),
                ];
            })
            ->sortByDesc('pieces')
            ->take(6)
            ->values();

        // Scrap & Wastage in Period
        $scrapQuery = ScrapRecord::query();
        $applyDateFilter($scrapQuery, 'created_at');
        $scraps = $scrapQuery->get();
        $scrapByType = $scraps
            ->groupBy('scrap_type')
            ->map(fn ($rows, $type) => [
                'type' => ucwords(str_replace('_', ' ', (string) $type)),
                'entries' => $rows->count(),
                'pieces' => (int) $rows->sum('quantity_pieces'),
                'kg' => round((float) $rows->sum('quantity_kg'), 2),
            ])
            ->sortByDesc('pieces')
            ->values();

        // Delivery Challans in Period
        $challanQuery = DeliveryChallan::query();
        $applyDateColFilter($challanQuery, 'challan_date');
        $challans = $challanQuery->get();
        $dispatchedGg = round((float) $challans->whereIn('status', ['dispatched', 'delivered'])->sum('total_quantity_gg'), 4);

        // =========================================================================
        // 3. INVENTORY, SPARE PARTS, MACHINES & ASSETS (LIVE SNAPSHOT)
        // =========================================================================
        $materials = Material::query()->where('is_active', true)->get(['id', 'code', 'name', 'uom', 'current_stock', 'reorder_level', 'standard_cost']);
        $materialsValuation = round((float) $materials->sum(fn ($m) => (float) $m->current_stock * (float) $m->standard_cost), 2);
        $lowMaterials = $materials->filter(fn ($m) => (float) $m->current_stock <= (float) $m->reorder_level)->sortBy('current_stock')->take(8)->values();

        $spareParts = SparePart::query()->where('is_active', true)->get(['id', 'code', 'name', 'section', 'uom', 'current_stock', 'reorder_level', 'unit_price']);
        $partsValuation = round((float) $spareParts->sum(fn ($p) => (float) $p->current_stock * (float) $p->unit_price), 2);
        $partsOutCount = $spareParts->filter(fn ($p) => (float) $p->current_stock <= 0)->count();
        $partsLowCount = $spareParts->filter(fn ($p) => (float) $p->current_stock > 0 && (float) $p->current_stock <= (float) $p->reorder_level)->count();

        $partsIssuedQuery = SparePartLedger::query()->where('transaction_type', 'issue');
        $applyDateFilter($partsIssuedQuery, 'created_at');
        $partsIssuedCost = round((float) $partsIssuedQuery->get()->sum(fn ($l) => (float) $l->quantity_out * (float) $l->unit_cost), 2);

        $machines = Machine::query()->where('is_active', true)->get(['id', 'status']);
        $maintCostQuery = MachineMaintenanceLog::query();
        $applyDateColFilter($maintCostQuery, 'started_at');
        $machineMaintCost = round((float) $maintCostQuery->sum('cost'), 2);

        $assets = ItAsset::query()->get(['id', 'status', 'purchase_cost']);

        $inventorySummary = [
            'materials_count' => $materials->count(),
            'materials_low' => $materials->filter(fn ($m) => (float) $m->current_stock > 0 && (float) $m->current_stock <= (float) $m->reorder_level)->count(),
            'materials_out' => $materials->filter(fn ($m) => (float) $m->current_stock <= 0)->count(),
            'materials_value_bdt' => $materialsValuation,
            'low_materials_list' => $lowMaterials->map(fn ($m) => [
                'code' => $m->code,
                'name' => $m->name,
                'uom' => $m->uom,
                'current_stock' => (float) $m->current_stock,
                'reorder_level' => (float) $m->reorder_level,
            ]),
            'parts_count' => $spareParts->count(),
            'parts_low' => $partsLowCount,
            'parts_out' => $partsOutCount,
            'parts_value_bdt' => $partsValuation,
            'parts_issued_cost_bdt' => $partsIssuedCost,
            'fg_total_produced' => $fgTotalProduced,
            'fg_order_allocated' => $fgOrderAllocated,
            'fg_extra_free_stock' => $fgExtraFreeStock,
            'machines_total' => $machines->count(),
            'machines_operational' => $machines->where('status', 'operational')->count(),
            'machines_attention' => $machines->whereIn('status', ['maintenance', 'breakdown'])->count(),
            'machines_idle' => $machines->where('status', 'idle')->count(),
            'machine_maint_cost_bdt' => $machineMaintCost,
            'assets_total' => $assets->count(),
            'assets_in_use' => $assets->where('status', 'in_use')->count(),
            'assets_in_store' => $assets->where('status', 'in_store')->count(),
            'assets_repair' => $assets->where('status', 'under_repair')->count(),
            'assets_value_bdt' => round((float) $assets->sum('purchase_cost'), 2),
        ];

        // =========================================================================
        // 4. FINANCIALS, RECEIVABLES, PAYABLES & FACTORY EXPENSES
        // =========================================================================
        $invoicesQuery = SalesInvoice::query()->where('status', '!=', 'cancelled');
        $applyDateColFilter($invoicesQuery, 'invoice_date');
        $periodInvoices = $invoicesQuery->get();

        $allOpenInvoices = SalesInvoice::query()
            ->whereNotIn('status', ['cancelled', 'paid'])
            ->where('outstanding_amount', '>', 0)
            ->get(['id', 'due_date', 'outstanding_amount']);

        $overdueInvoices = $allOpenInvoices->filter(fn ($inv) => $inv->due_date && Carbon::parse($inv->due_date)->lt(now()->startOfDay()));

        $paymentsQuery = CustomerPayment::query();
        $applyDateColFilter($paymentsQuery, 'payment_date');
        $periodPayments = $paymentsQuery->get();

        $paymentsByMethod = $periodPayments
            ->groupBy('method')
            ->map(fn ($rows, $method) => [
                'method' => ucwords(str_replace('_', ' ', (string) $method)),
                'count' => $rows->count(),
                'amount' => round((float) $rows->sum('amount'), 2),
            ])
            ->sortByDesc('amount')
            ->values();

        // Factory Operating Expenses (BDT)
        $expensesQuery = FactoryExpense::query()->where('status', '!=', 'cancelled');
        $applyDateColFilter($expensesQuery, 'expense_date');
        $periodExpenses = $expensesQuery->get();
        $totalExpensesBdt = round((float) $periodExpenses->sum('amount'), 2);

        $expensesByCategory = $periodExpenses
            ->groupBy('category')
            ->map(function ($rows, $cat) use ($totalExpensesBdt) {
                $amt = round((float) $rows->sum('amount'), 2);
                return [
                    'category' => ucwords(str_replace('_', ' ', (string) $cat)),
                    'count' => $rows->count(),
                    'amount' => $amt,
                    'share_pct' => $totalExpensesBdt > 0 ? round(($amt / $totalExpensesBdt) * 100, 1) : 0,
                ];
            })
            ->sortByDesc('amount')
            ->values();

        // Supplier Bills & Payables (BDT)
        $billsQuery = SupplierBill::query()->where('status', '!=', 'void');
        $applyDateColFilter($billsQuery, 'bill_date');
        $periodBills = $billsQuery->get();

        $openSupplierPayableBdt = round((float) SupplierBill::query()
            ->whereNotIn('status', ['void', 'paid'])
            ->sum('outstanding_amount'), 2);

        $supplierPaymentsQuery = SupplierPayment::query();
        $applyDateColFilter($supplierPaymentsQuery, 'payment_date');
        $periodSupplierPaidBdt = round((float) $supplierPaymentsQuery->sum('amount'), 2);

        $invoicedTotal = round((float) $periodInvoices->sum('total_amount'), 2);
        $collectedTotal = round((float) $periodPayments->sum('amount'), 2);

        $financialSummary = [
            'invoiced_total' => $invoicedTotal,
            'invoices_count' => $periodInvoices->count(),
            'collected_total' => $collectedTotal,
            'payments_count' => $periodPayments->count(),
            'collection_rate' => $invoicedTotal > 0 ? min(100, round(($collectedTotal / $invoicedTotal) * 100, 1)) : 0,
            'total_receivable' => round((float) $allOpenInvoices->sum('outstanding_amount'), 2),
            'overdue_count' => $overdueInvoices->count(),
            'overdue_amount' => round((float) $overdueInvoices->sum('outstanding_amount'), 2),
            'payments_by_method' => $paymentsByMethod,
            'expenses_total_bdt' => $totalExpensesBdt,
            'expenses_count' => $periodExpenses->count(),
            'expenses_by_category' => $expensesByCategory,
            'supplier_billed_bdt' => round((float) $periodBills->sum('total_amount'), 2),
            'supplier_paid_bdt' => $periodSupplierPaidBdt,
            'supplier_payable_open_bdt' => $openSupplierPayableBdt,
        ];

        // =========================================================================
        // 5. LAST 6 MONTHS TREND (SQLite + MySQL compatible in PHP)
        // =========================================================================
        $trendStart = now()->subMonths(5)->startOfMonth();
        $trendEnd = now()->endOfMonth();

        $trendOrders = SalesOrder::query()
            ->where('status', '!=', 'cancelled')
            ->whereBetween('order_date', [$trendStart->toDateString(), $trendEnd->toDateString()])
            ->get(['order_date', 'total_amount']);

        $trendInvoices = SalesInvoice::query()
            ->where('status', '!=', 'cancelled')
            ->whereBetween('invoice_date', [$trendStart->toDateString(), $trendEnd->toDateString()])
            ->get(['invoice_date', 'total_amount']);

        $trendPayments = CustomerPayment::query()
            ->whereBetween('payment_date', [$trendStart->toDateString(), $trendEnd->toDateString()])
            ->get(['payment_date', 'amount']);

        $trendExpenses = FactoryExpense::query()
            ->where('status', '!=', 'cancelled')
            ->whereBetween('expense_date', [$trendStart->toDateString(), $trendEnd->toDateString()])
            ->get(['expense_date', 'amount']);

        $trendLots = FinishedGoodLot::query()
            ->whereBetween('created_at', [$trendStart, $trendEnd])
            ->get(['created_at', 'total_pieces_produced']);

        $monthlyTrends = [];
        for ($i = 5; $i >= 0; $i--) {
            $monthCarbon = now()->subMonths($i);
            $ym = $monthCarbon->format('Y-m');

            $monthlyTrends[] = [
                'month_key' => $ym,
                'label' => $monthCarbon->format('M Y'),
                'orders_amount' => round((float) $trendOrders->filter(fn ($r) => substr((string) $r->order_date, 0, 7) === $ym)->sum('total_amount'), 2),
                'invoiced_amount' => round((float) $trendInvoices->filter(fn ($r) => substr((string) $r->invoice_date, 0, 7) === $ym)->sum('total_amount'), 2),
                'collected_amount' => round((float) $trendPayments->filter(fn ($r) => substr((string) $r->payment_date, 0, 7) === $ym)->sum('amount'), 2),
                'expenses_bdt' => round((float) $trendExpenses->filter(fn ($r) => substr((string) $r->expense_date, 0, 7) === $ym)->sum('amount'), 2),
                'produced_pieces' => (int) $trendLots->filter(fn ($r) => $r->created_at?->format('Y-m') === $ym)->sum('total_pieces_produced'),
            ];
        }

        // =========================================================================
        // 6. EXECUTIVE KPI HEADER SUMMARY
        // =========================================================================
        $kpis = [
            'active_customers' => Customer::query()->where('is_active', true)->count(),
            'orders_count' => $activeOrders->count(),
            'order_value' => $totalOrderValue,
            'ordered_gg' => $totalOrderedGg,
            'ordered_pieces' => $totalOrderedPieces,
            'dispatched_gg' => $dispatchedGg,
            'dispatched_pieces' => ButtonUnits::ggToPieces($dispatchedGg),
            'produced_pieces' => $producedPiecesPeriod,
            'qc_pass_rate' => $qcSummary['pass_rate'],
            'invoiced_total' => $invoicedTotal,
            'collected_total' => $collectedTotal,
            'total_receivable' => $financialSummary['total_receivable'],
            'expenses_total_bdt' => $totalExpensesBdt,
            'supplier_payable_open_bdt' => $openSupplierPayableBdt,
            'total_store_inventory_bdt' => round($materialsValuation + $partsValuation, 2),
            'extra_free_stock_pieces' => $fgExtraFreeStock,
        ];

        return Inertia::render('Admin/ReportsAnalytics/Index', [
            'filters' => [
                'preset' => $resolvedPreset,
                'from' => $fromDate?->toDateString() ?? '',
                'to' => $toDate?->toDateString() ?? '',
                'tab' => $activeTab,
                'range_label' => ($fromDate && $toDate)
                    ? $fromDate->format('d M Y') . ' — ' . $toDate->format('d M Y')
                    : 'All Time (Cumulative)',
            ],
            'kpis' => $kpis,
            'monthlyTrends' => $monthlyTrends,
            'commercial' => [
                'order_statuses' => $orderStatusBreakdown,
                'top_buyers' => $topBuyers,
                'button_types' => $buttonTypeBreakdown,
                'top_styles' => $topStyles,
                'samples' => $sampleSummary,
            ],
            'production' => [
                'order_statuses' => $productionStatusBreakdown,
                'floor_stages' => $floorStageSummary,
                'qc' => $qcSummary,
                'top_defects' => $topDefects,
                'scrap_by_type' => $scrapByType,
                'total_scrap_pieces' => (int) $scraps->sum('quantity_pieces'),
                'total_scrap_kg' => round((float) $scraps->sum('quantity_kg'), 2),
            ],
            'inventory' => $inventorySummary,
            'financial' => $financialSummary,
        ]);
    }

    /**
     * @return array{0: ?Carbon, 1: ?Carbon, 2: string}
     */
    private function resolveDateRange(string $preset, string $rawFrom, string $rawTo): array
    {
        if ($preset === 'all_time') {
            return [null, null, 'all_time'];
        }

        if ($rawFrom !== '' && $rawTo !== '' && ($preset === 'custom' || $preset === '')) {
            try {
                $from = Carbon::parse($rawFrom)->startOfDay();
                $to = Carbon::parse($rawTo)->endOfDay();
                if ($to->lt($from)) {
                    [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
                }
                return [$from, $to, 'custom'];
            } catch (\Throwable) {
                // fallback to this_month
            }
        }

        return match ($preset) {
            'last_month' => [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth(), 'last_month'],
            'last_90' => [now()->subDays(89)->startOfDay(), now()->endOfDay(), 'last_90'],
            'this_year' => [now()->startOfYear(), now()->endOfYear(), 'this_year'],
            default => [now()->startOfMonth(), now()->endOfMonth(), 'this_month'],
        };
    }
}
