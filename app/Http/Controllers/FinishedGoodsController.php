<?php

namespace App\Http\Controllers;

use App\Actions\Logistics\PostInvoiceAction;
use App\Models\AccountsClearance;
use App\Models\Customer;
use App\Models\DeliveryChallan;
use App\Models\DeliveryChallanItem;
use App\Models\FinishedGoodLot;
use App\Models\FinishedGoodsLedger;
use App\Models\ProductionJob;
use App\Models\SalesInvoice;
use App\Models\SalesOrder;
use App\Models\ScrapRecord;
use App\Services\ButtonUnits;
use App\Services\DocumentNumberService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class FinishedGoodsController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $onlyExcess = $request->boolean('excess');

        $lots = FinishedGoodLot::query()
            ->with([
                'productionOrder:id,production_order_number',
                'salesOrderItem:id,button_style_code,color_code,ligne',
                'warehouse:id,name,code',
            ])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('lot_number', 'like', "%{$search}%")
                        ->orWhereHas('salesOrderItem', fn ($i) => $i->where('button_style_code', 'like', "%{$search}%"));
                });
            })
            ->when($onlyExcess, fn ($q) => $q->where('excess_free_stock_pieces', '>', 0))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $orders = SalesOrder::query()
            ->with([
                'customer:id,company_name,buyer_code',
                'items.product:id,style_code,name',
                'items.productionOrders.lots',
                'items.productionOrders.jobs',
            ])
            ->whereHas('items.productionOrders')
            ->latest()
            ->get();

        $orderStockSummary = $orders->flatMap(function (SalesOrder $order) {
            return $order->items->map(function ($item) use ($order) {
                $ordered = (int) round((float) $item->quantity_gg * 1728);
                $delivered = (int) round((float) $item->delivered_gg * 1728);

                $produced = 0;
                $defects = 0;
                foreach ($item->productionOrders as $po) {
                    $produced += (int) $po->lots->sum('total_pieces_produced');
                    $defects += (int) $po->jobs->sum('defect_pieces');
                }

                $extraStock = max(0, $produced - $delivered);
                $defectRate = ($produced + $defects) > 0
                    ? round(($defects / ($produced + $defects)) * 100, 1)
                    : 0;

                $firstLot = $item->productionOrders->flatMap->lots->first();

                return [
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'customer' => $order->customer?->company_name,
                    'item_id' => $item->id,
                    'lot_id' => $firstLot?->id,
                    'lot_number' => $firstLot?->lot_number,
                    'style_code' => $item->button_style_code,
                    'color_code' => $item->color_code,
                    'ligne' => $item->ligne,
                    'ordered_pieces' => $ordered,
                    'ordered_gg' => ButtonUnits::piecesToGg($ordered),
                    'produced_pieces' => $produced,
                    'produced_gg' => ButtonUnits::piecesToGg($produced),
                    'delivered_pieces' => $delivered,
                    'delivered_gg' => ButtonUnits::piecesToGg($delivered),
                    'extra_stock_pieces' => $extraStock,
                    'extra_stock_gg' => ButtonUnits::piecesToGg($extraStock),
                    'defect_pieces' => $defects,
                    'defect_gg' => ButtonUnits::piecesToGg($defects),
                    'defect_rate_percent' => $defectRate,
                    'status' => $order->status,
                ];
            });
        })->values();

        $scrapRecords = ScrapRecord::query()
            ->with([
                'productionJob:id,job_card_number,operation_code',
                'productionOrder:id,production_order_number',
                'recordedBy:id,name',
            ])
            ->latest()
            ->limit(15)
            ->get();

        $totalProduced = (int) FinishedGoodLot::query()->sum('total_pieces_produced');
        $totalAllocated = (int) FinishedGoodLot::query()->sum('order_allocated_pieces');
        $totalExcess = (int) FinishedGoodLot::query()->sum('excess_free_stock_pieces');
        $totalDelivered = (int) DeliveryChallanItem::query()->sum('quantity_pieces');
        $totalDefects = (int) ProductionJob::query()->sum('defect_pieces');

        return Inertia::render('Warehouse/FinishedGoods/Index', [
            'lots' => $lots,
            'filters' => ['search' => $search, 'excess' => $onlyExcess],
            'totals' => [
                'produced' => $totalProduced,
                'produced_gg' => ButtonUnits::piecesToGg($totalProduced),
                'allocated' => $totalAllocated,
                'allocated_gg' => ButtonUnits::piecesToGg($totalAllocated),
                'delivered' => $totalDelivered,
                'delivered_gg' => ButtonUnits::piecesToGg($totalDelivered),
                'free_excess' => $totalExcess,
                'free_excess_gg' => ButtonUnits::piecesToGg($totalExcess),
                'total_defects' => $totalDefects,
                'total_defects_gg' => ButtonUnits::piecesToGg($totalDefects),
            ],
            'orderStockSummary' => $orderStockSummary,
            'scrapRecords' => $scrapRecords,
            'customers' => Customer::query()
                ->where('is_active', true)
                ->select('id', 'company_name', 'buyer_code')
                ->orderBy('company_name')
                ->get(),
            'recentDocs' => [
                'challan_id' => session('last_created_challan_id'),
                'challan_number' => session('last_created_challan_number'),
                'invoice_id' => session('last_created_invoice_id'),
                'invoice_number' => session('last_created_invoice_number'),
            ],
        ]);
    }

    public function issueExtraStock(Request $request, DocumentNumberService $numbers, PostInvoiceAction $postInvoiceAction)
    {
        $data = $request->validate([
            'finished_good_lot_id' => ['required', 'exists:finished_good_lots,id'],
            'quantity_pieces' => ['required', 'integer', 'min:1'],
            'issue_type' => ['required', 'in:outside_sale,buyer_reorder,sample_issue,adjustment'],
            'customer_id' => ['nullable', 'exists:customers,id'],
            'party_name' => ['nullable', 'string', 'max:150'],
            'unit_price_per_gg' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'in:BDT,USD,EUR'],
            'generate_documents' => ['nullable', 'boolean'],
            'vehicle_number' => ['nullable', 'string', 'max:50'],
            'driver_name' => ['nullable', 'string', 'max:100'],
            'driver_phone' => ['nullable', 'string', 'max:50'],
            'total_cartons' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        return DB::transaction(function () use ($data, $request, $numbers, $postInvoiceAction) {
            $lot = FinishedGoodLot::query()
                ->with(['salesOrderItem.salesOrder.customer', 'productionOrder'])
                ->lockForUpdate()
                ->findOrFail($data['finished_good_lot_id']);

            $alreadyDispatched = (int) FinishedGoodsLedger::query()
                ->where('finished_good_lot_id', $lot->id)
                ->where('transaction_type', 'dispatch')
                ->sum('quantity_pieces');

            $currentAvailable = max(0, (int) $lot->total_pieces_produced - $alreadyDispatched);
            $piecesToIssue = (int) $data['quantity_pieces'];

            if ($piecesToIssue > $currentAvailable) {
                return back()->with('error', "Cannot issue {$piecesToIssue} pcs. Only {$currentAvailable} pcs available in Lot {$lot->lot_number}.");
            }

            $newBalance = $currentAvailable - $piecesToIssue;

            // Deduct from excess_free_stock_pieces
            $lot->excess_free_stock_pieces = max(0, (int) $lot->excess_free_stock_pieces - $piecesToIssue);

            if ($newBalance <= 0) {
                $lot->status = 'exhausted';
            } elseif ($lot->status === 'available' && $alreadyDispatched > 0) {
                $lot->status = 'partially_allocated';
            }
            $lot->save();

            $ggIssued = ButtonUnits::piecesToGg($piecesToIssue);
            $pricePerGg = !empty($data['unit_price_per_gg']) ? (float) $data['unit_price_per_gg'] : (float) ($lot->salesOrderItem?->unit_price_per_gg ?? 0);
            $currency = $data['currency'] ?? 'BDT';
            $totalSaleVal = round($ggIssued * $pricePerGg, 2);

            // Resolve Customer
            $customer = null;
            if (!empty($data['customer_id'])) {
                $customer = Customer::find($data['customer_id']);
            } elseif (!empty($data['party_name'])) {
                $partyName = trim($data['party_name']);
                $codePart = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $partyName), 0, 6));
                $customer = Customer::firstOrCreate(
                    ['company_name' => $partyName],
                    [
                        'buyer_code' => 'LOCAL-'.($codePart ?: 'CASH'),
                        'country' => 'Bangladesh',
                        'currency' => $currency,
                        'is_active' => true,
                    ]
                );
            } else {
                $customer = $lot->salesOrderItem?->salesOrder?->customer;
            }

            $salesOrder = $lot->salesOrderItem?->salesOrder;
            $salesOrderItem = $lot->salesOrderItem;

            $purposeLabels = [
                'outside_sale' => 'Direct Outside / Cash Sale (লোকাল মার্কেটে নগদ বিক্রি)',
                'buyer_reorder' => 'Buyer Re-order Dispatch (বায়ার রিরঅর্ডারে ডেলিভারি)',
                'sample_issue' => 'Sample / Marketing Use (মার্কেটিং/স্যাম্পল কাজে ইস্যু)',
                'adjustment' => 'Stock Adjustment (স্টক সমন্বয় / রাইট অফ)',
            ];
            $purpose = $purposeLabels[$data['issue_type']] ?? $data['issue_type'];
            $partyStr = $customer ? " | Party: {$customer->company_name}" : '';
            $saleText = $totalSaleVal > 0 ? " | Value: {$totalSaleVal} {$currency} (@ {$pricePerGg}/GG)" : '';

            $challan = null;
            $invoice = null;

            $shouldGenerateDocs = !isset($data['generate_documents']) || (bool) $data['generate_documents'];

            if ($shouldGenerateDocs && in_array($data['issue_type'], ['outside_sale', 'buyer_reorder']) && $salesOrder && $salesOrderItem && $customer) {
                // 1. Create spot accounts clearance
                $clearance = AccountsClearance::create([
                    'clearance_number' => $numbers->forClearance(),
                    'sales_order_id' => $salesOrder->id,
                    'customer_id' => $customer->id,
                    'order_amount' => $totalSaleVal,
                    'customer_total_due' => 0,
                    'customer_outstanding_advance' => 0,
                    'status' => 'approved',
                    'evaluated_by' => $request->user()->id,
                    'cleared_at' => now(),
                    'remarks' => "Approved spot dispatch of {$piecesToIssue} pcs extra ready stock to {$customer->company_name}",
                ]);

                // 2. Create official Delivery Challan & Gate Pass
                $challan = DeliveryChallan::create([
                    'challan_number' => $numbers->forChallan(),
                    'sales_order_id' => $salesOrder->id,
                    'customer_id' => $customer->id,
                    'accounts_clearance_id' => $clearance->id,
                    'challan_date' => now()->toDateString(),
                    'vehicle_number' => $data['vehicle_number'] ?? null,
                    'driver_name' => $data['driver_name'] ?? null,
                    'driver_phone' => $data['driver_phone'] ?? null,
                    'total_cartons' => (int) ($data['total_cartons'] ?? 1),
                    'total_quantity_gg' => $ggIssued,
                    'status' => 'prepared',
                    'created_by' => $request->user()->id,
                    'remarks' => "Extra stock dispatch from {$lot->lot_number}. ".($data['notes'] ?? ''),
                ]);

                DeliveryChallanItem::create([
                    'delivery_challan_id' => $challan->id,
                    'sales_order_item_id' => $salesOrderItem->id,
                    'finished_good_lot_id' => $lot->id,
                    'quantity_gg' => $ggIssued,
                    'quantity_pieces' => $piecesToIssue,
                    'unit_price_per_gg' => $pricePerGg,
                    'line_total' => $totalSaleVal,
                    'remarks' => "Direct extra stock sale to {$customer->company_name}",
                ]);

                // 3. Create official Commercial Sales Invoice & post journal entry
                $invoice = $postInvoiceAction->execute($challan, [
                    'currency' => $currency,
                    'invoice_date' => now()->toDateString(),
                    'due_date' => now()->toDateString(),
                    'notes' => "Invoice for extra ready stock sale ({$piecesToIssue} pcs / {$ggIssued} GG) to {$customer->company_name}",
                ], $request->user());
            }

            // 4. Record into Finished Goods Ledger
            $fullNote = "{$purpose} of {$piecesToIssue} pcs ({$ggIssued} GG){$partyStr}{$saleText}.".
                ($challan ? " Challan: {$challan->challan_number}." : '').
                ($invoice ? " Invoice: {$invoice->invoice_number}." : '').
                ' '.($data['notes'] ?? '');

            FinishedGoodsLedger::create([
                'finished_good_lot_id' => $lot->id,
                'warehouse_id' => $lot->warehouse_id,
                'transaction_type' => $data['issue_type'] === 'adjustment' ? 'adjustment' : 'dispatch',
                'quantity_pieces' => $piecesToIssue,
                'balance_pieces' => $newBalance,
                'reference_type' => $challan ? 'delivery_challan' : 'extra_stock_'.$data['issue_type'],
                'reference_id' => $challan?->id ?? $lot->id,
                'notes' => trim($fullNote),
                'created_by' => $request->user()->id,
            ]);

            $successMsg = "Stock deducted: {$piecesToIssue} pcs ({$ggIssued} GG) successfully issued for {$purpose}.";
            if ($challan && $invoice) {
                $successMsg .= " Created Delivery Challan: {$challan->challan_number} & Commercial Invoice: {$invoice->invoice_number}.";
            }

            return back()->with([
                'success' => $successMsg,
                'last_created_challan_id' => $challan?->id,
                'last_created_challan_number' => $challan?->challan_number,
                'last_created_invoice_id' => $invoice?->id,
                'last_created_invoice_number' => $invoice?->invoice_number,
            ]);
        });
    }
}
