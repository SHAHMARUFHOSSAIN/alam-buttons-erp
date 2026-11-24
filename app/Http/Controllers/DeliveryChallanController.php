<?php

namespace App\Http\Controllers;

use App\Actions\Logistics\PrepareChallanAction;
use App\Models\DeliveryChallan;
use App\Models\FinishedGoodLot;
use App\Models\SalesOrder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DeliveryChallanController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Logistics/Challans/Index', [
            'challans' => DeliveryChallan::query()
                ->with(['customer:id,company_name,buyer_code', 'salesOrder:id,order_number', 'items'])
                ->latest()
                ->paginate(15),
        ]);
    }

    public function create(Request $request): Response
    {
        $orderId = $request->query('sales_order_id');
        $clearanceService = app(\App\Services\AccountsClearanceService::class);

        $orders = SalesOrder::query()
            ->whereIn('status', ['confirmed', 'in_production', 'partially_delivered'])
            ->with([
                'customer:id,company_name,buyer_code',
                'items' => fn ($q) => $q->whereColumn('delivered_gg', '<', 'quantity_gg'),
                'clearances' => fn ($q) => $q->latest(),
            ])
            ->orderByDesc('id')
            ->get();

        return Inertia::render('Logistics/Challans/Form', [
            'orders' => $orders->map(function (SalesOrder $order) use ($clearanceService, $request) {
                $clearance = $order->clearances->first();
                if (! $clearance) {
                    $clearance = $clearanceService->evaluate($order, $request->user());
                }

                return [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'customer' => $order->customer,
                    'payment_terms' => $order->payment_terms,
                    'currency' => $order->currency,
                    'items' => $order->items->map(fn ($item) => [
                        'id' => $item->id,
                        'button_style_code' => $item->button_style_code,
                        'color_code' => $item->color_code,
                        'ligne' => $item->ligne,
                        'quantity_gg' => $item->quantity_gg,
                        'delivered_gg' => $item->delivered_gg,
                        'remaining_gg' => $item->remaining_gg,
                        'unit_price_per_gg' => $item->unit_price_per_gg,
                    ]),
                    'clearance' => $clearance,
                    'lots' => FinishedGoodLot::query()
                        ->where('sales_order_item_id', '!=', null)
                        ->whereIn('sales_order_item_id', $order->items->pluck('id'))
                        ->get(['id', 'lot_number', 'sales_order_item_id', 'total_pieces_produced', 'order_allocated_pieces', 'excess_free_stock_pieces']),
                ];
            }),
            'selectedOrderId' => $orderId ? (int) $orderId : null,
        ]);
    }

    public function store(Request $request, PrepareChallanAction $action)
    {
        $data = $request->validate([
            'sales_order_id' => ['required', 'exists:sales_orders,id'],
            'accounts_clearance_id' => ['nullable', 'exists:accounts_clearances,id'],
            'challan_date' => ['required', 'date'],
            'vehicle_number' => ['nullable', 'string', 'max:50'],
            'driver_name' => ['nullable', 'string', 'max:100'],
            'driver_phone' => ['nullable', 'string', 'max:50'],
            'total_cartons' => ['nullable', 'integer', 'min:0'],
            'remarks' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.sales_order_item_id' => ['required', 'exists:sales_order_items,id'],
            'items.*.quantity_gg' => ['required', 'numeric', 'min:0.0001'],
            'items.*.unit_price_per_gg' => ['required', 'numeric', 'min:0'],
            'items.*.finished_good_lot_id' => ['nullable', 'exists:finished_good_lots,id'],
            'items.*.remarks' => ['nullable', 'string'],
        ]);

        $order = SalesOrder::query()->findOrFail($data['sales_order_id']);
        $clearanceId = $data['accounts_clearance_id'] ?? null;
        $clearance = $clearanceId ? $order->clearances()->find($clearanceId) : null;
        if (! $clearance) {
            $clearance = app(\App\Services\AccountsClearanceService::class)->evaluate($order, $request->user());
        }

        try {
            $challan = $action->execute($order, $clearance, $data, $data['items'], $request->user());
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('challans.show', $challan)
            ->with('success', 'Delivery challan '.$challan->challan_number.' prepared.');
    }

    public function show(DeliveryChallan $challan): Response
    {
        $challan->load([
            'customer',
            'salesOrder',
            'clearance.evaluatedBy:id,name',
            'clearance.overriddenBy:id,name',
            'items.salesOrderItem.product',
            'items.lot',
            'invoices',
        ]);

        return Inertia::render('Logistics/Challans/Show', [
            'challan' => $challan,
        ]);
    }

    public function print(DeliveryChallan $challan): Response
    {
        $challan->load([
            'customer',
            'salesOrder',
            'clearance.evaluatedBy:id,name',
            'clearance.overriddenBy:id,name',
            'items.salesOrderItem.product',
            'items.lot',
        ]);

        return Inertia::render('Logistics/Challans/Print', [
            'challan' => $challan,
        ]);
    }

    public function dispatch(Request $request, DeliveryChallan $challan)
    {
        if ($challan->status !== 'prepared') {
            return back()->with('error', 'Only prepared challans can be dispatched.');
        }

        $challan->update([
            'status' => 'dispatched',
            'dispatched_at' => now(),
        ]);

        return back()->with('success', 'Challan dispatched. Gate pass generated.');
    }

    public function deliver(Request $request, DeliveryChallan $challan)
    {
        $data = $request->validate([
            'received_by_signature_name' => ['required', 'string', 'max:100'],
        ]);

        $challan->update([
            'status' => 'delivered',
            'delivered_at' => now(),
            'received_by_signature_name' => $data['received_by_signature_name'],
        ]);

        return back()->with('success', 'Delivery confirmed.');
    }
}
