<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ProductionOrder extends Model
{
    protected $guarded = [];

    protected $casts = [
        'buffer_percentage' => 'decimal:2',
        'start_date' => 'date',
        'target_completion_date' => 'date',
    ];

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class);
    }

    public function salesOrderItem(): BelongsTo
    {
        return $this->belongsTo(SalesOrderItem::class);
    }

    public function jobs(): HasMany
    {
        return $this->hasMany(ProductionJob::class)->orderBy('sequence');
    }

    public function lots(): HasMany
    {
        return $this->hasMany(FinishedGoodLot::class);
    }

    public function packingOrders(): HasMany
    {
        return $this->hasMany(PackingOrder::class);
    }

    public function recipe(): HasOne
    {
        return $this->hasOne(ProductionOrderRecipe::class)->latestOfMany();
    }

    public function recipes(): HasMany
    {
        return $this->hasMany(ProductionOrderRecipe::class);
    }

    public function actualChemicalCost(): float
    {
        return (float) ChemicalIssue::whereHas('batch.productionJob', function ($q) {
            $q->where('production_order_id', $this->id);
        })->sum('amount');
    }

    public function costAnalysis(): array
    {
        $budgetedCost = $this->recipe ? $this->recipe->calculateEstimatedCost() : 0.0;
        $actualCost = $this->actualChemicalCost();
        $variance = round($budgetedCost - $actualCost, 2);

        $orderGg = (float) ($this->salesOrderItem?->quantity_gg ?? 0);
        $unitPricePerGg = (float) ($this->salesOrderItem?->unit_price_per_gg ?? 0);
        $totalRevenue = (float) ($this->salesOrderItem?->line_total ?? ($orderGg * $unitPricePerGg));

        $budgetedCostPerGg = $orderGg > 0 ? round($budgetedCost / $orderGg, 2) : 0;
        $actualCostPerGg = $orderGg > 0 ? round($actualCost / $orderGg, 2) : 0;

        $estimatedGrossProfit = round($totalRevenue - $budgetedCost, 2);
        $actualGrossProfit = round($totalRevenue - $actualCost, 2);

        $estimatedMarginPct = $totalRevenue > 0 ? round(($estimatedGrossProfit / $totalRevenue) * 100, 1) : 0;
        $actualMarginPct = $totalRevenue > 0 ? round(($actualGrossProfit / $totalRevenue) * 100, 1) : 0;

        return [
            'budgeted_chemical_cost' => $budgetedCost,
            'actual_chemical_cost' => $actualCost,
            'variance_cost' => $variance,
            'is_under_budget' => $variance >= 0,
            'order_quantity_gg' => $orderGg,
            'unit_price_per_gg' => $unitPricePerGg,
            'total_revenue' => $totalRevenue,
            'budgeted_cost_per_gg' => $budgetedCostPerGg,
            'actual_cost_per_gg' => $actualCostPerGg,
            'estimated_gross_profit' => $estimatedGrossProfit,
            'actual_gross_profit' => $actualGrossProfit,
            'estimated_margin_pct' => $estimatedMarginPct,
            'actual_margin_pct' => $actualMarginPct,
        ];
    }
}
