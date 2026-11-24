<?php

namespace App\Actions\Production;

use App\Models\ProductionJob;
use App\Models\ProductionOrder;
use App\Models\SalesOrderItem;
use App\Models\User;
use App\Services\DocumentNumberService;
use App\Services\ProductionWorkflowService;
use Illuminate\Support\Facades\DB;

class CreateProductionOrderAction
{
    public function __construct(
        private DocumentNumberService $numbers,
        private ProductionWorkflowService $workflow,
    ) {
    }

    public function execute(SalesOrderItem $item, ?float $bufferPercentage = 8.0, ?User $user = null): ProductionOrder
    {
        return DB::transaction(function () use ($item, $bufferPercentage, $user) {
            $item->loadMissing('order');
            $buffer = $bufferPercentage ?? 8.0;
            $targetPieces = (int) round((float) $item->quantity_gg * 1728);
            $plannedPieces = (int) ceil($targetPieces * (1 + $buffer / 100));

            $order = ProductionOrder::create([
                'production_order_number' => $this->numbers->forProductionOrder(),
                'sales_order_id' => $item->sales_order_id,
                'sales_order_item_id' => $item->id,
                'target_quantity_pieces' => $targetPieces,
                'buffer_percentage' => $buffer,
                'planned_production_pieces' => $plannedPieces,
                'status' => 'planned',
                'start_date' => now()->toDateString(),
                'target_completion_date' => $item->order?->delivery_due_date,
                'created_by' => $user?->id ?? auth()->id(),
            ]);

            foreach ($this->workflow->flowFor($item->button_type) as $index => $operation) {
                ProductionJob::create([
                    'production_order_id' => $order->id,
                    'job_card_number' => $this->numbers->forJobCard(),
                    'stage' => $operation['stage'],
                    'operation_code' => $operation['code'],
                    'sequence' => $index + 1,
                    'status' => 'pending',
                    'input_quantity_pieces' => 0,
                    'good_output_pieces' => 0,
                    'defect_pieces' => 0,
                    'scrap_pieces' => 0,
                ]);
            }

            $item->order?->update(['status' => 'in_production']);

            return $order->fresh(['jobs']);
        });
    }
}
