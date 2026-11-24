<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MonthlyPartsStatement extends Model
{
    protected $guarded = [];

    protected $casts = [
        'total_prvs_stock' => 'decimal:2',
        'total_store_in' => 'decimal:2',
        'total_stock' => 'decimal:2',
        'total_used' => 'decimal:2',
        'total_balance' => 'decimal:2',
        'total_prvs_stock_price' => 'decimal:2',
        'total_store_in_price' => 'decimal:2',
        'total_stock_price' => 'decimal:2',
        'total_used_price' => 'decimal:2',
        'total_balance_price' => 'decimal:2',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(MonthlyPartsStatementItem::class)->orderBy('sl_no');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function recalculateTotals(): void
    {
        $this->load('items');

        $this->total_prvs_stock = $this->items->sum('prvs_stock');
        $this->total_store_in = $this->items->sum('store_in');
        $this->total_stock = $this->items->sum('total_stock');
        $this->total_used = $this->items->sum('used');
        $this->total_balance = $this->items->sum('new_balance');

        $this->total_prvs_stock_price = $this->items->sum('prvs_stock_price');
        $this->total_store_in_price = $this->items->sum('store_in_price');
        $this->total_stock_price = $this->items->sum('total_stock_price');
        $this->total_used_price = $this->items->sum('used_price');
        $this->total_balance_price = $this->items->sum('balance_price');

        $this->save();
    }
}
