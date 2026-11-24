<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SampleRecipeItem extends Model
{
    protected $guarded = [];

    protected $casts = [
        'ratio_pct' => 'decimal:2',
        'quantity_kg' => 'decimal:4',
    ];

    public function sampleRecipe(): BelongsTo
    {
        return $this->belongsTo(SampleRecipe::class);
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }
}
