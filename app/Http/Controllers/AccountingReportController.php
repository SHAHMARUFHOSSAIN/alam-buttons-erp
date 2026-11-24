<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\AccountingPeriod;
use App\Models\Customer;
use App\Models\JournalEntry;
use App\Models\Supplier;
use App\Services\AccountingReportService;
use App\Services\ExchangeRateService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AccountingReportController extends Controller
{
    public function __construct(private AccountingReportService $reports)
    {
    }

    public function index(): Response
    {
        $asOf = now()->toDateString();
        $from = now()->startOfMonth()->toDateString();
        $to = now()->endOfMonth()->toDateString();

        return Inertia::render('Accounts/Reports/Index', [
            'snapshot' => [
                'trial_balance' => $this->reports->trialBalance($from, $to)['totals'],
                'profit_loss' => $this->reports->profitAndLoss($from, $to)['totals'],
                'balance_sheet' => $this->reports->balanceSheet($asOf)['totals'],
            ],
            'range' => ['from' => $from, 'to' => $to, 'as_of' => $asOf],
            'accounts' => Account::query()->postable()->orderBy('code')->get(['id', 'code', 'name']),
            'customers' => Customer::query()->where('is_active', true)->orderBy('company_name')->get(['id', 'company_name as name']),
            'suppliers' => Supplier::query()->where('is_active', true)->orderBy('company_name')->get(['id', 'company_name as name']),
        ]);
    }

    public function trialBalance(Request $request): Response
    {
        [$from, $to] = $this->range($request);

        return Inertia::render('Accounts/Reports/TrialBalance', [
            'report' => $this->reports->trialBalance($from, $to),
            'range' => compact('from', 'to'),
            'baseCurrency' => app(ExchangeRateService::class)->baseCode(),
        ]);
    }

    public function ledger(Request $request): Response
    {
        [$from, $to] = $this->range($request);
        $accountId = $request->integer('account_id');

        $report = $accountId ? $this->reports->ledger($accountId, $from, $to) : null;

        return Inertia::render('Accounts/Reports/Ledger', [
            'report' => $report,
            'accounts' => Account::query()->postable()->orderBy('code')->get(['id', 'code', 'name']),
            'selectedAccount' => $accountId,
            'range' => compact('from', 'to'),
            'baseCurrency' => app(ExchangeRateService::class)->baseCode(),
        ]);
    }

    public function profitLoss(Request $request): Response
    {
        [$from, $to] = $this->range($request);

        return Inertia::render('Accounts/Reports/ProfitLoss', [
            'report' => $this->reports->profitAndLoss($from, $to),
            'range' => compact('from', 'to'),
            'baseCurrency' => app(ExchangeRateService::class)->baseCode(),
        ]);
    }

    public function balanceSheet(Request $request): Response
    {
        $asOf = (string) $request->query('as_of', now()->toDateString());

        return Inertia::render('Accounts/Reports/BalanceSheet', [
            'report' => $this->reports->balanceSheet($asOf),
            'asOf' => $asOf,
            'baseCurrency' => app(ExchangeRateService::class)->baseCode(),
        ]);
    }

    public function journalRegister(Request $request): Response
    {
        [$from, $to] = $this->range($request);
        $type = (string) $request->query('type', '');

        return Inertia::render('Accounts/Reports/JournalRegister', [
            'report' => $this->reports->journalRegister($from, $to, $type ?: null),
            'range' => compact('from', 'to'),
            'type' => $type,
            'types' => JournalEntry::TYPES,
            'baseCurrency' => app(ExchangeRateService::class)->baseCode(),
        ]);
    }

    public function partyLedger(Request $request): Response
    {
        [$from, $to] = $this->range($request);
        $partyType = (string) $request->query('party_type', Customer::class);
        $partyId = $request->integer('party_id');

        $report = null;
        if ($partyId > 0 && in_array($partyType, [Customer::class, Supplier::class], true)) {
            $report = $this->reports->partyLedger($partyType, $partyId, $from, $to);
        }

        return Inertia::render('Accounts/Reports/PartyLedger', [
            'report' => $report,
            'customers' => Customer::query()->where('is_active', true)->orderBy('company_name')->get(['id', 'company_name as name']),
            'suppliers' => Supplier::query()->where('is_active', true)->orderBy('company_name')->get(['id', 'company_name as name']),
            'selected' => ['party_type' => $partyType, 'party_id' => $partyId],
            'range' => compact('from', 'to'),
            'baseCurrency' => app(ExchangeRateService::class)->baseCode(),
        ]);
    }

    public function periods(): Response
    {
        return Inertia::render('Accounts/Periods', [
            'periods' => AccountingPeriod::query()
                ->with('fiscalYear:id,name,start_date,end_date,status,is_current')
                ->orderBy('start_date')
                ->get()
                ->map(fn (AccountingPeriod $period) => [
                    'id' => $period->id,
                    'name' => $period->name,
                    'start_date' => $period->start_date?->toDateString(),
                    'end_date' => $period->end_date?->toDateString(),
                    'status' => $period->status,
                    'locked_at' => $period->locked_at?->toDateTimeString(),
                    'fiscal_year' => $period->fiscalYear?->name,
                ]),
        ]);
    }

    public function togglePeriod(AccountingPeriod $period, Request $request): \Illuminate\Http\RedirectResponse
    {
        $period->update([
            'status' => $period->status === 'open' ? 'locked' : 'open',
            'locked_at' => $period->status === 'open' ? now() : null,
            'locked_by' => $period->status === 'open' ? $request->user()?->id : null,
        ]);

        return back()->with('success', 'Period '.$period->name.' '.($period->status === 'open' ? 'reopened' : 'locked').'.');
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function range(Request $request): array
    {
        return [
            (string) $request->query('from', now()->startOfMonth()->toDateString()),
            (string) $request->query('to', now()->endOfMonth()->toDateString()),
        ];
    }
}
