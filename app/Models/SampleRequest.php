<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class SampleRequest extends Model
{
    protected $guarded = [];

    protected $appends = ['image_url'];

    protected $casts = [
        'ligne' => 'decimal:2',
        'target_price_per_gg' => 'decimal:2',
        'due_date' => 'date',
        'stage_updated_at' => 'datetime',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function stageUpdatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'stage_updated_by');
    }

    public function recipes(): HasMany
    {
        return $this->hasMany(SampleRecipe::class);
    }

    public function getImageUrlAttribute(): ?string
    {
        if (! $this->image_path) {
            return null;
        }

        if (str_starts_with($this->image_path, 'http://') || str_starts_with($this->image_path, 'https://')) {
            return $this->image_path;
        }

        $cleanPath = ltrim(str_replace('public/', '', $this->image_path), '/');

        return '/storage/'.$cleanPath;
    }
}
