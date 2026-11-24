<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountsClearance extends Model
{
    protected $guarded = [];

    protected $casts = [
        'order_amount' => 'decimal:2',
        'customer_total_due' => 'decimal:2',
        'customer_outstanding_advance' => 'decimal:2',
        'cleared_at' => 'datetime',
    ];

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function overriddenBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'overridden_by');
    }

    public function evaluatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluated_by');
    }

    public function challans(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(DeliveryChallan::class);
    }

    public function isUsable(): bool
    {
        return in_array($this->status, ['approved', 'overridden'], true);
    }
}
