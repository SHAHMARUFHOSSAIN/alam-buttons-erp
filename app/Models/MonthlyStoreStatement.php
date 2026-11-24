<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MonthlyStoreStatement extends Model
{
    protected $guarded = [];

    protected $casts = [
        'total_prvs_stock_price' => 'decimal:2',
        'total_store_in_price' => 'decimal:2',
        'total_stock_price' => 'decimal:2',
        'total_used_price' => 'decimal:2',
        'total_balance_price' => 'decimal:2',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(MonthlyStoreStatementItem::class)->orderBy('sl_no');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
