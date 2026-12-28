<?php

namespace App\Http\Controllers;

use App\Actions\Commercial\CreateSalesOrderAction;
use App\Actions\Production\CreateProductionOrderAction;
use App\Models\Customer;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\SampleRequest;
use App\Services\ButtonUnits;
use App\Services\ProductionWorkflowService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class SalesOrderController extends Controller
{
    public const PAYMENT_TERMS = ['Advance', 'Cash On Delivery', 'Net 15 Days', 'Net 30 Days', 'Net 45 Days', 'Net 60 Days', 'LC At Sight'];

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');

        $orders = SalesOrder::query()
            ->with('customer:id,company_name,buyer_code')
            ->withCount(['items', 'productionOrders', 'challans', 'invoices'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('order_number', 'like', "%{$search}%")
                        ->orWhere('customer_po_number', 'like', "%{$search}%")
                        ->orWhereHas('customer', fn ($c) => $c->where('company_name', 'like', "%{$search}%"));
                });
            })
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Commercial/SalesOrders/Index', [
            'orders' => $orders,
            'filters' => ['search' => $search, 'status' => $status],
            'statuses' => ['draft', 'confirmed', 'in_production', 'partially_delivered', 'completed', 'cancelled'],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Commercial/SalesOrders/Form', [
            'customers' => Customer::query()->where('is_active', true)->orderBy('company_name')->get(['id', 'company_name', 'buyer_code', 'currency', 'credit_limit']),
            'products' => Product::query()->where('is_active', true)->with('color:id,code,name')->orderBy('style_code')->get(),
            'samples' => SampleRequest::query()
                ->with('customer:id,company_name')
                ->latest()
                ->get(['id', 'customer_id', 'sample_number', 'style_code', 'button_type', 'ligne', 'holes', 'color_name', 'finish', 'image_path', 'status']),
            'paymentTerms' => self::PAYMENT_TERMS,
        ]);
    }

    public function store(Request $request, CreateSalesOrderAction $action)
    {
        $data = $this->validateOrderRequest($request);

        $order = $action->execute($data, $data['items'], $request->user());

        return redirect()->route('sales-orders.show', $order)
            ->with('success', 'Sales order '.$order->order_number.' created.');
    }

    public function edit(SalesOrder $salesOrder)
    {
        if (! $this->canModifyOrder($salesOrder)) {
            return redirect()->route('sales-orders.show', $salesOrder)
                ->with('error', 'Cannot edit an order that already has production orders, challans, or invoices.');
        }

        $salesOrder->load(['items.sampleRequest:id,sample_number,image_path']);

        return Inertia::render('Commercial/SalesOrders/Form', [
            'order' => $salesOrder,
            'customers' => Customer::query()->where('is_active', true)->orderBy('company_name')->get(['id', 'company_name', 'buyer_code', 'currency', 'credit_limit']),
            'products' => Product::query()->where('is_active', true)->with('color:id,code,name')->orderBy('style_code')->get(),
            'samples' => SampleRequest::query()
                ->with('customer:id,company_name')
                ->latest()
                ->get(['id', 'customer_id', 'sample_number', 'style_code', 'button_type', 'ligne', 'holes', 'color_name', 'finish', 'image_path', 'status']),
            'paymentTerms' => self::PAYMENT_TERMS,
        ]);
    }

    public function update(Request $request, SalesOrder $salesOrder)
    {
        if (! $this->canModifyOrder($salesOrder)) {
            return redirect()->route('sales-orders.show', $salesOrder)
                ->with('error', 'Cannot update an order that already has production orders, challans, or invoices.');
        }

        $data = $this->validateOrderRequest($request);

        DB::transaction(function () use ($salesOrder, $data) {
            $salesOrder->update([
                'customer_id' => $data['customer_id'],
                'customer_po_number' => $data['customer_po_number'] ?? null,
                'order_date' => $data['order_date'],
                'delivery_due_date' => $data['delivery_due_date'],
                'payment_terms' => $data['payment_terms'],
                'currency' => $data['currency'],
                'discount_amount' => $data['discount_amount'] ?? 0,
                'tax_amount' => $data['tax_amount'] ?? 0,
                'remarks' => $data['remarks'] ?? null,
            ]);

            $salesOrder->items()->delete();

            foreach ($data['items'] as $item) {
                $gg = (float) $item['quantity_gg'];
                $price = (float) $item['unit_price_per_gg'];

                $imagePath = $item['existing_image_path'] ?? null;
                if (($item['image'] ?? null) instanceof UploadedFile) {
                    $imagePath = $item['image']->store('sales-order-items', 'public');
                } elseif (! $imagePath && ! empty($item['sample_request_id'])) {
                    $imagePath = SampleRequest::query()->whereKey($item['sample_request_id'])->value('image_path');
                }

                SalesOrderItem::create([
                    'sales_order_id' => $salesOrder->id,
                    'product_id' => $item['product_id'] ?? null,
                    'sample_request_id' => $item['sample_request_id'] ?? null,
                    'image_path' => $imagePath,
                    'button_style_code' => $item['button_style_code'],
                    'button_type' => $item['button_type'],
                    'ligne' => $item['ligne'],
                    'holes' => $item['holes'],
                    'color_code' => $item['color_code'],
                    'color_name' => $item['color_name'] ?? null,
                    'finish' => $item['finish'] ?? 'glossy',
                    'quantity_gg' => $gg,
                    'unit_price_per_gg' => $price,
                    'line_total' => round($gg * $price, 2),
                    'remarks' => $item['remarks'] ?? null,
                ]);
            }

            $salesOrder->recalculateTotals();
        });

        return redirect()->route('sales-orders.show', $salesOrder)
            ->with('success', 'Sales order '.$salesOrder->order_number.' updated.');
    }

    public function destroy(SalesOrder $salesOrder)
    {
        if (! $this->canModifyOrder($salesOrder)) {
            return back()->with('error', 'Cannot delete an order that already has production orders, challans, or invoices. Cancel it instead.');
        }

        $orderNumber = $salesOrder->order_number;

        DB::transaction(function () use ($salesOrder) {
            $salesOrder->clearances()->delete();
            $salesOrder->items()->delete();
            $salesOrder->delete();
        });

        return redirect()->route('sales-orders.index')
            ->with('success', "Sales order {$orderNumber} deleted.");
    }

    private function canModifyOrder(SalesOrder $salesOrder): bool
    {
        return $salesOrder->status !== 'completed'
            && $salesOrder->productionOrders()->doesntExist()
            && $salesOrder->challans()->doesntExist()
            && $salesOrder->invoices()->doesntExist();
    }

    /**
     * @return array<string, mixed>
     */
    private function validateOrderRequest(Request $request): array
    {
        return $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'customer_po_number' => ['nullable', 'string', 'max:100'],
            'order_date' => ['required', 'date'],
            'delivery_due_date' => ['required', 'date', 'after_or_equal:order_date'],
            'payment_terms' => ['required', 'string', 'max:50'],
            'currency' => ['required', 'string', 'max:10'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'tax_amount' => ['nullable', 'numeric', 'min:0'],
            'remarks' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['nullable', 'exists:products,id'],
            'items.*.sample_request_id' => ['nullable', 'exists:sample_requests,id'],
            'items.*.existing_image_path' => ['nullable', 'string', 'max:255'],
            'items.*.image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'items.*.button_style_code' => ['required', 'string', 'max:100'],
            'items.*.button_type' => ['required', 'string'],
            'items.*.ligne' => ['required', 'numeric', 'min:1'],
            'items.*.holes' => ['required', 'string'],
            'items.*.color_code' => ['required', 'string', 'max:100'],
            'items.*.color_name' => ['nullable', 'string', 'max:100'],
            'items.*.finish' => ['required', 'string'],
            'items.*.quantity_gg' => ['required', 'numeric', 'min:0.0001'],
            'items.*.unit_price_per_gg' => ['required', 'numeric', 'min:0'],
            'items.*.remarks' => ['nullable', 'string'],
        ]);
    }

    public function show(SalesOrder $salesOrder, ProductionWorkflowService $workflowService): Response
    {
        $salesOrder->load([
            'customer',
            'items.product:id,style_code,name',
            'items.sampleRequest:id,sample_number,image_path',
            'items.productionOrders.jobs.machine:id,name',
            'items.productionOrders.jobs.operator:id,name',
            'items.productionOrders.lots',
            'productionOrders.jobs',
            'productionOrders.lots',
            'clearances.evaluatedBy:id,name',
            'clearances.overriddenBy:id,name',
            'challans.items',
            'invoices',
        ]);

        $pipelines = $salesOrder->items->map(function ($item) use ($workflowService) {
            $orderedPieces = (int) round((float) $item->quantity_gg * 1728);
            $po = $item->productionOrders->first();
            $flow = $workflowService->flowFor($item->button_type);

            $producedPieces = 0;
            if ($po) {
                $producedPieces = (int) $po->lots->sum('total_pieces_produced');
            }
            $remainingPieces = max(0, $orderedPieces - $producedPieces);

            $stages = [];
            $completedCount = 0;
            $currentStepName = null;

            foreach ($flow as $index => $operation) {
                $job = $po ? $po->jobs->firstWhere('operation_code', $operation['code']) : null;
                $status = 'pending';
                $goodPieces = 0;
                $defectPieces = 0;
                $machineName = null;
                $operatorName = null;
                $completedAt = null;

                if ($job) {
                    $status = $job->status; // completed, in_progress, pending
                    $goodPieces = (int) $job->good_output_pieces;
                    $defectPieces = (int) $job->defect_pieces;
                    $machineName = $job->machine?->name;
                    $operatorName = $job->operator?->name;
                    $completedAt = $job->completed_at ? $job->completed_at->format('d M, h:i A') : null;
                } else {
                    $status = 'pending';
                }

                if ($status === 'completed') {
                    $completedCount++;
                } elseif ($status === 'in_progress' && ! $currentStepName) {
                    $currentStepName = $operation['name'];
                }

                $stages[] = [
                    'step' => $index + 1,
                    'code' => $operation['code'],
                    'name' => $operation['name'],
                    'stage_group' => $operation['stage'],
                    'status' => $status, // completed | in_progress | pending
                    'good_output_pieces' => $goodPieces,
                    'defect_pieces' => $defectPieces,
                    'machine' => $machineName,
                    'operator' => $operatorName,
                    'completed_at' => $completedAt,
                ];
            }

            if (! $currentStepName) {
                if ($completedCount === count($flow) && $completedCount > 0) {
                    $currentStepName = 'All Floor Stages Completed';
                } elseif ($po) {
                    $firstPending = collect($stages)->firstWhere('status', 'pending');
                    $currentStepName = $firstPending ? $firstPending['name'].' (Queued)' : 'In Production';
                } else {
                    $currentStepName = 'Awaiting Production Confirmation';
                }
            }

            $progressPct = count($flow) > 0 ? (int) round(($completedCount / count($flow)) * 100) : 0;

            $deliveredPieces = (int) round((float) $item->delivered_gg * 1728);
            $extraStockPieces = max(0, $producedPieces - $deliveredPieces);
            $itemDefectPieces = $po ? (int) $po->jobs->sum('defect_pieces') : 0;

            return [
                'item_id' => $item->id,
                'style_code' => $item->button_style_code,
                'button_type' => ucwords(str_replace('_', ' ', $item->button_type)),
                'spec' => "{$item->ligne}L · {$item->holes} · {$item->color_code}",
                'image_url' => $item->image_url,
                'production_order_number' => $po?->production_order_number,
                'production_status' => $po?->status ?? 'unplanned',
                'ordered_pieces' => $orderedPieces,
                'produced_pieces' => $producedPieces,
                'delivered_pieces' => $deliveredPieces,
                'extra_stock_pieces' => $extraStockPieces,
                'defect_pieces' => $itemDefectPieces,
                'remaining_pieces' => $remainingPieces,
                'stages' => $stages,
                'completed_stages_count' => $completedCount,
                'total_stages_count' => count($flow),
                'current_step_name' => $currentStepName,
                'progress_percent' => $progressPct,
            ];
        });

        $totalOrderedPieces = (int) $salesOrder->items->sum(fn ($i) => ButtonUnits::ggToPieces((float) $i->quantity_gg));
        $totalDeliveredPieces = (int) $salesOrder->items->sum(fn ($i) => ButtonUnits::ggToPieces((float) $i->delivered_gg));

        $totalProducedPieces = 0;
        $totalDefectPieces = 0;
        foreach ($salesOrder->items as $item) {
            foreach ($item->productionOrders as $po) {
                $totalProducedPieces += (int) $po->lots->sum('total_pieces_produced');
                $totalDefectPieces += (int) $po->jobs->sum('defect_pieces');
            }
        }
        $totalExtraStockPieces = max(0, $totalProducedPieces - $totalDeliveredPieces);
        $defectRate = ($totalProducedPieces + $totalDefectPieces) > 0
            ? round(($totalDefectPieces / ($totalProducedPieces + $totalDefectPieces)) * 100, 1)
            : 0;

        return Inertia::render('Commercial/SalesOrders/Show', [
            'order' => $salesOrder,
            'summary' => [
                'ordered_gg' => (float) $salesOrder->items->sum('quantity_gg'),
                'delivered_gg' => (float) $salesOrder->items->sum('delivered_gg'),
                'ordered_pieces' => $totalOrderedPieces,
                'produced_pieces' => $totalProducedPieces,
                'delivered_pieces' => $totalDeliveredPieces,
                'extra_stock_pieces' => $totalExtraStockPieces,
                'total_defect_pieces' => $totalDefectPieces,
                'defect_rate_percent' => $defectRate,
                'invoiced' => (float) $salesOrder->invoices->where('status', '!=', 'cancelled')->sum('total_amount'),
            ],
            'pipelines' => $pipelines,
            'challans' => $salesOrder->challans->map(fn ($c) => [
                'id' => $c->id,
                'challan_number' => $c->challan_number,
                'challan_date' => $c->challan_date,
                'status' => $c->status,
                'driver_name' => $c->driver_name,
                'driver_phone' => $c->driver_phone,
                'vehicle_number' => $c->vehicle_number,
                'total_cartons' => $c->total_cartons,
                'total_quantity_gg' => $c->total_quantity_gg,
                'total_pieces' => ButtonUnits::ggToPieces((float) $c->total_quantity_gg),
            ]),
            'latestClearance' => $salesOrder->clearances->sortByDesc('id')->first(),
            'canModify' => $this->canModifyOrder($salesOrder),
        ]);
    }

    public function confirm(SalesOrder $salesOrder)
    {
        if ($salesOrder->status !== 'draft') {
            return back()->with('error', 'Only draft orders can be confirmed.');
        }

        $salesOrder->update(['status' => 'confirmed']);

        return back()->with('success', 'Sales order confirmed.');
    }

    public function startProduction(SalesOrder $salesOrder, CreateProductionOrderAction $action)
    {
        if (! in_array($salesOrder->status, ['confirmed', 'in_production'], true)) {
            return back()->with('error', 'Confirm the sales order before starting production.');
        }

        $created = DB::transaction(function () use ($salesOrder, $action) {
            $count = 0;
            foreach ($salesOrder->items()->get() as $item) {
                $exists = $salesOrder->productionOrders()->where('sales_order_item_id', $item->id)->exists();
                if ($exists) {
                    continue;
                }
                $action->execute($item, 8.0);
                $count++;
            }

            if ($count > 0) {
                $salesOrder->update(['status' => 'in_production']);
            }

            return $count;
        });

        return back()->with('success', $created > 0
            ? $created.' production order(s) created.'
            : 'Production orders already exist for all items.');
    }

    public function cancel(SalesOrder $salesOrder)
    {
        if ($salesOrder->challans()->exists()) {
            return back()->with('error', 'Cannot cancel an order with dispatched challans.');
        }

        $salesOrder->update(['status' => 'cancelled']);

        return back()->with('success', 'Sales order cancelled.');
    }
}
