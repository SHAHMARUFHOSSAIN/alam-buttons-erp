<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\Currency;
use App\Models\ExchangeRate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CurrencyController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Accounts/Currencies', [
            'currencies' => Currency::query()
                ->withCount('exchangeRates')
                ->orderByDesc('is_base')
                ->orderBy('code')
                ->get()
                ->map(fn (Currency $currency) => [
                    'id' => $currency->id,
                    'code' => $currency->code,
                    'name' => $currency->name,
                    'symbol' => $currency->symbol,
                    'decimal_places' => $currency->decimal_places,
                    'is_base' => (bool) $currency->is_base,
                    'is_active' => (bool) $currency->is_active,
                    'latest_rate' => $currency->is_base ? 1.0 : $currency->latestRate(),
                    'rates_count' => $currency->exchange_rates_count,
                ]),
            'rates' => ExchangeRate::query()
                ->with(['currency:id,code', 'createdBy:id,name'])
                ->orderByDesc('rate_date')
                ->orderByDesc('id')
                ->limit(100)
                ->get()
                ->map(fn (ExchangeRate $rate) => [
                    'id' => $rate->id,
                    'currency_code' => $rate->currency?->code,
                    'rate_date' => $rate->rate_date?->toDateString(),
                    'rate' => (float) $rate->rate,
                    'note' => $rate->note,
                    'created_by' => $rate->createdBy?->name,
                ]),
            'baseCurrency' => Currency::base()?->code,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:10', 'unique:currencies,code'],
            'name' => ['required', 'string', 'max:100'],
            'symbol' => ['nullable', 'string', 'max:10'],
            'decimal_places' => ['nullable', 'integer', 'min:0', 'max:6'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['code'] = strtoupper($data['code']);
        $data['is_active'] = $data['is_active'] ?? true;

        Currency::create($data);

        return back()->with('success', 'Currency '.$data['code'].' added.');
    }

    public function update(Request $request, Currency $currency): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'symbol' => ['nullable', 'string', 'max:10'],
            'decimal_places' => ['nullable', 'integer', 'min:0', 'max:6'],
            'is_active' => ['required', 'boolean'],
        ]);

        $currency->update($data);

        return back()->with('success', 'Currency '.$currency->code.' updated.');
    }

    public function storeRate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'currency_id' => ['required', 'integer', 'exists:currencies,id'],
            'rate_date' => ['required', 'date'],
            'rate' => ['required', 'numeric', 'min:0.00000001'],
            'note' => ['nullable', 'string', 'max:191'],
        ]);

        $currency = Currency::query()->findOrFail($data['currency_id']);

        if ($currency->is_base) {
            return back()->with('error', 'The base currency always has a rate of 1.');
        }

        ExchangeRate::query()->updateOrCreate(
            ['currency_id' => $currency->id, 'rate_date' => $data['rate_date']],
            ['rate' => $data['rate'], 'note' => $data['note'] ?? null, 'created_by' => $request->user()?->id]
        );

        return back()->with('success', 'Exchange rate for '.$currency->code.' saved.');
    }

    public function setBase(Currency $currency): RedirectResponse
    {
        DB::transaction(function () use ($currency) {
            Currency::query()->where('is_base', true)->update(['is_base' => false]);
            $currency->update(['is_base' => true, 'is_active' => true]);

            AppSetting::query()->updateOrCreate(
                ['key' => 'base_currency'],
                ['value' => $currency->code, 'group' => 'accounting', 'type' => 'string']
            );
        });

        return back()->with('success', $currency->code.' is now the base reporting currency.');
    }

    public function destroy(Currency $currency): RedirectResponse
    {
        if ($currency->is_base) {
            return back()->with('error', 'The base currency cannot be deleted.');
        }

        if ($currency->exchangeRates()->exists()) {
            $currency->update(['is_active' => false]);

            return back()->with('success', 'Currency '.$currency->code.' deactivated (rate history kept).');
        }

        $code = $currency->code;
        $currency->delete();

        return back()->with('success', 'Currency '.$code.' deleted.');
    }
}
