<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\AccountMapping;
use App\Models\BankAccount;
use App\Models\Customer;
use App\Models\JournalEntry;
use App\Models\SalesInvoice;
use App\Services\AccountingReportService;
use App\Services\ExchangeRateService;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class AccountsDashboardController extends Controller
{
    public function __construct(
        private AccountingReportService $reports,
        private ExchangeRateService $fx,
    ) {
    }

    public function __invoke(): Response
    {
        $today = now()->toDateString();
        $monthFrom = now()->startOfMonth()->toDateString();
        $monthTo = now()->endOfMonth()->toDateString();
        $yearFrom = now()->startOfYear()->toDateString();

        $month = $this->reports->profitAndLoss($monthFrom, $monthTo);
        $year = $this->reports->profitAndLoss($yearFrom, $today);
        $balanceSheet = $this->reports->balanceSheet($today);
        $trial = $this->reports->trialBalance($monthFrom, $monthTo);

        $cash = $this->sumBalances(Account::query()->where('subtype', 'cash')->where('is_group', false)->pluck('id')->all());
        $bank = $this->sumBalances(Account::query()->where('subtype', 'bank')->where('is_group', false)->pluck('id')->all());
        $inventory = $this->sumBalances(Account::query()->where('subtype', 'inventory')->where('is_group', false)->pluck('id')->all());

        $ar = $this->mappedBalance('accounts_receivable');
        $ap = -1 * $this->mappedBalance('accounts_payable');
        $customerAdvance = -1 * $this->mappedBalance('customer_advance');
        $vatPayable = -1 * $this->mappedBalance('vat_payable');

        $trend = [];
        for ($i = 5; $i >= 0; $i--) {
            $start = now()->copy()->subMonths($i)->startOfMonth();
            $end = now()->copy()->subMonths($i)->endOfMonth();
            $pnl = $this->reports->profitAndLoss($start->toDateString(), $end->toDateString());
            $trend[] = [
                'label' => $start->format('M'),
                'income' => $pnl['totals']['income'],
                'expense' => $pnl['totals']['expense'],
                'profit' => $pnl['totals']['net_profit'],
            ];
        }

        $aging = $this->receivableAging();

        return Inertia::render('Accounts/Dashboard', [
            'baseCurrency' => $this->fx->baseCode(),
            'currencyRates' => $this->fx->activeCurrencies(),
            'stats' => [
                'cash' => $cash,
                'bank' => $bank,
                'cash_bank' => round($cash + $bank, 2),
                'receivable' => round($ar, 2),
                'payable' => round($ap, 2),
                'customer_advance' => round($customerAdvance, 2),
                'inventory' => round($inventory, 2),
                'vat_payable' => round($vatPayable, 2),
                'revenue_month' => $month['totals']['income'],
                'expense_month' => $month['totals']['expense'],
                'profit_month' => $month['totals']['net_profit'],
                'revenue_year' => $year['totals']['income'],
                'expense_year' => $year['totals']['expense'],
                'profit_year' => $year['totals']['net_profit'],
                'total_assets' => $balanceSheet['totals']['assets'],
                'total_liabilities' => $balanceSheet['totals']['liabilities'],
                'total_equity' => $balanceSheet['totals']['equity'],
                'trial_difference' => round($trial['totals']['debit'] - $trial['totals']['credit'], 2),
                'voucher_count_month' => JournalEntry::query()->whereBetween('entry_date', [$monthFrom, $monthTo])->count(),
            ],
            'trend' => $trend,
            'aging' => $aging,
            'recentEntries' => JournalEntry::query()
                ->with('createdBy:id,name')
                ->withCount('lines')
                ->latest('entry_date')
                ->latest('id')
                ->limit(8)
                ->get(),
            'topDebtors' => Customer::query()
                ->withSum(['invoices as outstanding_total' => fn ($query) => $query->whereNotIn('status', ['paid', 'cancelled', 'draft'])], 'outstanding_amount')
                ->whereHas('invoices', fn ($query) => $query->whereNotIn('status', ['paid', 'cancelled', 'draft']))
                ->orderByDesc('outstanding_total')
                ->limit(6)
                ->get(['id', 'company_name', 'buyer_code']),
            'cashBankAccounts' => BankAccount::query()
                ->with('account:id,code,name,subtype')
                ->where('is_active', true)
                ->get()
                ->map(fn (BankAccount $bank) => [
                    'id' => $bank->id,
                    'name' => $bank->name,
                    'bank_name' => $bank->bank_name,
                    'currency_code' => $bank->currency_code,
                    'account' => $bank->account?->only(['id', 'code', 'name', 'subtype']),
                    'balance' => $bank->account ? $this->reports->balanceOf($bank->account->id, $today) : 0.0,
                ]),
            'overdue' => [
                'count' => SalesInvoice::query()->whereNotIn('status', ['paid', 'cancelled', 'draft'])->whereDate('due_date', '<', $today)->count(),
                'amount' => round((float) SalesInvoice::query()->whereNotIn('status', ['paid', 'cancelled', 'draft'])->whereDate('due_date', '<', $today)->sum('outstanding_amount'), 2),
            ],
        ]);
    }

    private function sumBalances(array $accountIds): float
    {
        $total = 0.0;

        foreach ($accountIds as $id) {
            $total += $this->reports->balanceOf((int) $id);
        }

        return round($total, 2);
    }

    private function mappedBalance(string $key): float
    {
        $accountId = AccountMapping::accountId($key);

        return $accountId ? $this->reports->balanceOf($accountId) : 0.0;
    }

    /**
     * @return array<int, array{bucket: string, amount: float, count: int}>
     */
    private function receivableAging(): array
    {
        $today = Carbon::today();
        $buckets = [
            'current' => ['label' => 'Not due', 'amount' => 0.0, 'count' => 0],
            '1_30' => ['label' => '1-30 days', 'amount' => 0.0, 'count' => 0],
            '31_60' => ['label' => '31-60 days', 'amount' => 0.0, 'count' => 0],
            '61_90' => ['label' => '61-90 days', 'amount' => 0.0, 'count' => 0],
            '90_plus' => ['label' => '90+ days', 'amount' => 0.0, 'count' => 0],
        ];

        $invoices = SalesInvoice::query()
            ->whereNotIn('status', ['paid', 'cancelled', 'draft'])
            ->where('outstanding_amount', '>', 0)
            ->get(['id', 'due_date', 'outstanding_amount']);

        foreach ($invoices as $invoice) {
            $due = Carbon::parse($invoice->due_date);
            $days = $due->greaterThanOrEqualTo($today) ? 0 : (int) $due->diffInDays($today);

            $key = match (true) {
                $days <= 0 => 'current',
                $days <= 30 => '1_30',
                $days <= 60 => '31_60',
                $days <= 90 => '61_90',
                default => '90_plus',
            };

            $buckets[$key]['amount'] += (float) $invoice->outstanding_amount;
            $buckets[$key]['count']++;
        }

        return array_values(array_map(fn ($bucket) => [
            'bucket' => $bucket['label'],
            'amount' => round($bucket['amount'], 2),
            'count' => $bucket['count'],
        ], $buckets));
    }
}
