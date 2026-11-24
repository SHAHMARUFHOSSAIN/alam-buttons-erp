<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChemicalIssue extends Model
{
    protected $guarded = [];

    protected $casts = [
        'quantity_kg' => 'decimal:3',
        'rate_per_kg' => 'decimal:4',
        'amount' => 'decimal:2',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(ChemicalBatch::class, 'chemical_batch_id');
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }
}
