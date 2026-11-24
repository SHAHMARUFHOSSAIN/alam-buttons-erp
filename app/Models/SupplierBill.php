<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupplierBill extends Model
{
    protected $guarded = [];

    protected $casts = [
        'bill_date' => 'date',
        'due_date' => 'date',
        'posted_at' => 'datetime',
        'exchange_rate' => 'decimal:8',
        'subtotal' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'outstanding_amount' => 'decimal:2',
    ];

    public const CATEGORIES = [
        'raw_material' => 'Raw Materials (Resin / Chemicals / Pigments)',
        'spare_parts' => 'Machinery Spare Parts & Hardware',
        'packaging' => 'Packaging Materials (Boxes / Poly / Tape)',
        'utility_services' => 'Utilities & Maintenance Services',
        'office_general' => 'Office & General Supplies',
        'other' => 'Other Procurement',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SupplierBillItem::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(SupplierPaymentAllocation::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function postedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    public function recalculate(): void
    {
        $paid = (float) $this->allocations()->sum('amount_allocated');
        $total = (float) $this->total_amount;
        $outstanding = max(0, round($total - $paid, 2));

        $status = $this->status;
        if ($this->status !== 'draft' && $this->status !== 'void') {
            if ($outstanding <= 0.001) {
                $status = 'paid';
            } elseif ($paid > 0) {
                $status = 'partially_paid';
            } else {
                $status = 'posted';
            }
        }

        $this->update([
            'paid_amount' => round($paid, 2),
            'outstanding_amount' => $outstanding,
            'status' => $status,
        ]);
    }
}
