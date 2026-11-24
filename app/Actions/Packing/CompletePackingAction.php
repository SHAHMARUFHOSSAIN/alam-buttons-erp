<?php

namespace App\Actions\Packing;

use App\Models\Carton;
use App\Models\FinishedGoodLot;
use App\Models\FinishedGoodsLedger;
use App\Models\PackingItem;
use App\Models\PackingOrder;
use App\Models\PolybagPack;
use App\Models\ProductionOrder;
use App\Models\ScrapRecord;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\ButtonUnits;
use App\Services\DocumentNumberService;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CompletePackingAction
{
    public function __construct(private DocumentNumberService $numbers)
    {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(ProductionOrder $order, array $data, ?User $user = null): PackingOrder
    {
        return DB::transaction(function () use ($order, $data, $user) {
            $order->loadMissing(['salesOrderItem', 'jobs']);

            $pieces = (int) ($data['total_pieces'] ?? $order->planned_production_pieces);
            if ($pieces <= 0) {
                throw new RuntimeException('Packed pieces must be greater than zero.');
            }

            $packingType = $data['packing_type'] ?? 'carton_and_polybag';
            $piecesPerPolybag = max(1, (int) ($data['pieces_per_polybag'] ?? 144));
            $polybags = (int) ceil($pieces / $piecesPerPolybag);

            $cartons = 0;
            $piecesPerCarton = 0;

            if ($packingType === 'carton_and_polybag') {
                if (isset($data['total_cartons']) && (int) $data['total_cartons'] > 0) {
                    $cartons = (int) $data['total_cartons'];
                    $piecesPerCarton = !empty($data['pieces_per_carton'])
                        ? (int) $data['pieces_per_carton']
                        : (int) ceil($pieces / $cartons);
                } else {
                    $polybagsPerCarton = !empty($data['polybags_per_carton']) ? (int) $data['polybags_per_carton'] : null;
                    if ($polybagsPerCarton && $polybagsPerCarton > 0) {
                        $piecesPerCarton = $piecesPerPolybag * $polybagsPerCarton;
                        $cartons = (int) ceil($pieces / $piecesPerCarton);
                    } else {
                        $piecesPerCarton = max(1, (int) ($data['pieces_per_carton'] ?? ($piecesPerPolybag * 10)));
                        $cartons = (int) ceil($pieces / $piecesPerCarton);
                    }
                }
            }

            $packingOrder = PackingOrder::create([
                'packing_order_number' => $this->numbers->forPackingOrder(),
                'production_order_id' => $order->id,
                'status' => 'completed',
                'packed_by' => $user?->id ?? auth()->id(),
                'packed_at' => now(),
                'total_pieces' => $pieces,
                'total_polybags' => $polybags,
                'total_cartons' => $cartons,
                'remarks' => $data['remarks'] ?? ($packingType === 'polybag_only' ? 'Packed in polybags only (no outer cartons)' : null),
            ]);

            PolybagPack::create([
                'pack_number' => $this->numbers->next('PB', PolybagPack::class, 'pack_number'),
                'packing_order_id' => $packingOrder->id,
                'production_order_id' => $order->id,
                'sales_order_item_id' => $order->sales_order_item_id,
                'pieces_per_polybag' => $piecesPerPolybag,
                'polybag_count' => $polybags,
                'label' => $order->salesOrderItem?->button_style_code,
                'status' => $packingType === 'polybag_only' ? 'packed' : 'cartonized',
            ]);

            $carton = null;
            if ($packingType === 'carton_and_polybag' && $cartons > 0) {
                $carton = Carton::create([
                    'carton_number' => $this->numbers->next('CTN', Carton::class, 'carton_number'),
                    'packing_order_id' => $packingOrder->id,
                    'production_order_id' => $order->id,
                    'sales_order_item_id' => $order->sales_order_item_id,
                    'pieces_per_carton' => $piecesPerCarton,
                    'carton_count' => $cartons,
                    'status' => 'packed',
                ]);
            }

            PackingItem::create([
                'packing_order_id' => $packingOrder->id,
                'carton_id' => $carton?->id,
                'sales_order_item_id' => $order->sales_order_item_id,
                'quantity_pieces' => $pieces,
                'quantity_gg' => ButtonUnits::piecesToGg($pieces),
            ]);

            $target = (int) $order->target_quantity_pieces;
            $orderAllocated = min($pieces, $target);
            $excess = max(0, $pieces - $target);
            $warehouse = Warehouse::query()->where('type', 'finished_goods')->first();

            $lot = FinishedGoodLot::create([
                'lot_number' => $this->numbers->forLot(),
                'production_order_id' => $order->id,
                'sales_order_item_id' => $order->sales_order_item_id,
                'packing_order_id' => $packingOrder->id,
                'total_pieces_produced' => $pieces,
                'order_allocated_pieces' => $orderAllocated,
                'excess_free_stock_pieces' => $excess,
                'warehouse_id' => $warehouse?->id,
                'status' => 'available',
            ]);

            FinishedGoodsLedger::create([
                'finished_good_lot_id' => $lot->id,
                'warehouse_id' => $warehouse?->id,
                'transaction_type' => 'in',
                'quantity_pieces' => $pieces,
                'balance_pieces' => $pieces,
                'reference_type' => 'packing_order',
                'reference_id' => $packingOrder->id,
                'notes' => 'Packed into finished goods. Order allocated: '.$orderAllocated.' pcs ('.ButtonUnits::piecesToGg($orderAllocated).' GG), Excess stock: '.$excess.' pcs ('.ButtonUnits::piecesToGg($excess).' GG).',
                'created_by' => $user?->id ?? auth()->id(),
            ]);

            // Reconcile QC Defect / Scrap pieces if provided
            $defectPieces = max(0, (int) ($data['defect_pieces'] ?? 0));
            $qcJob = $order->jobs->where('stage', 'STAGE_QC_PACKING')->first();
            if ($qcJob) {
                $qcJob->update([
                    'status' => 'completed',
                    'input_quantity_pieces' => $pieces + $defectPieces,
                    'good_output_pieces' => $pieces,
                    'defect_pieces' => max((int) $qcJob->defect_pieces, $defectPieces),
                    'completed_at' => now(),
                ]);

                if ($defectPieces > 0 && $defectPieces > (int) $qcJob->defect_pieces) {
                    $lossPct = ($pieces + $defectPieces) > 0 ? round(($defectPieces / ($pieces + $defectPieces)) * 100, 2) : 0;
                    ScrapRecord::create([
                        'scrap_number' => $this->numbers->forScrap(),
                        'production_job_id' => $qcJob->id,
                        'production_order_id' => $order->id,
                        'stage' => 'STAGE_QC_PACKING',
                        'scrap_type' => 'defect',
                        'quantity_pieces' => $defectPieces,
                        'wastage_percentage' => $lossPct,
                        'reason' => 'Defects segregated during final QC inspection and packing',
                        'recorded_by' => $user?->id ?? auth()->id(),
                    ]);
                }
            }

            // Close any remaining unfinished jobs and mark order completed
            $order->jobs()->where('status', '!=', 'completed')->update([
                'status' => 'completed',
                'completed_at' => now(),
            ]);

            $order->update(['status' => 'completed']);

            return $packingOrder->fresh(['items', 'cartons']);
        });
    }
}
