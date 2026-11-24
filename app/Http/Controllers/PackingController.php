<?php

namespace App\Http\Controllers;

use App\Actions\Packing\CompletePackingAction;
use App\Models\PackingOrder;
use App\Models\ProductionOrder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PackingController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Packing/Index', [
            'packingOrders' => PackingOrder::query()
                ->with(['productionOrder.salesOrderItem:id,button_style_code,color_code', 'packedBy:id,name'])
                ->latest()
                ->paginate(15),
            'pendingOrders' => ProductionOrder::query()
                ->where('status', '!=', 'cancelled')
                ->whereDoesntHave('lots')
                ->with('salesOrderItem:id,button_style_code,color_code')
                ->latest()
                ->limit(20)
                ->get(),
        ]);
    }

    public function create(Request $request): Response
    {
        if (! $request->user()->hasAnyRole(['Admin', 'Managing Director', 'QC Inspector', 'QC'])) {
            abort(403, 'Only QC / Packing team or Admin can create packing orders.');
        }

        $productionOrderId = $request->query('production_order_id');

        return Inertia::render('Packing/Form', [
            'orders' => ProductionOrder::query()
                ->where('status', '!=', 'cancelled')
                ->whereDoesntHave('lots')
                ->with([
                    'salesOrderItem:id,sales_order_id,button_style_code,color_code,ligne,quantity_gg',
                    'salesOrder:id,order_number,customer_id',
                    'salesOrder.customer:id,company_name',
                    'jobs:id,production_order_id,stage,operation_code,defect_pieces,good_output_pieces,status',
                ])
                ->latest()
                ->get(),
            'selectedOrderId' => $productionOrderId ? (int) $productionOrderId : null,
        ]);
    }

    public function store(Request $request, CompletePackingAction $action)
    {
        if (! $request->user()->hasAnyRole(['Admin', 'Managing Director', 'QC Inspector', 'QC'])) {
            return back()->with('error', 'Only QC / Packing team or Admin can complete packing orders.');
        }

        $data = $request->validate([
            'production_order_id' => ['required', 'exists:production_orders,id'],
            'packing_type' => ['required', 'in:carton_and_polybag,polybag_only'],
            'total_pieces' => ['required', 'integer', 'min:1'],
            'pieces_per_polybag' => ['required', 'integer', 'min:1'],
            'polybags_per_carton' => ['nullable', 'integer', 'min:1'],
            'pieces_per_carton' => ['nullable', 'integer', 'min:1'],
            'total_cartons' => ['nullable', 'integer', 'min:0'],
            'defect_pieces' => ['nullable', 'integer', 'min:0'],
            'remarks' => ['nullable', 'string'],
        ]);

        $order = ProductionOrder::query()->findOrFail($data['production_order_id']);
        $packing = $action->execute($order, $data, $request->user());

        $summaryMsg = $packing->total_cartons > 0
            ? "Packing completed: {$packing->packing_order_number} ({$packing->total_cartons} cartons, {$packing->total_polybags} polybags)."
            : "Packing completed: {$packing->packing_order_number} (Polybag only, {$packing->total_polybags} polybags).";

        return redirect()->route('packing.index')
            ->with('success', $summaryMsg);
    }
}
