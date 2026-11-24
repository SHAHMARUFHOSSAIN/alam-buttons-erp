<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Carton extends Model
{
    protected $guarded = [];

    protected $casts = [
        'gross_weight_kg' => 'decimal:3',
    ];

    public function packingOrder(): BelongsTo
    {
        return $this->belongsTo(PackingOrder::class);
    }

    public function productionOrder(): BelongsTo
    {
        return $this->belongsTo(ProductionOrder::class);
    }

    public function salesOrderItem(): BelongsTo
    {
        return $this->belongsTo(SalesOrderItem::class);
    }
}
