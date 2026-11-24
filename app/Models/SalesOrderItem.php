<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class SalesOrderItem extends Model
{
    protected $guarded = [];

    protected $casts = [
        'ligne' => 'decimal:2',
        'quantity_gg' => 'decimal:4',
        'unit_price_per_gg' => 'decimal:2',
        'line_total' => 'decimal:2',
        'delivered_gg' => 'decimal:4',
    ];

    protected $appends = ['quantity_gross', 'quantity_pieces', 'remaining_gg', 'image_url'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class, 'sales_order_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function sampleRequest(): BelongsTo
    {
        return $this->belongsTo(SampleRequest::class);
    }

    public function productionOrders(): HasMany
    {
        return $this->hasMany(ProductionOrder::class);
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

    public function getQuantityGrossAttribute(): float
    {
        return round((float) $this->quantity_gg * 12, 2);
    }

    public function getQuantityPiecesAttribute(): int
    {
        return (int) round((float) $this->quantity_gg * 1728);
    }

    public function getRemainingGgAttribute(): float
    {
        return round(max(0, (float) $this->quantity_gg - (float) $this->delivered_gg), 4);
    }
}
