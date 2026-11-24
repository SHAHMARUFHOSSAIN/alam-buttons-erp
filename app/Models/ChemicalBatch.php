<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChemicalBatch extends Model
{
    protected $guarded = [];

    protected $casts = [
        'resin_kg' => 'decimal:3',
        'styrene_monomer_kg' => 'decimal:3',
        'cobalt_accelerator_kg' => 'decimal:3',
        'mekp_catalyst_kg' => 'decimal:3',
        'pearl_powder_kg' => 'decimal:3',
        'color_pigment_kg' => 'decimal:3',
        'total_mixture_weight_kg' => 'decimal:3',
        'cast_weight_kg' => 'decimal:3',
    ];

    public function productionJob(): BelongsTo
    {
        return $this->belongsTo(ProductionJob::class);
    }

    public function resinMaterial(): BelongsTo
    {
        return $this->belongsTo(Material::class, 'resin_material_id');
    }

    public function mixedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mixed_by_user_id');
    }

    public function issues(): HasMany
    {
        return $this->hasMany(ChemicalIssue::class);
    }
}
