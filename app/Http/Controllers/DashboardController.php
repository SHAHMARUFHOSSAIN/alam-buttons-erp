<?php

namespace App\Http\Controllers;

use App\Models\AccountsClearance;
use App\Models\Customer;
use App\Models\DeliveryChallan;
use App\Models\FinishedGoodLot;
use App\Models\ItAsset;
use App\Models\ItAssetLog;
use App\Models\Machine;
use App\Models\MachineMaintenanceLog;
use App\Models\Material;
use App\Models\ProductionJob;
use App\Models\ProductionOrder;
use App\Models\SalesInvoice;
use App\Models\SalesOrder;
use App\Models\SampleRequest;
use App\Models\SparePart;
use App\Models\SparePartLedger;
use App\Models\StockLedger;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $user->loadMissing('roles');

        $isAdmin = $user->hasAnyRole(['Admin', 'Managing Director']);
        $isMarketing = $isAdmin || $user->hasAnyRole(['Marketing', 'Merchandiser']);
        $isProduction = $isAdmin || $user->hasAnyRole(['Production', 'Production Manager']);

        $roleType = 'admin';
        if (! $isAdmin) {
            if ($user->hasAnyRole(['Marketing', 'Merchandiser'])) {
                $roleType = 'marketing';
            } elseif ($user->hasAnyRole(['Production', 'Production Manager'])) {
                $roleType = 'production';
            } elseif ($user->hasRole('Designer')) {
                $roleType = 'designer';
            } elseif ($user->hasAnyRole(['QC Inspector', 'QC'])) {
                $roleType = 'qc';
            } elseif ($user->hasAnyRole(['Store Keeper', 'Warehouse Manager'])) {
                $roleType = 'store';
            }
        }

        // Live Order Process Tracking (Marketing & Admin)
        $orderTracking = SalesOrder::query()
            ->with([
                'customer:id,company_name,buyer_code',
                'items.productionOrders.jobs' => fn ($q) => $q->orderBy('sequence'),
                'items.productionOrders.lots',
            ])
            ->latest()
            ->limit(10)
            ->get()
            ->map(function (SalesOrder $order) {
                $orderedPieces = 0;
                $completedPieces = 0;
                $activeStages = [];

                foreach ($order->items as $item) {
                    $ordered = (int) round((float) $item->quantity_gg * 1728);
                    $orderedPieces += $ordered;

                    $produced = 0;
                    foreach ($item->productionOrders as $po) {
                        $produced += (int) $po->lots->sum('total_pieces_produced');
                        $activeJob = $po->jobs->firstWhere('status', 'in_progress')
                            ?? $po->jobs->firstWhere('status', 'pending');
                        if ($activeJob) {
                            $activeStages[] = ucwords(str_replace('_', ' ', strtolower($activeJob->operation_code)));
                        }
                    }
                    $completedPieces += $produced;
                }

                $remainingPieces = max(0, $orderedPieces - $completedPieces);
                $progressPct = $orderedPieces > 0 ? min(100, (int) round(($completedPieces / $orderedPieces) * 100)) : 0;

                $currentProcess = match ($order->status) {
                    'draft' => 'Draft · Awaiting Production Confirmation',
                    'confirmed' => 'Confirmed · Ready for Floor Scheduling',
                    'in_production' => (! empty($activeStages) ? implode(', ', array_unique($activeStages)) : 'In Production'),
                    'partially_delivered' => 'Partially Delivered',
                    'completed' => 'Completed / Delivered',
                    'cancelled' => 'Cancelled',
                    default => ucfirst($order->status),
                };

                return [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'customer' => $order->customer?->company_name,
                    'status' => $order->status,
                    'current_process' => $currentProcess,
                    'ordered_pieces' => $orderedPieces,
                    'completed_pieces' => $completedPieces,
                    'remaining_pieces' => $remainingPieces,
                    'progress_percent' => $progressPct,
                    'delivery_due_date' => $order->delivery_due_date,
                ];
            });

        // Common & Role-specific stats
        $stats = [
            // Marketing stats
            'customers' => Customer::query()->where('is_active', true)->count(),
            'open_orders' => SalesOrder::query()->whereIn('status', ['confirmed', 'in_production', 'partially_delivered'])->count(),
            'draft_orders_pending' => SalesOrder::query()->where('status', 'draft')->count(),
            'samples_in_progress' => SampleRequest::query()->whereIn('status', ['pending', 'lab_in_progress'])->count(),
            'samples_approved' => SampleRequest::query()->where('status', 'approved')->count(),
            'completed_orders' => SalesOrder::query()->where('status', 'completed')->count(),

            // Production stats
            'production_orders' => ProductionOrder::query()->whereNotIn('status', ['completed', 'cancelled'])->count(),
            'jobs_in_progress' => ProductionJob::query()->where('status', 'in_progress')->count(),
            'finished_goods_pieces' => (int) FinishedGoodLot::query()->sum('total_pieces_produced'),
            'low_stock_materials' => Material::query()->whereColumn('current_stock', '<', 'reorder_level')->count(),
            'pending_sample_trials' => SampleRequest::query()->whereIn('status', ['pending', 'lab_in_progress'])->count(),

            // Designer stats
            'design_jobs_pending' => ProductionJob::query()->where('stage', 'STAGE_DESIGN')->whereIn('status', ['pending', 'in_progress'])->count(),
            'design_jobs_completed' => ProductionJob::query()->where('stage', 'STAGE_DESIGN')->where('status', 'completed')->count(),

            // QC stats
            'qc_jobs_pending' => ProductionJob::query()->where('stage', 'STAGE_QC_PACKING')->whereIn('status', ['pending', 'in_progress'])->count(),
            'qc_inspections_total' => \App\Models\QcInspection::query()->count(),
            'packing_completed_orders' => \App\Models\PackingOrder::query()->count(),

            // Store & Warehouse stats (Raw Materials)
            'store_total_materials' => Material::query()->where('is_active', true)->count(),
            'store_low_stock_count' => Material::query()->whereColumn('current_stock', '<=', 'reorder_level')->count(),
            'store_stock_value' => round((float) Material::query()->selectRaw('SUM(current_stock * standard_cost) as val')->value('val') ?? 0, 2),
            'store_recent_receipts_count' => StockLedger::query()->where('transaction_type', 'receipt')->whereDate('created_at', '>=', now()->subDays(7))->count(),

            // Store Spare Parts stats
            'store_total_spare_parts' => SparePart::query()->where('is_active', true)->count(),
            'store_low_stock_parts_count' => SparePart::query()->where('is_active', true)->whereColumn('current_stock', '<=', 'reorder_level')->count(),
            'store_parts_stock_value' => round((float) SparePart::query()->where('is_active', true)->selectRaw('SUM(current_stock * unit_price) as val')->value('val') ?? 0, 2),
            'store_recent_parts_issues' => SparePartLedger::query()->where('transaction_type', 'issue')->whereDate('created_at', '>=', now()->subDays(7))->count(),

            // Factory Machines stats
            'machines_total' => Machine::query()->where('is_active', true)->count(),
            'machines_operational' => Machine::query()->where('is_active', true)->where('status', 'operational')->count(),
            'machines_idle' => Machine::query()->where('is_active', true)->where('status', 'idle')->count(),
            'machines_maintenance' => Machine::query()->where('is_active', true)->where('status', 'maintenance')->count(),
            'machines_breakdown' => Machine::query()->where('is_active', true)->where('status', 'breakdown')->count(),

            // IT & Office Devices stats
            'assets_total' => ItAsset::query()->count(),
            'assets_in_store' => ItAsset::query()->where('status', 'in_store')->count(),
            'assets_in_use' => ItAsset::query()->where('status', 'in_use')->count(),
            'assets_under_repair' => ItAsset::query()->where('status', 'under_repair')->count(),
            'assets_valuation' => round((float) ItAsset::query()->where('status', '!=', 'scrapped')->sum('purchase_cost') ?? 0, 2),

            // Financial & Admin stats
            'receivable' => round((float) SalesInvoice::query()->whereNotIn('status', ['paid', 'cancelled', 'draft'])->sum('outstanding_amount'), 2),
            'overdue_invoices' => SalesInvoice::query()->whereNotIn('status', ['paid', 'cancelled', 'draft'])->where('due_date', '<', now()->toDateString())->count(),
            'blocked_clearances' => AccountsClearance::query()->where('status', 'blocked')->count(),
            'challans_today' => DeliveryChallan::query()->whereDate('challan_date', now()->toDateString())->count(),
            'total_users' => User::query()->where('is_active', true)->count(),
        ];

        // Production Floor Work Queue tailored to the user's role
        $queueQuery = ProductionJob::query()
            ->with(['productionOrder.salesOrder.customer', 'productionOrder.salesOrderItem', 'machine'])
            ->whereIn('status', ['pending', 'in_progress'])
            ->orderBy('sequence');

        if ($roleType === 'production') {
            $queueQuery->where('stage', 'STAGE_PM');
        } elseif ($roleType === 'designer') {
            $queueQuery->where('stage', 'STAGE_DESIGN');
        } elseif ($roleType === 'qc') {
            $queueQuery->where('stage', 'STAGE_QC_PACKING');
        }

        $productionQueue = $queueQuery->limit(8)->get();

        // Recent Samples
        $recentSamples = SampleRequest::query()
            ->with(['customer:id,company_name,buyer_code', 'stageUpdatedBy:id,name'])
            ->latest()
            ->limit(10)
            ->get();

        $storeLowStockList = Material::query()
            ->with('category:id,name')
            ->whereColumn('current_stock', '<=', 'reorder_level')
            ->orderBy('current_stock')
            ->limit(6)
            ->get(['id', 'code', 'name', 'current_stock', 'reorder_level', 'uom', 'material_category_id']);

        $storeLowStockPartsList = SparePart::query()
            ->where('is_active', true)
            ->whereColumn('current_stock', '<=', 'reorder_level')
            ->orderBy('current_stock')
            ->limit(6)
            ->get(['id', 'code', 'name', 'section', 'uom', 'current_stock', 'reorder_level', 'unit_price']);

        $machinesUnderAttention = Machine::query()
            ->where('is_active', true)
            ->whereIn('status', ['maintenance', 'breakdown', 'idle'])
            ->with(['maintenanceLogs' => fn ($q) => $q->where('status', 'in_progress')->latest('started_at')])
            ->latest('updated_at')
            ->limit(6)
            ->get(['id', 'code', 'name', 'brand', 'model_number', 'stage', 'status', 'line_location', 'image_path', 'last_serviced_at']);

        $assetsUnderRepairList = ItAsset::query()
            ->where('status', 'under_repair')
            ->latest('updated_at')
            ->limit(5)
            ->get(['id', 'asset_tag', 'name', 'category', 'brand', 'model', 'current_user_name', 'current_department', 'condition', 'image_path']);

        $assetsReadyInStoreList = ItAsset::query()
            ->where('status', 'in_store')
            ->latest('id')
            ->limit(5)
            ->get(['id', 'asset_tag', 'name', 'category', 'brand', 'model', 'condition', 'image_path']);

        $recentStockLedgers = StockLedger::query()
            ->with(['material:id,code,name,uom', 'createdBy:id,name'])
            ->whereNotNull('material_id')
            ->latest('id')
            ->limit(8)
            ->get();

        $recentPartsLedgers = SparePartLedger::query()
            ->with(['sparePart:id,code,name,uom', 'machine:id,code,name', 'createdBy:id,name'])
            ->latest('id')
            ->limit(6)
            ->get();

        $recentAssetLogs = ItAssetLog::query()
            ->with(['itAsset:id,asset_tag,name,category,image_path', 'performedBy:id,name'])
            ->latest('id')
            ->limit(6)
            ->get();

        return Inertia::render('Dashboard', [
            'roleType' => $roleType,
            'stats' => $stats,
            'orderTracking' => $orderTracking,
            'productionQueue' => $productionQueue,
            'recentSamples' => $recentSamples,
            'storeLowStockList' => $storeLowStockList,
            'storeLowStockPartsList' => $storeLowStockPartsList,
            'machinesUnderAttention' => $machinesUnderAttention,
            'assetsUnderRepairList' => $assetsUnderRepairList,
            'assetsReadyInStoreList' => $assetsReadyInStoreList,
            'recentStockLedgers' => $recentStockLedgers,
            'recentPartsLedgers' => $recentPartsLedgers,
            'recentAssetLogs' => $recentAssetLogs,
            'recentOrders' => SalesOrder::query()->with('customer:id,company_name,buyer_code')->latest()->limit(6)->get(),
            'recentProduction' => ProductionOrder::query()->with('salesOrderItem:id,button_style_code,color_code,quantity_gg', 'salesOrder:id,order_number')->latest()->limit(6)->get(),
        ]);
    }
}
