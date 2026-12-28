<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Material;
use App\Models\SalesOrderItem;
use App\Models\SampleRecipe;
use App\Models\SampleRequest;
use App\Services\DocumentNumberService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class SampleRequestController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Commercial/Samples/Index', [
            'samples' => SampleRequest::query()
                ->with(['customer:id,company_name,buyer_code', 'stageUpdatedBy:id,name'])
                ->withCount('recipes')
                ->latest()
                ->paginate(15),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Commercial/Samples/Form', [
            'customers' => Customer::query()->where('is_active', true)->orderBy('company_name')->get(['id', 'company_name', 'buyer_code']),
        ]);
    }

    public function store(Request $request, DocumentNumberService $numbers)
    {
        $data = $this->validateSample($request);

        unset($data['image'], $data['remove_image']);

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('samples', 'public');
        }

        $data['sample_number'] = $numbers->forSample();
        $data['requested_by'] = $request->user()->id;

        SampleRequest::create($data);

        return redirect()->route('samples.index')->with('success', 'Sample request created.');
    }

    public function edit(SampleRequest $sample): Response
    {
        return Inertia::render('Commercial/Samples/Form', [
            'sample' => $sample,
            'customers' => Customer::query()->where('is_active', true)->orderBy('company_name')->get(['id', 'company_name', 'buyer_code']),
        ]);
    }

    public function update(Request $request, SampleRequest $sample)
    {
        $data = $this->validateSample($request);
        $removeImage = (bool) ($data['remove_image'] ?? false);

        unset($data['image'], $data['remove_image']);

        if ($request->hasFile('image')) {
            if ($sample->image_path) {
                Storage::disk('public')->delete($sample->image_path);
            }
            $data['image_path'] = $request->file('image')->store('samples', 'public');
        } elseif ($removeImage && $sample->image_path) {
            Storage::disk('public')->delete($sample->image_path);
            $data['image_path'] = null;
        }

        $sample->update($data);

        return redirect()->route('samples.show', $sample)->with('success', "Sample {$sample->sample_number} updated.");
    }

    public function destroy(SampleRequest $sample)
    {
        if (SalesOrderItem::query()->where('sample_request_id', $sample->id)->exists()) {
            return back()->with('error', 'Cannot delete a sample already linked to sales orders.');
        }

        DB::transaction(function () use ($sample) {
            if ($sample->image_path) {
                Storage::disk('public')->delete($sample->image_path);
            }
            foreach ($sample->recipes()->get() as $recipe) {
                $recipe->items()->delete();
                $recipe->delete();
            }
            $sample->delete();
        });

        return redirect()->route('samples.index')->with('success', "Sample {$sample->sample_number} deleted.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateSample(Request $request): array
    {
        return $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'style_code' => ['required', 'string', 'max:100'],
            'button_type' => ['required', 'string'],
            'ligne' => ['required', 'numeric', 'min:1'],
            'holes' => ['required', 'string'],
            'color_name' => ['nullable', 'string', 'max:100'],
            'finish' => ['required', 'string'],
            'requested_quantity_pieces' => ['required', 'integer', 'min:1'],
            'target_price_per_gg' => ['required', 'numeric', 'min:0'],
            'due_date' => ['nullable', 'date'],
            'remarks' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_image' => ['nullable', 'boolean'],
        ]);
    }

    public function show(SampleRequest $sample): Response
    {
        /** @var \App\Models\User|null $user */
        $user = request()->user();
        $canViewCosts = $user?->hasAnyRole(['Admin', 'Managing Director', 'Chief Accountant', 'Accounts Officer', 'Merchandiser', 'Marketing']) ?? false;

        $sample->load([
            'customer',
            'requestedBy:id,name',
            'stageUpdatedBy:id,name',
            'recipes.approvedBy:id,name',
            'recipes.resinMaterial:id,name,code,current_stock,uom' . ($canViewCosts ? ',standard_cost' : ''),
            'recipes.items.material.category',
        ]);

        if ($canViewCosts) {
            $sample->recipes->each(function ($recipe) {
                $recipe->setAttribute('feasibility', $recipe->costFeasibility());
            });
        }

        $materialColumns = ['id', 'code', 'name', 'current_stock', 'uom', 'material_category_id'];
        if ($canViewCosts) {
            $materialColumns[] = 'standard_cost';
        }

        $availableMaterials = Material::query()
            ->where('is_active', true)
            ->with('category:id,name,code')
            ->orderBy('name')
            ->get($materialColumns);

        return Inertia::render('Commercial/Samples/Show', [
            'sample' => $sample,
            'availableMaterials' => $availableMaterials,
            'canViewCosts' => $canViewCosts,
        ]);
    }

    public function updateStatus(Request $request, SampleRequest $sample)
    {
        /** @var \App\Models\User $user */
        $user = $request->user();
        $isAdmin = $user->hasAnyRole(['Admin', 'Managing Director']);
        $isProduction = $user->hasAnyRole(['Production', 'Production Manager']);
        $isMarketing = $user->hasAnyRole(['Marketing', 'Merchandiser']);

        $productionStages = ['pending', 'lab_in_progress', 'in_casting', 'in_machining', 'in_polishing', 'sample_ready'];
        $buyerDecisionStages = ['approved', 'rejected', 'converted'];

        $data = $request->validate([
            'status' => [
                'required',
                'in:' . implode(',', array_merge($productionStages, $buyerDecisionStages)),
            ],
            'process_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $newStatus = $data['status'];

        if (! $isAdmin) {
            // Production team can ONLY update manufacturing stages 1-6
            if ($isProduction && ! $isMarketing && ! in_array($newStatus, $productionStages, true)) {
                abort(403, 'Production team cannot update buyer decision status (Approved/Rejected/Converted). Only the Marketing team can record buyer decisions.');
            }

            // Marketing team can ONLY update buyer decision stage 7
            if ($isMarketing && ! $isProduction && ! in_array($newStatus, $buyerDecisionStages, true)) {
                abort(403, 'Marketing team cannot change factory manufacturing stages (1 to 6). Only the Production team can update manufacturing stages.');
            }

            // Other users without production/marketing/admin cannot update
            if (! $isProduction && ! $isMarketing) {
                abort(403, 'You do not have permission to update sample stage or status.');
            }
        }

        $sample->update([
            'status' => $newStatus,
            'process_notes' => $data['process_notes'] ?? $sample->process_notes,
            'stage_updated_at' => now(),
            'stage_updated_by' => $user->id,
        ]);

        $statusLabel = ucwords(str_replace('_', ' ', $newStatus));

        return back()->with('success', "Sample {$sample->sample_number} status updated to '{$statusLabel}'.");
    }

    public function storeRecipe(Request $request, SampleRequest $sample)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'resin_material_id' => ['nullable', 'exists:materials,id'],
            'resin_kg' => ['required', 'numeric', 'min:0.001'],
            'styrene_pct' => ['nullable', 'numeric', 'min:0', 'max:30'],
            'cobalt_pct' => ['nullable', 'numeric', 'min:0', 'max:5'],
            'mekp_pct' => ['nullable', 'numeric', 'min:0', 'max:5'],
            'pearl_pct' => ['nullable', 'numeric', 'min:0', 'max:10'],
            'pigment_pct' => ['nullable', 'numeric', 'min:0', 'max:10'],
            'gel_time_minutes' => ['nullable', 'integer', 'min:1'],
            'cure_time_minutes' => ['nullable', 'integer', 'min:1'],
            'remarks' => ['nullable', 'string'],
            'items' => ['nullable', 'array'],
            'items.*.material_id' => ['required_with:items', 'exists:materials,id'],
            'items.*.ratio_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.quantity_kg' => ['nullable', 'numeric', 'min:0'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
        ]);

        $items = $data['items'] ?? [];
        unset($data['items']);

        $data['recipe_code'] = app(DocumentNumberService::class)->forRecipe();
        $data['sample_request_id'] = $sample->id;
        $data['button_type'] = $sample->button_type;
        $data['status'] = 'pending_approval';

        $resin = (float) $data['resin_kg'];

        // If items are provided, calculate legacy ratio fallbacks if not filled
        if (! empty($items)) {
            $styrene = 0.0;
            $cobalt = 0.0;
            $mekp = 0.0;
            $pearl = 0.0;
            $pigment = 0.0;

            foreach ($items as $it) {
                $m = Material::find($it['material_id'] ?? 0);
                if (! $m) continue;
                $ratio = (float) ($it['ratio_pct'] ?? 0);
                $code = strtoupper($m->code);
                $catCode = strtoupper($m->category?->code ?? '');

                if ($code === 'STY' || str_contains($code, 'STY')) $styrene += $ratio;
                elseif ($code === 'COB' || str_contains($code, 'COB')) $cobalt += $ratio;
                elseif ($code === 'MEKP' || str_contains($code, 'MEKP')) $mekp += $ratio;
                elseif ($code === 'PRL' || $catCode === 'PEARL' || str_contains($code, 'PRL')) $pearl += $ratio;
                elseif ($code === 'PIG' || $catCode === 'PIGMENT' || str_contains($code, 'PIG')) $pigment += $ratio;
            }

            $data['styrene_pct'] = $data['styrene_pct'] ?? $styrene;
            $data['cobalt_pct'] = $data['cobalt_pct'] ?? $cobalt;
            $data['mekp_pct'] = $data['mekp_pct'] ?? $mekp;
            $data['pearl_pct'] = $data['pearl_pct'] ?? $pearl;
            $data['pigment_pct'] = $data['pigment_pct'] ?? $pigment;
        } else {
            $data['styrene_pct'] = $data['styrene_pct'] ?? 8.00;
            $data['cobalt_pct'] = $data['cobalt_pct'] ?? 0.30;
            $data['mekp_pct'] = $data['mekp_pct'] ?? 1.50;
            $data['pearl_pct'] = $data['pearl_pct'] ?? 0.00;
            $data['pigment_pct'] = $data['pigment_pct'] ?? 1.00;
        }

        $recipe = DB::transaction(function () use ($data, $items, $sample, $resin) {
            $recipe = SampleRecipe::create($data);

            if (! empty($items)) {
                foreach ($items as $it) {
                    $ratio = (float) ($it['ratio_pct'] ?? 0);
                    $qty = isset($it['quantity_kg']) && (float) $it['quantity_kg'] > 0
                        ? (float) $it['quantity_kg']
                        : round($resin * $ratio / 100, 4);

                    $recipe->items()->create([
                        'material_id' => $it['material_id'],
                        'ratio_pct' => $ratio,
                        'quantity_kg' => $qty,
                        'notes' => $it['notes'] ?? null,
                    ]);
                }
            } else {
                // Auto create items for legacy values so items relationship is always complete
                $stdMap = [
                    'STY' => (float) $recipe->styrene_pct,
                    'COB' => (float) $recipe->cobalt_pct,
                    'MEKP' => (float) $recipe->mekp_pct,
                    'PRL' => (float) $recipe->pearl_pct,
                    'PIG' => (float) $recipe->pigment_pct,
                ];
                foreach ($stdMap as $code => $ratio) {
                    if ($ratio > 0) {
                        $mat = Material::where('code', $code)->first();
                        if ($mat) {
                            $recipe->items()->create([
                                'material_id' => $mat->id,
                                'ratio_pct' => $ratio,
                                'quantity_kg' => round($resin * $ratio / 100, 4),
                            ]);
                        }
                    }
                }
            }

            $sample->update(['status' => 'lab_in_progress']);

            return $recipe;
        });

        return back()->with('success', 'Lab recipe '.$recipe->recipe_code.' formulated & submitted for approval.');
    }

    public function approveRecipe(Request $request, SampleRecipe $recipe)
    {
        $recipe->update([
            'status' => 'approved',
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        $recipe->sampleRequest?->update(['status' => 'approved']);

        return back()->with('success', 'Recipe approved.');
    }

    public function printRecipe(SampleRecipe $recipe): Response
    {
        $recipe->load([
            'sampleRequest.customer',
            'sampleRequest.requestedBy:id,name',
            'approvedBy:id,name',
            'resinMaterial.category',
            'items.material.category',
        ]);

        return Inertia::render('Commercial/Samples/PrintRecipe', [
            'recipe' => $recipe,
        ]);
    }
}
