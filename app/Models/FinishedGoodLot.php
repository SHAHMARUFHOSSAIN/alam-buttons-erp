<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinishedGoodLot extends Model
{
    protected $guarded = [];

    protected $casts = [
        'unit_cost_per_gross' => 'decimal:4',
    ];

    protected $appends = [
        'available_pieces',
        'total_pieces_produced_gg',
        'order_allocated_gg',
        'excess_free_stock_gg',
    ];

    public function productionOrder(): BelongsTo
    {
        return $this->belongsTo(ProductionOrder::class);
    }

    public function salesOrderItem(): BelongsTo
    {
        return $this->belongsTo(SalesOrderItem::class);
    }

    public function packingOrder(): BelongsTo
    {
        return $this->belongsTo(PackingOrder::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(FinishedGoodsLedger::class);
    }

    public function getAvailablePiecesAttribute(): int
    {
        return max(0, (int) $this->total_pieces_produced - (int) $this->order_allocated_pieces);
    }

    public function getTotalPiecesProducedGgAttribute(): float
    {
        return round((int) $this->total_pieces_produced / 1728, 4);
    }

    public function getOrderAllocatedGgAttribute(): float
    {
        return round((int) $this->order_allocated_pieces / 1728, 4);
    }

    public function getExcessFreeStockGgAttribute(): float
    {
        return round((int) $this->excess_free_stock_pieces / 1728, 4);
    }
}
