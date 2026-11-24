<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\ProductionJob;
use App\Models\ProductionOrder;
use App\Models\ProductionOrderRecipe;
use App\Models\SampleRecipe;
use App\Services\ProductionWorkflowService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ProductionOrderController extends Controller
{
    public function index(Request $request): Response
    {
        $status = (string) $request->query('status', '');
        $search = trim((string) $request->query('search', ''));
        $sort = (string) $request->query('sort', 'latest');

        $orders = ProductionOrder::query()
            ->with([
                'salesOrder:id,order_number,customer_id,delivery_due_date,status',
                'salesOrder.customer:id,company_name,buyer_code',
                'salesOrderItem:id,button_style_code,button_type,color_code,color_name,ligne,holes,finish,quantity_gg',
                'recipe.resinMaterial:id,name,code',
            ])
            ->withCount([
                'jobs',
                'jobs as completed_jobs_count' => fn ($q) => $q->where('status', 'completed'),
                'jobs as running_jobs_count' => fn ($q) => $q->where('status', 'in_progress'),
                'jobs as pm_jobs_count' => fn ($q) => $q->where('stage', 'STAGE_PM'),
                'jobs as pm_completed_count' => fn ($q) => $q->where('stage', 'STAGE_PM')->where('status', 'completed'),
                'jobs as design_jobs_count' => fn ($q) => $q->where('stage', 'STAGE_DESIGN'),
                'jobs as design_completed_count' => fn ($q) => $q->where('stage', 'STAGE_DESIGN')->where('status', 'completed'),
                'jobs as qc_jobs_count' => fn ($q) => $q->where('stage', 'STAGE_QC_PACKING'),
                'jobs as qc_completed_count' => fn ($q) => $q->where('stage', 'STAGE_QC_PACKING')->where('status', 'completed'),
            ])
            ->withSum('jobs as good_output_total', 'good_output_pieces')
            ->withSum('jobs as defect_total', 'defect_pieces')
            ->withSum('jobs as input_total', 'input_quantity_pieces')
            ->withSum('jobs as scrap_total', 'scrap_pieces')
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($q) use ($search) {
                $term = '%'.$search.'%';

                $q->where(function ($q) use ($term) {
                    $q->where('production_order_number', 'like', $term)
                        ->orWhereHas('salesOrder', fn ($q) => $q->where('order_number', 'like', $term))
                        ->orWhereHas('salesOrder.customer', fn ($q) => $q
                            ->where('company_name', 'like', $term)
                            ->orWhere('buyer_code', 'like', $term))
                        ->orWhereHas('salesOrderItem', fn ($q) => $q
                            ->where('button_style_code', 'like', $term)
                            ->orWhere('color_code', 'like', $term));
                });
            })
            ->when($sort === 'due_soon', fn ($q) => $q
                ->orderByRaw('target_completion_date IS NULL')
                ->orderBy('target_completion_date'))
            ->when($sort === 'oldest', fn ($q) => $q->oldest())
            ->when($sort === 'target_desc', fn ($q) => $q->orderByDesc('target_quantity_pieces'))
            ->when(! in_array($sort, ['due_soon', 'oldest', 'target_desc'], true), fn ($q) => $q->latest())
            ->paginate(15)
            ->withQueryString();

        $counts = ProductionOrder::query()
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $activeStatuses = ['planned', 'in_casting', 'in_machining', 'in_qc'];

        $summary = [
            'total_orders' => ProductionOrder::query()->count(),
            'active_orders' => ProductionOrder::query()->whereIn('status', $activeStatuses)->count(),
            'completed_orders' => ProductionOrder::query()->where('status', 'completed')->count(),
            'total_target_pieces' => (int) ProductionOrder::query()->sum('target_quantity_pieces'),
            'total_planned_pieces' => (int) ProductionOrder::query()->sum('planned_production_pieces'),
            'total_good_output' => (int) ProductionJob::query()->sum('good_output_pieces'),
            'total_defect_output' => (int) ProductionJob::query()->sum('defect_pieces'),
            'total_scrap_pieces' => (int) ProductionJob::query()->sum('scrap_pieces'),
            'at_risk_orders' => ProductionOrder::query()
                ->whereIn('status', $activeStatuses)
                ->whereNotNull('target_completion_date')
                ->whereDate('target_completion_date', '<', now()->toDateString())
                ->count(),
            'due_this_week' => ProductionOrder::query()
                ->whereIn('status', $activeStatuses)
                ->whereNotNull('target_completion_date')
                ->whereDate('target_completion_date', '>=', now()->toDateString())
                ->whereDate('target_completion_date', '<=', now()->addDays(7)->toDateString())
                ->count(),
        ];

        return Inertia::render('Production/Orders/Index', [
            'orders' => $orders,
            'filters' => ['status' => $status, 'search' => $search, 'sort' => $sort],
            'statuses' => ['planned', 'in_casting', 'in_machining', 'in_qc', 'completed', 'cancelled'],
            'counts' => $counts,
            'summary' => $summary,
        ]);
    }

    public function show(ProductionOrder $productionOrder, ProductionWorkflowService $workflow): Response
    {
        /** @var \App\Models\User|null $user */
        $user = request()->user();
        $canViewCosts = $user?->hasAnyRole(['Admin', 'Managing Director', 'Chief Accountant', 'Accounts Officer', 'Merchandiser', 'Marketing']) ?? false;

        $resinSelect = 'recipe.resinMaterial:id,name,code,current_stock,uom' . ($canViewCosts ? ',standard_cost' : '');

        $productionOrder->load([
            'salesOrder.customer',
            'salesOrderItem.product',
            'jobs.machine:id,name,code',
            'jobs.operator:id,name',
            'jobs.chemicalBatches.resinMaterial',
            'jobs.chemicalBatches.issues.material',
            'jobs.inspections',
            'jobs.scrapRecords',
            'lots',
            'packingOrders',
            $resinSelect,
            'recipe.items.material.category',
            'recipe.createdBy:id,name',
            'recipe.sampleRecipe.items.material',
        ]);

        $flow = collect($workflow->flowFor($productionOrder->salesOrderItem?->button_type ?? 'polyester_sheet'))
            ->keyBy('code')
            ->all();

        $previousComplete = true;
        $productionOrder->jobs->each(function (ProductionJob $job) use (&$previousComplete, $user) {
            $finished = in_array($job->status, ['completed', 'cancelled'], true);
            $canWork = $user ? $user->canWorkOnStage($job->stage) : false;
            $isNextInSequence = $previousComplete && ! $finished;

            $job->setAttribute('locked', ! $previousComplete || $finished);
            $job->setAttribute('is_sequence_ready', $isNextInSequence);
            $job->setAttribute('user_can_work', $canWork);
            $job->setAttribute('actionable', $isNextInSequence && $canWork);
            $job->setAttribute('stage_role_label', \App\Models\User::requiredRoleLabelForStage($job->stage));

            if ($job->status !== 'completed') {
                $previousComplete = false;
            }
        });

        // Find matching approved sample recipe by button style code
        $styleCode = $productionOrder->salesOrderItem?->button_style_code;
        $approvedSampleRecipe = null;
        if ($styleCode) {
            $approvedSampleRecipe = SampleRecipe::query()
                ->where('status', 'approved')
                ->whereHas('sampleRequest', fn ($q) => $q->where('style_code', $styleCode))
                ->with(['resinMaterial:id,name,code,current_stock,uom' . ($canViewCosts ? ',standard_cost' : ''), 'items.material.category', 'sampleRequest'])
                ->latest('approved_at')
                ->first();
        }

        // Active chemical store materials
        $storeMaterialColumns = ['id', 'code', 'name', 'current_stock', 'uom', 'material_category_id'];
        if ($canViewCosts) {
            $storeMaterialColumns[] = 'standard_cost';
        }

        $storeMaterials = Material::query()
            ->where('is_active', true)
            ->with('category:id,name,code')
            ->orderBy('name')
            ->get($storeMaterialColumns);

        $costAnalysis = $canViewCosts ? $productionOrder->costAnalysis() : null;

        return Inertia::render('Production/Orders/Show', [
            'order' => $productionOrder,
            'flow' => $flow,
            'nextJob' => $productionOrder->jobs->first(fn (ProductionJob $job) => $job->actionable),
            'approvedSampleRecipe' => $approvedSampleRecipe,
            'storeMaterials' => $storeMaterials,
            'canViewCosts' => $canViewCosts,
            'costAnalysis' => $costAnalysis,
            'userRoleCategory' => match(true) {
                $user?->hasAnyRole(['Admin', 'Managing Director']) => 'admin',
                $user?->hasAnyRole(['Production', 'Production Manager']) => 'production',
                $user?->hasRole('Designer') => 'designer',
                $user?->hasAnyRole(['QC Inspector', 'QC']) => 'qc',
                default => 'other',
            },
        ]);
    }

    public function saveRecipe(Request $request, ProductionOrder $productionOrder)
    {
        $data = $request->validate([
            'sample_recipe_id' => ['nullable', 'exists:sample_recipes,id'],
            'resin_material_id' => ['required', 'exists:materials,id'],
            'total_resin_kg' => ['required', 'numeric', 'min:0.001'],
            'batch_resin_kg' => ['nullable', 'numeric', 'min:0.001'],
            'planned_batches_count' => ['nullable', 'integer', 'min:1'],
            'gel_time_minutes' => ['nullable', 'integer', 'min:1'],
            'cure_time_minutes' => ['nullable', 'integer', 'min:1'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.material_id' => ['required', 'exists:materials,id'],
            'items.*.ratio_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
        ]);

        $items = $data['items'];
        unset($data['items']);

        $totalResin = (float) $data['total_resin_kg'];
        $batchResin = (float) ($data['batch_resin_kg'] ?? $totalResin);
        $data['batch_resin_kg'] = $batchResin;
        $data['planned_batches_count'] = (int) ($data['planned_batches_count'] ?? max(1, (int) ceil($totalResin / max(1, $batchResin))));
        $data['created_by'] = $request->user()->id;
        $data['status'] = 'active';

        DB::transaction(function () use ($productionOrder, $data, $items, $totalResin, $batchResin) {
            $recipe = $productionOrder->recipes()->create($data);

            foreach ($items as $item) {
                $ratio = (float) ($item['ratio_pct'] ?? 0);
                $totalQty = round($totalResin * $ratio / 100, 4);
                $batchQty = round($batchResin * $ratio / 100, 4);

                $recipe->items()->create([
                    'material_id' => $item['material_id'],
                    'ratio_pct' => $ratio,
                    'total_quantity_kg' => $totalQty,
                    'batch_quantity_kg' => $batchQty,
                    'notes' => $item['notes'] ?? null,
                ]);
            }
        });

        return back()->with('success', 'Production recipe & chemical requisition requirements saved for order '.$productionOrder->production_order_number);
    }

    public function printRecipe(ProductionOrder $productionOrder): Response
    {
        $productionOrder->load([
            'salesOrder.customer',
            'salesOrderItem.product',
            'recipe.resinMaterial.category',
            'recipe.items.material.category',
            'recipe.createdBy:id,name',
            'recipe.sampleRecipe',
            'jobs.chemicalBatches.resinMaterial',
            'jobs.chemicalBatches.issues.material',
            'jobs.operator:id,name',
        ]);

        return Inertia::render('Production/Orders/PrintRecipe', [
            'order' => $productionOrder,
        ]);
    }
}
