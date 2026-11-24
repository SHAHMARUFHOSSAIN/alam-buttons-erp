<?php

namespace App\Actions\Production;

use App\Models\ProductionJob;
use App\Models\ScrapRecord;
use App\Models\User;
use App\Services\DocumentNumberService;
use App\Services\ScrapCalculator;
use Illuminate\Support\Facades\DB;

class RecordJobOutputAction
{
    public function __construct(
        private ScrapCalculator $scrap,
        private DocumentNumberService $numbers,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(ProductionJob $job, array $data, ?User $user = null): ProductionJob
    {
        return DB::transaction(function () use ($job, $data, $user) {
            $input = (int) $data['input_quantity_pieces'];
            $good = (int) $data['good_output_pieces'];
            $defect = (int) $data['defect_pieces'];
            $reconciled = $this->scrap->reconcile($input, $good, $defect);

            $job->update([
                'input_quantity_pieces' => $input,
                'good_output_pieces' => $good,
                'defect_pieces' => $defect,
                'scrap_pieces' => $reconciled['scrap_pieces'],
                'status' => $data['status'] ?? 'completed',
                'started_at' => $job->started_at ?? now(),
                'completed_at' => ($data['status'] ?? 'completed') === 'completed' ? now() : null,
                'remarks' => $data['remarks'] ?? $job->remarks,
            ]);

            if ($reconciled['scrap_pieces'] > 0) {
                ScrapRecord::create([
                    'scrap_number' => $this->numbers->forScrap(),
                    'production_job_id' => $job->id,
                    'production_order_id' => $job->production_order_id,
                    'stage' => $job->stage,
                    'scrap_type' => 'defect',
                    'quantity_pieces' => $reconciled['scrap_pieces'],
                    'wastage_percentage' => $reconciled['loss_pct'],
                    'reason' => 'Auto-recorded on job output posting',
                    'recorded_by' => $user?->id ?? auth()->id(),
                ]);
            }

            $this->advanceOrderStatus($job);

            return $job->fresh();
        });
    }

    private function advanceOrderStatus(ProductionJob $job): void
    {
        $order = $job->productionOrder;

        if (! $order) {
            return;
        }

        $jobs = $order->jobs()->get();
        $status = 'planned';

        if ($jobs->every(fn (ProductionJob $j) => $j->status === 'completed')) {
            $status = 'completed';
        } elseif ($jobs->whereIn('stage', ['STAGE_DESIGN'])->contains(fn (ProductionJob $j) => $j->status === 'in_progress')) {
            $status = 'in_machining';
        } elseif ($jobs->where('stage', 'STAGE_QC_PACKING')->contains(fn (ProductionJob $j) => in_array($j->status, ['in_progress', 'completed'], true))) {
            $status = 'in_qc';
        } elseif ($jobs->where('stage', 'STAGE_PM')->contains(fn (ProductionJob $j) => $j->status === 'in_progress')) {
            $status = 'in_casting';
        }

        $order->update(['status' => $status]);
    }
}
