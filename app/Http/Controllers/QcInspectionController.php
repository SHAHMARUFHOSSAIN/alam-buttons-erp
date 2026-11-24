<?php

namespace App\Http\Controllers;

use App\Actions\QC\PerformQcInspectionAction;
use App\Models\ProductionJob;
use App\Models\QcDefectCode;
use App\Models\QcInspection;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class QcInspectionController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('QC/Inspections/Index', [
            'inspections' => QcInspection::query()
                ->with(['productionJob:id,job_card_number,operation_code', 'productionOrder:id,production_order_number', 'inspector:id,name'])
                ->latest()
                ->paginate(15),
        ]);
    }

    public function create(Request $request): Response
    {
        if (! $request->user()->hasAnyRole(['Admin', 'Managing Director', 'QC Inspector', 'QC'])) {
            abort(403, 'Only QC Inspector or Admin can perform QC inspections.');
        }

        $jobId = $request->query('job_id');

        return Inertia::render('QC/Inspections/Form', [
            'jobs' => ProductionJob::query()
                ->with('productionOrder.salesOrderItem:id,button_style_code,color_code')
                ->whereIn('stage', ['STAGE_QC_PACKING'])
                ->whereIn('status', ['pending', 'in_progress'])
                ->orderBy('id')
                ->get(),
            'defectCodes' => QcDefectCode::query()->where('is_active', true)->orderBy('code')->get(),
            'selectedJobId' => $jobId ? (int) $jobId : null,
        ]);
    }

    public function store(Request $request, PerformQcInspectionAction $action)
    {
        if (! $request->user()->hasAnyRole(['Admin', 'Managing Director', 'QC Inspector', 'QC'])) {
            return back()->with('error', 'Only QC Inspector or Admin can record QC inspections.');
        }

        $data = $request->validate([
            'production_job_id' => ['required', 'exists:production_jobs,id'],
            'inspection_stage' => ['required', 'in:chemical_casting,blank_turning,drilling,polishing,final_finish'],
            'sample_size_pieces' => ['required', 'integer', 'min:1'],
            'rework_pieces' => ['nullable', 'integer', 'min:0'],
            'remarks' => ['nullable', 'string'],
            'defects' => ['nullable', 'array'],
            'defects.*.qc_defect_code_id' => ['required', 'exists:qc_defect_codes,id'],
            'defects.*.quantity_pieces' => ['required', 'integer', 'min:0'],
            'defects.*.notes' => ['nullable', 'string'],
        ]);

        $job = ProductionJob::query()->findOrFail($data['production_job_id']);
        $inspection = $action->execute($job, $data, $data['defects'] ?? [], $request->user());

        return redirect()->route('qc-inspections.show', $inspection)
            ->with('success', 'Inspection '.$inspection->inspection_number.' recorded: '.$inspection->status.'.');
    }

    public function show(QcInspection $qcInspection): Response
    {
        $qcInspection->load([
            'productionJob',
            'productionOrder.salesOrderItem',
            'inspector:id,name',
            'results.defectCode',
        ]);

        return Inertia::render('QC/Inspections/Show', [
            'inspection' => $qcInspection,
        ]);
    }
}
