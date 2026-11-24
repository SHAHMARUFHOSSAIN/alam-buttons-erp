<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SampleRecipe extends Model
{
    protected $guarded = [];

    protected $casts = [
        'resin_kg' => 'decimal:3',
        'styrene_pct' => 'decimal:2',
        'cobalt_pct' => 'decimal:2',
        'mekp_pct' => 'decimal:2',
        'pearl_pct' => 'decimal:2',
        'pigment_pct' => 'decimal:2',
        'approved_at' => 'datetime',
    ];

    public function sampleRequest(): BelongsTo
    {
        return $this->belongsTo(SampleRequest::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function resinMaterial(): BelongsTo
    {
        return $this->belongsTo(Material::class, 'resin_material_id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SampleRecipeItem::class);
    }

    public function totalWeightKg(): float
    {
        $resin = (float) $this->resin_kg;
        if ($this->items()->exists()) {
            $itemsWeight = (float) $this->items()->sum('quantity_kg');
            return round($resin + $itemsWeight, 3);
        }

        $calc = app(\App\Services\ChemicalRecipeCalculator::class)->calculate(
            $resin,
            (float) $this->styrene_pct,
            (float) $this->cobalt_pct,
            (float) $this->mekp_pct,
            (float) $this->pearl_pct,
            (float) $this->pigment_pct,
        );

        return (float) $calc['total_kg'];
    }

    public function calculateTotalCost(): float
    {
        $resinRate = (float) ($this->resinMaterial?->standard_cost ?? 0);
        if ($resinRate <= 0 && $this->resin_material_id) {
            $resinRate = (float) (Material::where('id', $this->resin_material_id)->value('standard_cost') ?? 0);
        }
        $resinCost = (float) $this->resin_kg * $resinRate;

        $items = $this->relationLoaded('items') ? $this->items : $this->items()->with('material')->get();
        $itemsCost = 0.0;
        foreach ($items as $item) {
            $matCost = (float) ($item->material?->standard_cost ?? 0);
            if ($matCost <= 0 && $item->material_id) {
                $matCost = (float) (Material::where('id', $item->material_id)->value('standard_cost') ?? 0);
            }
            $itemsCost += (float) $item->quantity_kg * $matCost;
        }

        return round($resinCost + $itemsCost, 2);
    }

    public function costPerKg(): float
    {
        $totalWeight = $this->totalWeightKg();
        return $totalWeight > 0 ? round($this->calculateTotalCost() / $totalWeight, 4) : 0;
    }

    public function costFeasibility(?float $customWeightKgPerGg = null): array
    {
        $totalCost = $this->calculateTotalCost();
        $costPerKg = $this->costPerKg();
        $ligne = (float) ($this->sampleRequest?->ligne ?? 24);

        if ($customWeightKgPerGg && $customWeightKgPerGg > 0) {
            $weightPerGg = round($customWeightKgPerGg, 4);
        } elseif ($ligne > 0) {
            $weightPerGg = round(pow($ligne / 24, 2) * 1.45, 3);
        } else {
            $weightPerGg = 1.45;
        }

        $materialCostPerGg = round($costPerKg * $weightPerGg, 2);
        $targetPrice = (float) ($this->sampleRequest?->target_price_per_gg ?? 0);
        $grossMarginPerGg = round($targetPrice - $materialCostPerGg, 2);
        $marginPct = $targetPrice > 0 ? round(($grossMarginPerGg / $targetPrice) * 100, 1) : 0;

        return [
            'total_trial_cost' => $totalCost,
            'cost_per_kg' => $costPerKg,
            'ligne' => $ligne,
            'estimated_weight_kg_per_gg' => $weightPerGg,
            'material_cost_per_gg' => $materialCostPerGg,
            'target_price_per_gg' => $targetPrice,
            'gross_margin_per_gg' => $grossMarginPerGg,
            'margin_percentage' => $marginPct,
        ];
    }
}
