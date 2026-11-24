<?php

namespace App\Http\Controllers;

use App\Actions\Production\IssueChemicalBatchAction;
use App\Actions\Production\RecordJobOutputAction;
use App\Models\Machine;
use App\Models\Material;
use App\Models\ProductionJob;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProductionJobController extends Controller
{
    public function show(ProductionJob $productionJob): Response
    {
        $productionJob->load([
            'productionOrder.salesOrder.customer',
            'productionOrder.salesOrderItem',
            'productionOrder.jobs',
            'productionOrder.recipe.resinMaterial:id,name,code,current_stock,uom',
            'productionOrder.recipe.items.material.category',
            'machine',
            'operator:id,name',
            'chemicalBatches.resinMaterial:id,name,code,current_stock,uom',
            'chemicalBatches.issues.material.category',
            'inspections.results.defectCode',
            'scrapRecords',
        ]);

        $previousJob = $productionJob->productionOrder?->jobs
            ->sortBy('sequence')
            ->first(fn (ProductionJob $job) => $job->sequence < $productionJob->sequence && $job->status !== 'completed');

        /** @var User|null $user */
        $user = request()->user();
        $canOperate = $user ? $user->canWorkOnStage($productionJob->stage) : false;
        $requiredRoleLabel = User::requiredRoleLabelForStage($productionJob->stage);

        $storeMaterials = Material::query()
            ->where('is_active', true)
            ->with('category:id,name,code')
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'current_stock', 'uom', 'standard_cost', 'material_category_id']);

        return Inertia::render('Production/Jobs/Show', [
            'job' => $productionJob,
            'locked' => $productionJob->isLocked(),
            'previousJob' => $previousJob,
            'canOperate' => $canOperate,
            'requiredRoleLabel' => $requiredRoleLabel,
            'machines' => Machine::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'code', 'stage']),
            'operators' => User::query()->select('id', 'name')->orderBy('name')->get(),
            'storeMaterials' => $storeMaterials,
        ]);
    }

    private function guardUnlocked(ProductionJob $productionJob, ?Request $request = null)
    {
        /** @var User|null $user */
        $user = $request ? $request->user() : request()->user();

        if ($user && ! $user->canWorkOnStage($productionJob->stage)) {
            $required = User::requiredRoleLabelForStage($productionJob->stage);
            return back()->with('error', "Role restricted: Only {$required} or Admin can perform operations on this {$productionJob->stage} job.");
        }

        if (! $productionJob->isLocked()) {
            return null;
        }

        $message = in_array($productionJob->status, ['completed', 'cancelled'], true)
            ? 'This job is already '.$productionJob->status.' and is locked for traceability.'
            : 'This operation is locked. Complete the previous operation first.';

        return back()->with('error', $message);
    }

    public function assign(Request $request, ProductionJob $productionJob)
    {
        if ($response = $this->guardUnlocked($productionJob, $request)) {
            return $response;
        }

        $data = $request->validate([
            'machine_id' => ['nullable', 'exists:machines,id'],
            'assigned_operator_id' => ['nullable', 'exists:users,id'],
        ]);

        $productionJob->update($data);

        return back()->with('success', 'Job assignment updated.');
    }

    public function updateStatus(Request $request, ProductionJob $productionJob)
    {
        if ($response = $this->guardUnlocked($productionJob, $request)) {
            return $response;
        }

        $data = $request->validate([
            'status' => ['required', 'in:pending,in_progress,paused,completed,cancelled'],
        ]);

        $productionJob->update([
            'status' => $data['status'],
            'started_at' => $data['status'] === 'in_progress' ? ($productionJob->started_at ?? now()) : $productionJob->started_at,
            'completed_at' => $data['status'] === 'completed' ? now() : null,
        ]);

        return back()->with('success', 'Job status updated.');
    }

    public function issueBatch(Request $request, ProductionJob $productionJob, IssueChemicalBatchAction $action)
    {
        if ($response = $this->guardUnlocked($productionJob, $request)) {
            return $response;
        }

        if ($productionJob->stage !== 'STAGE_PM') {
            return back()->with('error', 'Chemical batches can only be mixed during Material Preparation (STAGE_PM).');
        }

        $data = $request->validate([
            'resin_kg' => ['required', 'numeric', 'min:0.001'],
            'resin_material_id' => ['nullable', 'exists:materials,id'],
            'styrene_pct' => ['nullable', 'numeric', 'min:0', 'max:30'],
            'cobalt_pct' => ['nullable', 'numeric', 'min:0', 'max:5'],
            'mekp_pct' => ['nullable', 'numeric', 'min:0', 'max:5'],
            'pearl_pct' => ['nullable', 'numeric', 'min:0', 'max:10'],
            'pigment_pct' => ['nullable', 'numeric', 'min:0', 'max:10'],
            'gel_time_minutes' => ['nullable', 'integer', 'min:1'],
            'items' => ['nullable', 'array'],
            'items.*.material_id' => ['required_with:items', 'exists:materials,id'],
            'items.*.ratio_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.quantity_kg' => ['nullable', 'numeric', 'min:0'],
        ]);

        $batch = $action->execute($productionJob, $data, $request->user());

        return back()->with('success', 'Chemical batch '.$batch->batch_number.' mixed ('.$batch->total_mixture_weight_kg.' kg) and auto-deducted from store.');
    }

    public function recordOutput(Request $request, ProductionJob $productionJob, RecordJobOutputAction $action)
    {
        if ($response = $this->guardUnlocked($productionJob, $request)) {
            return $response;
        }

        $data = $request->validate([
            'input_quantity_pieces' => ['required', 'integer', 'min:0'],
            'good_output_pieces' => ['required', 'integer', 'min:0'],
            'defect_pieces' => ['required', 'integer', 'min:0'],
            'status' => ['required', 'in:pending,in_progress,paused,completed,cancelled'],
            'remarks' => ['nullable', 'string'],
        ]);

        if ($data['good_output_pieces'] + $data['defect_pieces'] > $data['input_quantity_pieces']) {
            return back()->with('error', 'Good + defect pieces cannot exceed input pieces.');
        }

        $action->execute($productionJob, $data, $request->user());

        return back()->with('success', 'Job output recorded.');
    }
}
