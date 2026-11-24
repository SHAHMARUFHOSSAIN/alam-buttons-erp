<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FactoryExpense extends Model
{
    protected $guarded = [];

    protected $casts = [
        'expense_date' => 'date',
        'amount' => 'decimal:2',
        'is_locked' => 'boolean',
    ];

    public const CATEGORIES = [
        'electricity' => [
            'key' => 'electricity',
            'label' => 'Electricity (DESCO / PDB / REB)',
            'group' => 'energy',
            'color' => 'amber',
        ],
        'generator_fuel' => [
            'key' => 'generator_fuel',
            'label' => 'Generator Fuel (Diesel / Oil)',
            'group' => 'energy',
            'color' => 'orange',
        ],
        'gas_utility' => [
            'key' => 'gas_utility',
            'label' => 'Gas / Boiler Utility',
            'group' => 'energy',
            'color' => 'yellow',
        ],
        'labor_wages' => [
            'key' => 'labor_wages',
            'label' => 'Factory Labor & Daily Wages',
            'group' => 'labor',
            'color' => 'blue',
        ],
        'overtime' => [
            'key' => 'overtime',
            'label' => 'Worker Overtime (OT)',
            'group' => 'labor',
            'color' => 'indigo',
        ],
        'rent' => [
            'key' => 'rent',
            'label' => 'Factory / Shed Rent',
            'group' => 'facility',
            'color' => 'purple',
        ],
        'repair_maintenance' => [
            'key' => 'repair_maintenance',
            'label' => 'Facility Repairs & Hardware',
            'group' => 'maintenance',
            'color' => 'rose',
        ],
        'transport_logistics' => [
            'key' => 'transport_logistics',
            'label' => 'Transport & Port Logistics',
            'group' => 'logistics',
            'color' => 'cyan',
        ],
        'canteen_refreshment' => [
            'key' => 'canteen_refreshment',
            'label' => 'Worker Refreshment & Canteen',
            'group' => 'welfare',
            'color' => 'emerald',
        ],
        'general_admin' => [
            'key' => 'general_admin',
            'label' => 'General Admin & Municipal Fees',
            'group' => 'admin',
            'color' => 'slate',
        ],
        'other' => [
            'key' => 'other',
            'label' => 'Other Operational Expense',
            'group' => 'other',
            'color' => 'slate',
        ],
    ];

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function scopeForDateRange(Builder $query, ?string $startDate, ?string $endDate): Builder
    {
        if ($startDate && $endDate) {
            return $query->whereBetween('expense_date', [$startDate, $endDate]);
        }
        if ($startDate) {
            return $query->where('expense_date', '>=', $startDate);
        }
        if ($endDate) {
            return $query->where('expense_date', '<=', $endDate);
        }

        return $query;
    }

    public function scopeForMonth(Builder $query, int $year, int $month): Builder
    {
        return $query->whereYear('expense_date', $year)->whereMonth('expense_date', $month);
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category]['label'] ?? ucfirst(str_replace('_', ' ', $this->category));
    }
}
