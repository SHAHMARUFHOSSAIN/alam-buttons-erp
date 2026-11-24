<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductionJob extends Model
{
    protected $guarded = [];

    protected $casts = [
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function productionOrder(): BelongsTo
    {
        return $this->belongsTo(ProductionOrder::class);
    }

    public function isLocked(): bool
    {
        if (! $this->production_order_id) {
            return false;
        }

        if (in_array($this->status, ['completed', 'cancelled'], true)) {
            return true;
        }

        return static::query()
            ->where('production_order_id', $this->production_order_id)
            ->where('sequence', '<', $this->sequence)
            ->where('status', '!=', 'completed')
            ->exists();
    }

    public function isActionable(): bool
    {
        return ! $this->isLocked();
    }

    public function machine(): BelongsTo
    {
        return $this->belongsTo(Machine::class);
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_operator_id');
    }

    public function chemicalBatches(): HasMany
    {
        return $this->hasMany(ChemicalBatch::class);
    }

    public function inspections(): HasMany
    {
        return $this->hasMany(QcInspection::class);
    }

    public function scrapRecords(): HasMany
    {
        return $this->hasMany(ScrapRecord::class);
    }
}
