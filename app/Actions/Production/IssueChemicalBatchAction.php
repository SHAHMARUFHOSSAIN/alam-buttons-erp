<?php

namespace App\Actions\Production;

use App\Models\ChemicalBatch;
use App\Models\ChemicalIssue;
use App\Models\Material;
use App\Models\ProductionJob;
use App\Models\StockLedger;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\ChemicalRecipeCalculator;
use App\Services\DocumentNumberService;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class IssueChemicalBatchAction
{
    public function __construct(
        private ChemicalRecipeCalculator $calculator,
        private DocumentNumberService $numbers,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(ProductionJob $job, array $data, ?User $user = null): ChemicalBatch
    {
        $resin = (float) $data['resin_kg'];

        if ($resin <= 0) {
            throw new InvalidArgumentException('Resin weight must be greater than zero.');
        }

        return DB::transaction(function () use ($job, $data, $resin, $user) {
            // Check if dynamic chemical items were provided
            $hasDynamicItems = ! empty($data['items']) && is_array($data['items']);

            // Determine Resin Material
            $resinMaterial = null;
            if (! empty($data['resin_material_id'])) {
                $resinMaterial = Material::find($data['resin_material_id']);
            }
            if (! $resinMaterial) {
                $resinMaterial = Material::where('code', 'UPR')->first()
                    ?? Material::where('category_id', fn ($q) => $q->select('id')->from('material_categories')->where('code', 'RES'))->first()
                    ?? Material::first();
            }

            $legacyWeights = [
                'styrene_kg' => 0.0,
                'cobalt_kg' => 0.0,
                'mekp_kg' => 0.0,
                'pearl_kg' => 0.0,
                'pigment_kg' => 0.0,
                'total_kg' => $resin,
            ];

            $itemsToIssue = [];

            if ($hasDynamicItems) {
                $totalIngredientsKg = 0.0;
                foreach ($data['items'] as $item) {
                    $matId = (int) ($item['material_id'] ?? 0);
                    $material = Material::find($matId);
                    if (! $material) {
                        continue;
                    }

                    $qtyKg = isset($item['quantity_kg']) && (float) $item['quantity_kg'] > 0
                        ? (float) $item['quantity_kg']
                        : round($resin * (float) ($item['ratio_pct'] ?? 0) / 100, 4);

                    if ($qtyKg <= 0) {
                        continue;
                    }

                    $totalIngredientsKg += $qtyKg;
                    $itemsToIssue[] = [
                        'material' => $material,
                        'quantity_kg' => $qtyKg,
                    ];

                    // Classify into legacy columns for backward compatibility
                    $code = strtoupper($material->code);
                    $catCode = strtoupper($material->category?->code ?? '');

                    if ($code === 'STY' || str_contains($code, 'STY')) {
                        $legacyWeights['styrene_kg'] += $qtyKg;
                    } elseif ($code === 'COB' || str_contains($code, 'COB')) {
                        $legacyWeights['cobalt_kg'] += $qtyKg;
                    } elseif ($code === 'MEKP' || str_contains($code, 'MEKP')) {
                        $legacyWeights['mekp_kg'] += $qtyKg;
                    } elseif ($code === 'PRL' || $catCode === 'PEARL' || str_contains($code, 'PRL')) {
                        $legacyWeights['pearl_kg'] += $qtyKg;
                    } elseif ($code === 'PIG' || $catCode === 'PIGMENT' || str_contains($code, 'PIG')) {
                        $legacyWeights['pigment_kg'] += $qtyKg;
                    }
                }
                $legacyWeights['total_kg'] = round($resin + $totalIngredientsKg, 3);
            } else {
                $calc = $this->calculator->calculate(
                    $resin,
                    (float) ($data['styrene_pct'] ?? 8),
                    (float) ($data['cobalt_pct'] ?? 0.3),
                    (float) ($data['mekp_pct'] ?? 1.5),
                    (float) ($data['pearl_pct'] ?? 0),
                    (float) ($data['pigment_pct'] ?? 1),
                );
                $legacyWeights = $calc;

                // Legacy fallback items to issue by code
                $fallbackMap = [
                    'STY' => $calc['styrene_kg'],
                    'COB' => $calc['cobalt_kg'],
                    'MEKP' => $calc['mekp_kg'],
                    'PRL' => $calc['pearl_kg'],
                    'PIG' => $calc['pigment_kg'],
                ];
                foreach ($fallbackMap as $c => $q) {
                    if ($q > 0) {
                        $m = Material::where('code', $c)->first();
                        if ($m) {
                            $itemsToIssue[] = ['material' => $m, 'quantity_kg' => $q];
                        }
                    }
                }
            }

            $batch = ChemicalBatch::create([
                'batch_number' => $this->numbers->forChemicalBatch(),
                'production_job_id' => $job->id,
                'resin_material_id' => $resinMaterial?->id,
                'resin_kg' => $data['resin_kg'],
                'styrene_monomer_kg' => $legacyWeights['styrene_kg'],
                'cobalt_accelerator_kg' => $legacyWeights['cobalt_kg'],
                'mekp_catalyst_kg' => $legacyWeights['mekp_kg'],
                'pearl_powder_kg' => $legacyWeights['pearl_kg'],
                'color_pigment_kg' => $legacyWeights['pigment_kg'],
                'total_mixture_weight_kg' => $legacyWeights['total_kg'],
                'gel_time_minutes' => $data['gel_time_minutes'] ?? null,
                'mixed_by_user_id' => $user?->id ?? auth()->id(),
                'status' => 'mixed',
            ]);

            // Issue base resin
            if ($resinMaterial) {
                $this->recordIssueByMaterial($batch, $resinMaterial, (float) $data['resin_kg'], $user);
            }

            // Issue all chemical ingredients
            foreach ($itemsToIssue as $item) {
                $this->recordIssueByMaterial($batch, $item['material'], (float) $item['quantity_kg'], $user);
            }

            $job->update([
                'status' => 'in_progress',
                'started_at' => $job->started_at ?? now(),
            ]);

            $job->productionOrder?->update(['status' => 'in_casting']);

            return $batch->fresh(['issues.material', 'resinMaterial']);
        });
    }

    private function recordIssueByMaterial(ChemicalBatch $batch, Material $material, float $quantityKg, ?User $user): void
    {
        if ($quantityKg <= 0) {
            return;
        }

        $rate = (float) ($material->standard_cost ?? 0);
        $amount = round($quantityKg * $rate, 2);

        ChemicalIssue::create([
            'issue_number' => $this->numbers->forChemicalIssue(),
            'chemical_batch_id' => $batch->id,
            'material_id' => $material->id,
            'quantity_kg' => $quantityKg,
            'rate_per_kg' => $rate,
            'amount' => $amount,
            'issued_by' => $user?->id ?? auth()->id(),
        ]);

        $material->decrement('current_stock', $quantityKg);

        $warehouse = Warehouse::query()->where('type', 'raw_material')->first()
            ?? Warehouse::first();

        if ($warehouse) {
            StockLedger::create([
                'warehouse_id' => $warehouse->id,
                'material_id' => $material->id,
                'transaction_type' => 'issue',
                'reference_type' => 'chemical_batch',
                'reference_id' => $batch->id,
                'quantity_in' => 0,
                'quantity_out' => $quantityKg,
                'balance_after' => (float) $material->fresh()->current_stock,
                'unit_cost' => $rate,
                'notes' => 'Auto-deducted for Chemical Recipe Batch '.$batch->batch_number.' (Job #'.$batch->production_job_id.')',
                'created_by' => $user?->id ?? auth()->id(),
            ]);
        }
    }
}
