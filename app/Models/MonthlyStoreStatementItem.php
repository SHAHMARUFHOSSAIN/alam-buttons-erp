<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MonthlyStoreStatementItem extends Model
{
    protected $guarded = [];

    protected $casts = [
        'unit_price' => 'decimal:2',
        'prvs_stock' => 'decimal:3',
        'prvs_stock_price' => 'decimal:2',
        'new_unit_price' => 'decimal:2',
        'store_in' => 'decimal:3',
        'store_in_price' => 'decimal:2',
        'total_stock' => 'decimal:3',
        'total_stock_price' => 'decimal:2',
        'used' => 'decimal:3',
        'used_price' => 'decimal:2',
        'new_balance' => 'decimal:3',
        'balance_price' => 'decimal:2',
    ];

    public function statement(): BelongsTo
    {
        return $this->belongsTo(MonthlyStoreStatement::class, 'monthly_store_statement_id');
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }
}
