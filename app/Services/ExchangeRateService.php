<?php

namespace App\Services;

use App\Models\Currency;

class ExchangeRateService
{
    public function baseCode(): string
    {
        return Currency::base()?->code ?? 'BDT';
    }

    public function baseCurrency(): ?Currency
    {
        return Currency::base();
    }

    public function rateFor(string $currencyCode, ?string $date = null): float
    {
        $currency = Currency::query()->where('code', $currencyCode)->first();

        if (! $currency) {
            return 1.0;
        }

        return $currency->latestRate($date);
    }

    public function convertToBase(float $amount, string $currencyCode, ?string $date = null): float
    {
        if ($currencyCode === $this->baseCode()) {
            return round($amount, 4);
        }

        return round($amount * $this->rateFor($currencyCode, $date), 4);
    }

    public function convert(float $amount, string $from, string $to, ?string $date = null): float
    {
        if ($from === $to) {
            return round($amount, 4);
        }

        $fromRate = $this->rateFor($from, $date) ?: 1.0;
        $toRate = $this->rateFor($to, $date) ?: 1.0;

        return round($amount * ($fromRate / $toRate), 4);
    }

    /**
     * @return array<int, array{code: string, name: string, rate: float, symbol: string|null}>
     */
    public function activeCurrencies(): array
    {
        return Currency::query()
            ->where('is_active', true)
            ->orderByDesc('is_base')
            ->orderBy('code')
            ->get()
            ->map(fn (Currency $currency) => [
                'code' => $currency->code,
                'name' => $currency->name,
                'symbol' => $currency->symbol,
                'rate' => $currency->is_base ? 1.0 : $currency->latestRate(),
                'is_base' => (bool) $currency->is_base,
            ])
            ->all();
    }
}
