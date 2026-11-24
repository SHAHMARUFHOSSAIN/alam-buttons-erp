<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryChallanItem extends Model
{
    protected $guarded = [];

    protected $casts = [
        'quantity_gg' => 'decimal:4',
        'unit_price_per_gg' => 'decimal:2',
        'line_total' => 'decimal:2',
    ];

    public function challan(): BelongsTo
    {
        return $this->belongsTo(DeliveryChallan::class, 'delivery_challan_id');
    }

    public function salesOrderItem(): BelongsTo
    {
        return $this->belongsTo(SalesOrderItem::class);
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(FinishedGoodLot::class, 'finished_good_lot_id');
    }
}
