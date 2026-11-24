<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Material extends Model
{
    protected $guarded = [];

    protected $casts = [
        'standard_cost' => 'decimal:4',
        'current_stock' => 'decimal:3',
        'reorder_level' => 'decimal:3',
        'is_active' => 'boolean',
    ];

    protected $appends = ['unit_of_measure'];

    public function getUnitOfMeasureAttribute(): ?string
    {
        return $this->attributes['uom'] ?? null;
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(MaterialCategory::class, 'material_category_id');
    }

    public function isBelowReorder(): bool
    {
        return (float) $this->current_stock < (float) $this->reorder_level;
    }

    public function stockLedgers(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(StockLedger::class)->latest();
    }
}
