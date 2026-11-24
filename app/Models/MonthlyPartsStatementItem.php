<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MonthlyPartsStatementItem extends Model
{
    protected $guarded = [];

    protected $casts = [
        'unit_price' => 'decimal:2',
        'prvs_stock' => 'decimal:2',
        'prvs_stock_price' => 'decimal:2',
        'store_in' => 'decimal:2',
        'store_in_price' => 'decimal:2',
        'total_stock' => 'decimal:2',
        'total_stock_price' => 'decimal:2',
        'used' => 'decimal:2',
        'used_price' => 'decimal:2',
        'new_balance' => 'decimal:2',
        'balance_price' => 'decimal:2',
    ];

    public function statement(): BelongsTo
    {
        return $this->belongsTo(MonthlyPartsStatement::class, 'monthly_parts_statement_id');
    }

    public function sparePart(): BelongsTo
    {
        return $this->belongsTo(SparePart::class);
    }

    public function recalculateWithUnitPrice(float $price): void
    {
        $this->unit_price = round($price, 2);
        $this->prvs_stock_price = round($this->prvs_stock * $this->unit_price, 2);
        $this->store_in_price = round($this->store_in * $this->unit_price, 2);
        $this->total_stock = $this->prvs_stock + $this->store_in;
        $this->total_stock_price = round($this->total_stock * $this->unit_price, 2);
        $this->used_price = round($this->used * $this->unit_price, 2);
        $this->new_balance = $this->total_stock - $this->used;
        $this->balance_price = round($this->new_balance * $this->unit_price, 2);
        $this->save();

        if ($this->spare_part_id) {
            $part = SparePart::find($this->spare_part_id);
            if ($part) {
                $part->update(['unit_price' => $this->unit_price]);
            }
        }
    }
}
