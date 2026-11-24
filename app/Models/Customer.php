<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $guarded = [];

    protected $casts = [
        'credit_limit' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function contacts(): HasMany
    {
        return $this->hasMany(CustomerContact::class);
    }

    public function marketingUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marketing_user_id');
    }

    public function salesOrders(): HasMany
    {
        return $this->hasMany(SalesOrder::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(SalesInvoice::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(CustomerPayment::class);
    }

    public function totalDue(): float
    {
        return (float) $this->invoices()
            ->whereNotIn('status', ['paid', 'cancelled'])
            ->sum('outstanding_amount');
    }

    public function oldestOverdueDays(): int
    {
        $invoice = $this->invoices()
            ->whereNotIn('status', ['paid', 'cancelled'])
            ->where('due_date', '<', now()->toDateString())
            ->orderBy('due_date')
            ->first();

        return $invoice ? (int) $invoice->due_date->diffInDays(now()) : 0;
    }
}
