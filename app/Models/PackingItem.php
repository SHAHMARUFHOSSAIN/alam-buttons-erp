<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PackingItem extends Model
{
    protected $guarded = [];

    protected $casts = [
        'quantity_gg' => 'decimal:4',
    ];

    public function packingOrder(): BelongsTo
    {
        return $this->belongsTo(PackingOrder::class);
    }

    public function carton(): BelongsTo
    {
        return $this->belongsTo(Carton::class);
    }

    public function salesOrderItem(): BelongsTo
    {
        return $this->belongsTo(SalesOrderItem::class);
    }
}
