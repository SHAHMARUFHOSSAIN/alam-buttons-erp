<?php

namespace App\Actions\QC;

use App\Models\ProductionJob;
use App\Models\QcDefectCode;
use App\Models\QcInspection;
use App\Models\QcInspectionResult;
use App\Models\User;
use App\Services\DocumentNumberService;
use Illuminate\Support\Facades\DB;

class PerformQcInspectionAction
{
    public function __construct(private DocumentNumberService $numbers)
    {
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array<string, mixed>>  $defects
     */
    public function execute(ProductionJob $job, array $data, array $defects = [], ?User $user = null): QcInspection
    {
        return DB::transaction(function () use ($job, $data, $defects, $user) {
            $inspectorId = $user?->id ?? auth()->id();
            $sample = (int) $data['sample_size_pieces'];
            $rejected = array_sum(array_map(fn ($d) => (int) ($d['quantity_pieces'] ?? 0), $defects));
            $passed = max(0, $sample - $rejected);
            $status = $rejected === 0 ? 'passed' : ($passed > 0 ? 'passed_with_minor_defects' : 'rejected');

            $inspection = QcInspection::create([
                'inspection_number' => $this->numbers->forInspection(),
                'production_job_id' => $job->id,
                'production_order_id' => $job->production_order_id,
                'inspection_stage' => $data['inspection_stage'] ?? 'final_finish',
                'sample_size_pieces' => $sample,
                'passed_pieces' => $passed,
                'rejected_pieces' => $rejected,
                'rework_pieces' => $data['rework_pieces'] ?? $rejected,
                'status' => $status,
                'inspector_id' => $inspectorId,
                'defect_details' => $defects,
                'remarks' => $data['remarks'] ?? null,
                'started_at' => now(),
                'completed_at' => now(),
            ]);

            foreach ($defects as $defect) {
                $codeId = $defect['qc_defect_code_id'] ?? null;

                if (! $codeId) {
                    $code = QcDefectCode::query()->where('code', $defect['code'] ?? 'GEN')->first();
                    $codeId = $code?->id;
                }

                if (! $codeId) {
                    continue;
                }

                QcInspectionResult::create([
                    'qc_inspection_id' => $inspection->id,
                    'qc_defect_code_id' => $codeId,
                    'quantity_pieces' => (int) ($defect['quantity_pieces'] ?? 0),
                    'notes' => $defect['notes'] ?? null,
                ]);
            }

            $job->update([
                'status' => $status === 'rejected' ? 'paused' : 'completed',
                'completed_at' => $status === 'rejected' ? null : now(),
                'defect_pieces' => $rejected,
                'good_output_pieces' => max((int) $job->good_output_pieces, $passed),
            ]);

            return $inspection->fresh(['results.defectCode']);
        });
    }
}
