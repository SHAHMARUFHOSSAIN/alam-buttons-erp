<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductionOrderRecipe extends Model
{
    protected $guarded = [];

    protected $casts = [
        'total_resin_kg' => 'decimal:3',
        'batch_resin_kg' => 'decimal:3',
        'planned_batches_count' => 'integer',
        'gel_time_minutes' => 'integer',
        'cure_time_minutes' => 'integer',
    ];

    public function productionOrder(): BelongsTo
    {
        return $this->belongsTo(ProductionOrder::class);
    }

    public function sampleRecipe(): BelongsTo
    {
        return $this->belongsTo(SampleRecipe::class);
    }

    public function resinMaterial(): BelongsTo
    {
        return $this->belongsTo(Material::class, 'resin_material_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ProductionOrderRecipeItem::class);
    }

    public function totalChemicalWeight(): float
    {
        $ingredientsTotal = $this->relationLoaded('items')
            ? (float) $this->items->sum('total_quantity_kg')
            : (float) $this->items()->sum('total_quantity_kg');

        return round((float) $this->total_resin_kg + $ingredientsTotal, 3);
    }

    public function calculateEstimatedCost(): float
    {
        $resinRate = (float) ($this->resinMaterial?->standard_cost ?? 0);
        if ($resinRate <= 0 && $this->resin_material_id) {
            $resinRate = (float) (Material::where('id', $this->resin_material_id)->value('standard_cost') ?? 0);
        }
        $resinCost = (float) $this->total_resin_kg * $resinRate;

        $items = $this->relationLoaded('items') ? $this->items : $this->items()->with('material')->get();
        $itemsCost = 0.0;
        foreach ($items as $item) {
            $matCost = (float) ($item->material?->standard_cost ?? 0);
            if ($matCost <= 0 && $item->material_id) {
                $matCost = (float) (Material::where('id', $item->material_id)->value('standard_cost') ?? 0);
            }
            $itemsCost += (float) $item->total_quantity_kg * $matCost;
        }

        return round($resinCost + $itemsCost, 2);
    }

    public function costPerKg(): float
    {
        $totalWeight = $this->totalChemicalWeight();
        return $totalWeight > 0 ? round($this->calculateEstimatedCost() / $totalWeight, 4) : 0;
    }

    public function costPerGg(): float
    {
        $totalCost = $this->calculateEstimatedCost();
        $orderGg = (float) ($this->productionOrder?->salesOrderItem?->quantity_gg ?? 0);
        return $orderGg > 0 ? round($totalCost / $orderGg, 2) : 0;
    }
}
