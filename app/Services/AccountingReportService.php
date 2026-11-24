<?php

namespace App\Services;

use App\Models\Account;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AccountingReportService
{
    /**
     * @return array<string, mixed>
     */
    public function trialBalance(string $from, string $to): array
    {
        $accounts = Account::query()
            ->where('is_group', false)
            ->where('is_active', true)
            ->orderBy('code')
            ->get();

        $before = $this->movements(null, $this->dayBefore($from));
        $period = $this->movements($from, $to);

        $rows = [];

        foreach ($accounts as $account) {
            $openingSigned = $this->openingDebitPositive($account)
                + $this->netDebit($before[$account->id] ?? null);

            $periodDebit = (float) ($period[$account->id]['debit'] ?? 0);
            $periodCredit = (float) ($period[$account->id]['credit'] ?? 0);
            $closingSigned = $openingSigned + $periodDebit - $periodCredit;

            if (abs($openingSigned) < 0.0001 && abs($periodDebit) < 0.0001 && abs($periodCredit) < 0.0001) {
                continue;
            }

            $rows[] = [
                'id' => $account->id,
                'code' => $account->code,
                'name' => $account->name,
                'type' => $account->type,
                'opening_debit' => round(max($openingSigned, 0), 2),
                'opening_credit' => round(max(-$openingSigned, 0), 2),
                'debit' => round($periodDebit, 2),
                'credit' => round($periodCredit, 2),
                'closing_debit' => round(max($closingSigned, 0), 2),
                'closing_credit' => round(max(-$closingSigned, 0), 2),
            ];
        }

        return [
            'rows' => $rows,
            'totals' => [
                'opening_debit' => round(array_sum(array_column($rows, 'opening_debit')), 2),
                'opening_credit' => round(array_sum(array_column($rows, 'opening_credit')), 2),
                'debit' => round(array_sum(array_column($rows, 'debit')), 2),
                'credit' => round(array_sum(array_column($rows, 'credit')), 2),
                'closing_debit' => round(array_sum(array_column($rows, 'closing_debit')), 2),
                'closing_credit' => round(array_sum(array_column($rows, 'closing_credit')), 2),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function ledger(int $accountId, string $from, string $to): array
    {
        $account = Account::query()->findOrFail($accountId);

        $before = $this->movements(null, $this->dayBefore($from), $accountId);
        $opening = $this->openingDebitPositive($account) + $this->netDebit($before[$accountId] ?? null);

        $lines = JournalLine::query()
            ->select('journal_lines.*', 'journal_entries.entry_date', 'journal_entries.voucher_number', 'journal_entries.description as entry_description', 'journal_entries.type as entry_type')
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->where('journal_lines.account_id', $accountId)
            ->where('journal_entries.status', 'posted')
            ->whereDate('journal_entries.entry_date', '>=', $from)
            ->whereDate('journal_entries.entry_date', '<=', $to)
            ->orderBy('journal_entries.entry_date')
            ->orderBy('journal_lines.id')
            ->get();

        $running = $opening;
        $rows = [];

        foreach ($lines as $line) {
            $running += (float) $line->base_debit - (float) $line->base_credit;

            $rows[] = [
                'id' => $line->id,
                'entry_id' => $line->journal_entry_id,
                'date' => $line->entry_date,
                'voucher_number' => $line->voucher_number,
                'entry_type' => $line->entry_type,
                'description' => $line->description ?: $line->entry_description,
                'debit' => (float) $line->base_debit,
                'credit' => (float) $line->base_credit,
                'balance' => round($running, 2),
            ];
        }

        return [
            'account' => $account,
            'opening' => round($opening, 2),
            'rows' => $rows,
            'totals' => [
                'debit' => round((float) $lines->sum('base_debit'), 2),
                'credit' => round((float) $lines->sum('base_credit'), 2),
                'closing' => round($running, 2),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function profitAndLoss(string $from, string $to): array
    {
        $accounts = Account::query()
            ->where('is_group', false)
            ->where('is_active', true)
            ->whereIn('type', ['income', 'expense'])
            ->orderBy('code')
            ->get();

        $period = $this->movements($from, $to);

        $income = [];
        $expense = [];

        foreach ($accounts as $account) {
            $debit = (float) ($period[$account->id]['debit'] ?? 0);
            $credit = (float) ($period[$account->id]['credit'] ?? 0);

            if (abs($debit) < 0.0001 && abs($credit) < 0.0001) {
                continue;
            }

            $row = [
                'id' => $account->id,
                'code' => $account->code,
                'name' => $account->name,
                'subtype' => $account->subtype,
                'debit' => round($debit, 2),
                'credit' => round($credit, 2),
            ];

            if ($account->type === 'income') {
                $row['amount'] = round($credit - $debit, 2);
                $income[] = $row;
            } else {
                $row['amount'] = round($debit - $credit, 2);
                $expense[] = $row;
            }
        }

        $totalIncome = round(array_sum(array_column($income, 'amount')), 2);
        $totalExpense = round(array_sum(array_column($expense, 'amount')), 2);

        return [
            'income' => $income,
            'expense' => $expense,
            'totals' => [
                'income' => $totalIncome,
                'expense' => $totalExpense,
                'net_profit' => round($totalIncome - $totalExpense, 2),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function balanceSheet(string $asOf): array
    {
        $accounts = Account::query()
            ->where('is_group', false)
            ->where('is_active', true)
            ->whereIn('type', ['asset', 'liability', 'equity'])
            ->orderBy('code')
            ->get();

        $movements = $this->movements(null, $asOf);

        $assets = [];
        $liabilities = [];
        $equity = [];

        foreach ($accounts as $account) {
            $debit = (float) ($movements[$account->id]['debit'] ?? 0);
            $credit = (float) ($movements[$account->id]['credit'] ?? 0);
            $signed = $this->openingDebitPositive($account) + $debit - $credit;

            $row = [
                'id' => $account->id,
                'code' => $account->code,
                'name' => $account->name,
                'subtype' => $account->subtype,
                'amount' => round(abs($signed), 2),
            ];

            if ($account->type === 'asset') {
                $row['amount'] = round($signed, 2);
                $assets[] = $row;
            } elseif ($account->type === 'liability') {
                $row['amount'] = round(-$signed, 2);
                $liabilities[] = $row;
            } else {
                $row['amount'] = round(-$signed, 2);
                $equity[] = $row;
            }
        }

        $earnings = $this->netEarnings($asOf);
        $equity[] = [
            'id' => 0,
            'code' => '3900',
            'name' => 'Current Period Earnings',
            'subtype' => 'equity',
            'amount' => $earnings,
        ];

        $totalAssets = round(array_sum(array_column($assets, 'amount')), 2);
        $totalLiabilities = round(array_sum(array_column($liabilities, 'amount')), 2);
        $totalEquity = round(array_sum(array_column($equity, 'amount')), 2);

        return [
            'assets' => $assets,
            'liabilities' => $liabilities,
            'equity' => $equity,
            'totals' => [
                'assets' => $totalAssets,
                'liabilities' => $totalLiabilities,
                'equity' => $totalEquity,
                'liabilities_equity' => round($totalLiabilities + $totalEquity, 2),
                'difference' => round($totalAssets - ($totalLiabilities + $totalEquity), 2),
            ],
        ];
    }

    public function netEarnings(string $asOf): float
    {
        $row = JournalLine::query()
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->join('accounts', 'accounts.id', '=', 'journal_lines.account_id')
            ->where('journal_entries.status', 'posted')
            ->whereDate('journal_entries.entry_date', '<=', $asOf)
            ->where('accounts.type', 'income')
            ->selectRaw('COALESCE(SUM(journal_lines.base_credit),0) as credit, COALESCE(SUM(journal_lines.base_debit),0) as debit')
            ->first();

        $income = (float) ($row->credit ?? 0) - (float) ($row->debit ?? 0);

        $row = JournalLine::query()
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->join('accounts', 'accounts.id', '=', 'journal_lines.account_id')
            ->where('journal_entries.status', 'posted')
            ->whereDate('journal_entries.entry_date', '<=', $asOf)
            ->where('accounts.type', 'expense')
            ->selectRaw('COALESCE(SUM(journal_lines.base_credit),0) as credit, COALESCE(SUM(journal_lines.base_debit),0) as debit')
            ->first();

        $expense = (float) ($row->debit ?? 0) - (float) ($row->credit ?? 0);

        return round($income - $expense, 2);
    }

    public function balanceOf(int $accountId, ?string $asOf = null): float
    {
        $account = Account::query()->find($accountId);

        if (! $account) {
            return 0.0;
        }

        $query = JournalLine::query()
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->where('journal_lines.account_id', $accountId)
            ->where('journal_entries.status', 'posted');

        if ($asOf) {
            $query->whereDate('journal_entries.entry_date', '<=', $asOf);
        }

        $row = $query->selectRaw('COALESCE(SUM(journal_lines.base_debit),0) as debit, COALESCE(SUM(journal_lines.base_credit),0) as credit')->first();

        return round($this->openingDebitPositive($account) + (float) $row->debit - (float) $row->credit, 2);
    }

    /**
     * @return array<string, mixed>
     */
    public function journalRegister(string $from, string $to, ?string $type = null): array
    {
        $entries = JournalEntry::query()
            ->with(['lines.account:id,code,name', 'createdBy:id,name'])
            ->where('status', 'posted')
            ->whereDate('entry_date', '>=', $from)
            ->whereDate('entry_date', '<=', $to)
            ->when($type, fn ($query) => $query->where('type', $type))
            ->orderBy('entry_date')
            ->orderBy('id')
            ->get();

        return [
            'entries' => $entries,
            'totals' => [
                'debit' => round((float) $entries->sum('base_total_debit'), 2),
                'credit' => round((float) $entries->sum('base_total_credit'), 2),
                'count' => $entries->count(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function partyLedger(string $partyType, int $partyId, string $from, string $to): array
    {
        $lines = JournalLine::query()
            ->select('journal_lines.*', 'journal_entries.entry_date', 'journal_entries.voucher_number', 'journal_entries.description as entry_description', 'accounts.code as account_code', 'accounts.name as account_name')
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->join('accounts', 'accounts.id', '=', 'journal_lines.account_id')
            ->where('journal_lines.party_type', $partyType)
            ->where('journal_lines.party_id', $partyId)
            ->where('journal_entries.status', 'posted')
            ->whereDate('journal_entries.entry_date', '>=', $from)
            ->whereDate('journal_entries.entry_date', '<=', $to)
            ->orderBy('journal_entries.entry_date')
            ->orderBy('journal_lines.id')
            ->get();

        $running = 0.0;
        $rows = [];

        foreach ($lines as $line) {
            $running += (float) $line->base_debit - (float) $line->base_credit;
            $rows[] = [
                'id' => $line->id,
                'date' => $line->entry_date,
                'voucher_number' => $line->voucher_number,
                'account' => $line->account_code.' · '.$line->account_name,
                'description' => $line->description ?: $line->entry_description,
                'debit' => (float) $line->base_debit,
                'credit' => (float) $line->base_credit,
                'balance' => round($running, 2),
            ];
        }

        return [
            'rows' => $rows,
            'totals' => [
                'debit' => round((float) $lines->sum('base_debit'), 2),
                'credit' => round((float) $lines->sum('base_credit'), 2),
                'closing' => round($running, 2),
            ],
        ];
    }

    /**
     * @return Collection<int, object>
     */
    private function movements(?string $from, ?string $to, ?int $accountId = null): Collection
    {
        $query = JournalLine::query()
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->where('journal_entries.status', 'posted')
            ->selectRaw('journal_lines.account_id as account_id, COALESCE(SUM(journal_lines.base_debit),0) as debit, COALESCE(SUM(journal_lines.base_credit),0) as credit')
            ->groupBy('journal_lines.account_id');

        if ($from) {
            $query->whereDate('journal_entries.entry_date', '>=', $from);
        }

        if ($to) {
            $query->whereDate('journal_entries.entry_date', '<=', $to);
        }

        if ($accountId) {
            $query->where('journal_lines.account_id', $accountId);
        }

        return $query->get()->keyBy('account_id');
    }

    private function openingDebitPositive(Account $account): float
    {
        $amount = (float) $account->opening_balance;

        return $account->opening_balance_type === 'debit' ? $amount : -$amount;
    }

    private function netDebit(?object $row): float
    {
        if (! $row) {
            return 0.0;
        }

        return (float) $row->debit - (float) $row->credit;
    }

    private function dayBefore(string $date): string
    {
        return \Illuminate\Support\Carbon::parse($date)->subDay()->toDateString();
    }
}
