<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Customer;
use App\Models\Department;
use App\Models\JournalEntry;
use App\Models\Supplier;
use App\Services\ExchangeRateService;
use App\Services\JournalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

class JournalEntryController extends Controller
{
    public function index(Request $request): Response
    {
        $from = (string) $request->query('from', now()->startOfMonth()->toDateString());
        $to = (string) $request->query('to', now()->endOfMonth()->toDateString());
        $type = (string) $request->query('type', '');
        $status = (string) $request->query('status', '');
        $search = (string) $request->query('search', '');

        $entries = JournalEntry::query()
            ->with(['createdBy:id,name', 'period:id,name'])
            ->withCount('lines')
            ->when($type !== '', fn ($query) => $query->where('type', $type))
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($search !== '', fn ($query) => $query->where(function ($q) use ($search) {
                $q->where('voucher_number', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            }))
            ->whereDate('entry_date', '>=', $from)
            ->whereDate('entry_date', '<=', $to)
            ->orderByDesc('entry_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Accounts/Journal/Index', [
            'entries' => $entries,
            'filters' => compact('from', 'to', 'type', 'status', 'search'),
            'types' => JournalEntry::TYPES,
            'totals' => [
                'debit' => round((float) JournalEntry::query()->where('status', 'posted')->whereDate('entry_date', '>=', $from)->whereDate('entry_date', '<=', $to)->sum('base_total_debit'), 2),
                'credit' => round((float) JournalEntry::query()->where('status', 'posted')->whereDate('entry_date', '>=', $from)->whereDate('entry_date', '<=', $to)->sum('base_total_credit'), 2),
                'count' => JournalEntry::query()->whereDate('entry_date', '>=', $from)->whereDate('entry_date', '<=', $to)->count(),
            ],
        ]);
    }

    public function create(ExchangeRateService $fx): Response
    {
        return Inertia::render('Accounts/Journal/Form', $this->formData($fx));
    }

    public function store(Request $request, JournalService $journals): RedirectResponse
    {
        $data = $request->validate([
            'entry_date' => ['required', 'date'],
            'currency_code' => ['required', 'string', 'exists:currencies,code'],
            'exchange_rate' => ['nullable', 'numeric', 'min:0.00000001'],
            'type' => ['required', Rule::in(array_keys(JournalEntry::TYPES))],
            'description' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'auto_post' => ['nullable', 'boolean'],
            'lines' => ['required', 'array', 'min:2'],
            'lines.*.account_id' => ['required', 'integer', 'exists:accounts,id'],
            'lines.*.debit' => ['nullable', 'numeric', 'min:0'],
            'lines.*.credit' => ['nullable', 'numeric', 'min:0'],
            'lines.*.description' => ['nullable', 'string', 'max:255'],
            'lines.*.party_type' => ['nullable', Rule::in([Customer::class, Supplier::class])],
            'lines.*.party_id' => ['nullable', 'integer'],
            'lines.*.cost_center' => ['nullable', 'string', 'max:100'],
        ]);

        try {
            $entry = $journals->create(
                $data,
                $data['lines'],
                $request->user(),
                (bool) ($data['auto_post'] ?? true)
            );
        } catch (RuntimeException $exception) {
            return back()->withInput()->withErrors(['lines' => $exception->getMessage()])->with('error', $exception->getMessage());
        }

        return redirect()->route('journal.show', $entry)
            ->with('success', 'Journal voucher '.$entry->voucher_number.' saved.');
    }

    public function show(JournalEntry $journal): Response
    {
        $journal->load([
            'lines.account:id,code,name,type',
            'lines.party',
            'createdBy:id,name',
            'postedBy:id,name',
            'voidedBy:id,name',
            'period:id,name',
        ]);

        return Inertia::render('Accounts/Journal/Show', [
            'entry' => $journal,
            'types' => JournalEntry::TYPES,
        ]);
    }

    public function post(Request $request, JournalEntry $journal, JournalService $journals): RedirectResponse
    {
        try {
            $journals->post($journal, $request->user());
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Voucher '.$journal->voucher_number.' posted.');
    }

    public function void(Request $request, JournalEntry $journal, JournalService $journals): RedirectResponse
    {
        $data = $request->validate([
            'void_reason' => ['required', 'string', 'max:255'],
        ]);

        $journals->void($journal, $data['void_reason'], $request->user());

        return back()->with('success', 'Voucher '.$journal->voucher_number.' voided.');
    }

    public function destroy(JournalEntry $journal): RedirectResponse
    {
        if ($journal->status !== 'draft') {
            return back()->with('error', 'Only draft vouchers can be deleted. Void a posted voucher instead.');
        }

        $number = $journal->voucher_number;
        $journal->delete();

        return redirect()->route('journal.index')->with('success', 'Draft voucher '.$number.' deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(ExchangeRateService $fx): array
    {
        return [
            'accounts' => Account::query()
                ->postable()
                ->orderBy('code')
                ->get(['id', 'code', 'name', 'type', 'subtype', 'normal_balance'])
                ->map(fn (Account $account) => [
                    'id' => $account->id,
                    'code' => $account->code,
                    'name' => $account->name,
                    'type' => $account->type,
                    'subtype' => $account->subtype,
                    'label' => $account->code.' · '.$account->name,
                ]),
            'currencies' => $fx->activeCurrencies(),
            'baseCurrency' => $fx->baseCode(),
            'customers' => Customer::query()->where('is_active', true)->orderBy('company_name')->get(['id', 'company_name as name']),
            'suppliers' => Supplier::query()->where('is_active', true)->orderBy('company_name')->get(['id', 'company_name as name']),
            'departments' => Department::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'types' => JournalEntry::TYPES,
        ];
    }
}
