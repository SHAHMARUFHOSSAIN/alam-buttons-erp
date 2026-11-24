<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductionOrderRecipeItem extends Model
{
    protected $guarded = [];

    protected $casts = [
        'ratio_pct' => 'decimal:2',
        'total_quantity_kg' => 'decimal:4',
        'batch_quantity_kg' => 'decimal:4',
    ];

    public function recipe(): BelongsTo
    {
        return $this->belongsTo(ProductionOrderRecipe::class, 'production_order_recipe_id');
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }
}
