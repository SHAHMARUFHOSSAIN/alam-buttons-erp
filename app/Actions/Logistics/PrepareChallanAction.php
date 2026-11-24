<?php

namespace App\Actions\Logistics;

use App\Models\AccountsClearance;
use App\Models\DeliveryChallan;
use App\Models\DeliveryChallanItem;
use App\Models\FinishedGoodLot;
use App\Models\FinishedGoodsLedger;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\User;
use App\Services\ButtonUnits;
use App\Services\DocumentNumberService;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PrepareChallanAction
{
    public function __construct(private DocumentNumberService $numbers)
    {
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array<string, mixed>>  $items
     */
    public function execute(SalesOrder $order, AccountsClearance $clearance, array $data, array $items, ?User $user = null): DeliveryChallan
    {
        if (! $clearance->isUsable()) {
            throw new RuntimeException('Accounts clearance is blocked. Override with a signed reason before dispatch.');
        }

        if ((int) $clearance->sales_order_id !== (int) $order->id) {
            throw new RuntimeException('Clearance does not belong to this sales order.');
        }

        if (empty($items)) {
            throw new RuntimeException('At least one challan line is required.');
        }

        return DB::transaction(function () use ($order, $clearance, $data, $items, $user) {
            $challan = DeliveryChallan::create([
                'challan_number' => $this->numbers->forChallan(),
                'sales_order_id' => $order->id,
                'customer_id' => $order->customer_id,
                'accounts_clearance_id' => $clearance->id,
                'challan_date' => $data['challan_date'] ?? now()->toDateString(),
                'vehicle_number' => $data['vehicle_number'] ?? null,
                'driver_name' => $data['driver_name'] ?? null,
                'driver_phone' => $data['driver_phone'] ?? null,
                'total_cartons' => (int) ($data['total_cartons'] ?? 0),
                'status' => 'prepared',
                'created_by' => $user?->id ?? auth()->id(),
                'remarks' => $data['remarks'] ?? null,
            ]);

            $totalGg = 0.0;

            foreach ($items as $line) {
                /** @var SalesOrderItem $orderItem */
                $orderItem = SalesOrderItem::query()
                    ->where('sales_order_id', $order->id)
                    ->findOrFail($line['sales_order_item_id']);

                $gg = (float) $line['quantity_gg'];
                if ($gg <= 0) {
                    throw new RuntimeException('Challan quantity must be greater than zero for '.$orderItem->button_style_code.'.');
                }

                $remaining = max(0, (float) $orderItem->quantity_gg - (float) $orderItem->delivered_gg);
                $lotId = $line['finished_good_lot_id'] ?? null;
                $lot = $lotId ? FinishedGoodLot::query()->findOrFail($lotId) : null;
                if (! $lot) {
                    $lot = FinishedGoodLot::query()
                        ->where('sales_order_item_id', $orderItem->id)
                        ->where('status', '!=', 'exhausted')
                        ->first();
                }

                $pieces = ButtonUnits::ggToPieces($gg);

                // Check available quantity in lot (including excess buffer if buyer accepts)
                if ($lot) {
                    $alreadyDispatched = (int) FinishedGoodsLedger::query()
                        ->where('finished_good_lot_id', $lot->id)
                        ->where('transaction_type', 'dispatch')
                        ->sum('quantity_pieces');

                    $available = max(0, (int) $lot->total_pieces_produced - $alreadyDispatched);

                    if ($pieces > $available) {
                        throw new RuntimeException('Insufficient finished goods in lot '.$lot->lot_number.' for '.$orderItem->button_style_code.'. Available: '.$available.' pcs.');
                    }
                } elseif ($gg > $remaining + 0.0001) {
                    throw new RuntimeException('Challan quantity exceeds remaining order quantity for '.$orderItem->button_style_code.'.');
                }

                $price = (float) ($line['unit_price_per_gg'] ?? $orderItem->unit_price_per_gg);
                $lineTotal = round($gg * $price, 2);

                if ($lot) {
                    $balance = $available - $pieces;

                    $remainingPieces = ButtonUnits::ggToPieces($remaining);
                    $excessDispatched = max(0, $pieces - $remainingPieces);
                    if ($excessDispatched > 0) {
                        $lot->excess_free_stock_pieces = max(0, (int) $lot->excess_free_stock_pieces - $excessDispatched);
                    }

                    $lot->status = $balance <= 0 ? 'exhausted' : ($alreadyDispatched > 0 ? 'partially_allocated' : $lot->status);
                    $lot->save();

                    FinishedGoodsLedger::create([
                        'finished_good_lot_id' => $lot->id,
                        'warehouse_id' => $lot->warehouse_id,
                        'transaction_type' => 'dispatch',
                        'quantity_pieces' => $pieces,
                        'balance_pieces' => $balance,
                        'reference_type' => 'delivery_challan',
                        'reference_id' => $challan->id,
                        'notes' => 'Dispatched against '.$challan->challan_number.($excessDispatched > 0 ? ' (Includes '.$excessDispatched.' pcs / '.ButtonUnits::piecesToGg($excessDispatched).' GG excess buffer stock)' : ''),
                        'created_by' => $user?->id ?? auth()->id(),
                    ]);
                }

                DeliveryChallanItem::create([
                    'delivery_challan_id' => $challan->id,
                    'sales_order_item_id' => $orderItem->id,
                    'finished_good_lot_id' => $lotId,
                    'quantity_gg' => $gg,
                    'quantity_pieces' => $pieces,
                    'unit_price_per_gg' => $price,
                    'line_total' => $lineTotal,
                    'remarks' => $line['remarks'] ?? null,
                ]);

                $orderItem->update([
                    'delivered_gg' => round((float) $orderItem->delivered_gg + $gg, 4),
                ]);

                $totalGg += $gg;
            }

            $challan->update(['total_quantity_gg' => round($totalGg, 4)]);

            $order->refresh();
            $allDelivered = $order->items()->get()->every(
                fn (SalesOrderItem $item) => (float) $item->delivered_gg >= (float) $item->quantity_gg
            );
            $order->update(['status' => $allDelivered ? 'completed' : 'partially_delivered']);

            return $challan->fresh(['items.salesOrderItem']);
        });
    }
}
