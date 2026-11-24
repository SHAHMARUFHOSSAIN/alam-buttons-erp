<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\AccountMapping;
use App\Models\Currency;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ChartOfAccountController extends Controller
{
    public function index(): Response
    {
        $accounts = Account::query()
            ->with('parent:id,code,name')
            ->orderBy('code')
            ->get()
            ->map(fn (Account $account) => [
                'id' => $account->id,
                'code' => $account->code,
                'name' => $account->name,
                'type' => $account->type,
                'subtype' => $account->subtype,
                'parent_id' => $account->parent_id,
                'parent' => $account->parent?->only(['id', 'code', 'name']),
                'is_group' => (bool) $account->is_group,
                'normal_balance' => $account->normal_balance,
                'currency_code' => $account->currency_code,
                'opening_balance' => (float) $account->opening_balance,
                'opening_balance_type' => $account->opening_balance_type,
                'description' => $account->description,
                'is_active' => (bool) $account->is_active,
            ]);

        return Inertia::render('Accounts/ChartOfAccounts', [
            'accounts' => $accounts,
            'currencies' => Currency::query()->orderBy('code')->get(['code', 'name']),
            'mappings' => AccountMapping::query()
                ->with('account:id,code,name')
                ->orderBy('key')
                ->get()
                ->map(fn (AccountMapping $mapping) => [
                    'key' => $mapping->key,
                    'account_id' => $mapping->account_id,
                    'account' => $mapping->account?->only(['id', 'code', 'name']),
                ]),
            'types' => Account::TYPES,
            'stats' => [
                'total' => $accounts->count(),
                'postable' => $accounts->where('is_group', false)->count(),
                'groups' => $accounts->where('is_group', true)->count(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['created_by'] = $request->user()?->id;

        Account::create($data);

        return back()->with('success', 'Account '.$data['code'].' created.');
    }

    public function update(Request $request, Account $account): RedirectResponse
    {
        $data = $this->validated($request, $account);

        if ($account->is_group && ! $data['is_group']) {
            $hasLines = $account->journalLines()->exists();
            if ($hasLines) {
                return back()->with('error', 'A group account with journal lines cannot become a posting account.');
            }
        }

        $account->update($data);

        return back()->with('success', 'Account '.$account->code.' updated.');
    }

    public function destroy(Account $account): RedirectResponse
    {
        if ($account->children()->exists()) {
            return back()->with('error', 'Remove child accounts before deleting this group.');
        }

        if ($account->journalLines()->exists()) {
            return back()->with('error', 'This account has journal entries and cannot be deleted. Deactivate it instead.');
        }

        if (AccountMapping::query()->where('account_id', $account->id)->exists()) {
            return back()->with('error', 'This account is used by a posting rule and cannot be deleted.');
        }

        $code = $account->code;
        $account->delete();

        return back()->with('success', 'Account '.$code.' deleted.');
    }

    public function updateMapping(Request $request, string $key): RedirectResponse
    {
        $data = $request->validate([
            'account_id' => ['nullable', 'integer', 'exists:accounts,id'],
        ]);

        AccountMapping::query()->updateOrCreate(
            ['key' => $key],
            ['account_id' => $data['account_id'] ?? null]
        );

        return back()->with('success', 'Posting rule "'.$key.'" updated.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Account $account = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('accounts', 'code')->ignore($account?->id)],
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::in(Account::TYPES)],
            'subtype' => ['nullable', 'string', 'max:50'],
            'parent_id' => ['nullable', 'integer', 'exists:accounts,id'],
            'is_group' => ['required', 'boolean'],
            'normal_balance' => ['nullable', Rule::in(['debit', 'credit'])],
            'currency_code' => ['nullable', 'string', 'max:10'],
            'opening_balance' => ['nullable', 'numeric'],
            'opening_balance_type' => ['nullable', Rule::in(['debit', 'credit'])],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['required', 'boolean'],
        ]);
    }
}
