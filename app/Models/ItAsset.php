<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ItAsset extends Model
{
    protected $guarded = [];

    protected $casts = [
        'purchase_date' => 'date',
        'warranty_expiry' => 'date',
        'issued_at' => 'datetime',
        'purchase_cost' => 'decimal:2',
    ];

    protected $appends = ['image_url'];

    public function getImageUrlAttribute(): ?string
    {
        return $this->image_path ? asset('storage/' . $this->image_path) : null;
    }

    public function logs(): HasMany
    {
        return $this->hasMany(ItAssetLog::class)->latest('action_date')->latest('id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
