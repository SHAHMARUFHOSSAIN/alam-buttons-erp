<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Currency extends Model
{
    protected $guarded = [];

    protected $casts = [
        'is_base' => 'boolean',
        'is_active' => 'boolean',
        'decimal_places' => 'integer',
    ];

    public function exchangeRates(): HasMany
    {
        return $this->hasMany(ExchangeRate::class);
    }

    public static function base(): ?self
    {
        return static::query()->where('is_base', true)->first()
            ?? static::query()->orderBy('id')->first();
    }

    public function latestRate(?string $date = null): float
    {
        if ($this->is_base) {
            return 1.0;
        }

        $query = $this->exchangeRates()->orderByDesc('rate_date');

        if ($date) {
            $query->whereDate('rate_date', '<=', $date);
        }

        $rate = $query->value('rate') ?? $this->exchangeRates()->orderByDesc('rate_date')->value('rate');

        return $rate ? (float) $rate : 1.0;
    }
}
