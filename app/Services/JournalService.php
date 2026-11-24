<?php

namespace App\Services;

use App\Models\Account;
use App\Models\AccountingPeriod;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class JournalService
{
    public function __construct(
        private ExchangeRateService $fx,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array<string, mixed>>  $lines
     */
    public function create(array $data, array $lines, ?User $user = null, bool $autoPost = true): JournalEntry
    {
        return DB::transaction(function () use ($data, $lines, $user, $autoPost) {
            $entryDate = Carbon::parse($data['entry_date'] ?? now())->toDateString();
            $currencyCode = strtoupper($data['currency_code'] ?? $this->fx->baseCode());
            $rate = $currencyCode === $this->fx->baseCode()
                ? 1.0
                : (float) ($data['exchange_rate'] ?? $this->fx->rateFor($currencyCode, $entryDate));

            if ($rate <= 0) {
                throw new RuntimeException('Exchange rate must be greater than zero.');
            }

            $period = $this->resolveOpenPeriod($entryDate);

            if ($period && ! $period->isOpen()) {
                throw new RuntimeException('Accounting period for '.$entryDate.' is locked.');
            }

            $normalized = $this->normalizeLines($lines, $currencyCode, $rate);

            if (empty($normalized)) {
                throw new RuntimeException('At least two journal lines are required.');
            }

            $totalDebit = round(array_sum(array_column($normalized, 'debit')), 4);
            $totalCredit = round(array_sum(array_column($normalized, 'credit')), 4);

            if (abs($totalDebit - $totalCredit) > 0.005) {
                throw new RuntimeException('Debit and credit totals must be equal. Debit: '.$totalDebit.', Credit: '.$totalCredit);
            }

            if ($totalDebit <= 0) {
                throw new RuntimeException('Journal total must be greater than zero.');
            }

            $this->balanceBaseAmounts($normalized, $totalDebit, $rate);

            $baseDebit = round(array_sum(array_column($normalized, 'base_debit')), 4);
            $baseCredit = round(array_sum(array_column($normalized, 'base_credit')), 4);

            $status = $autoPost ? 'posted' : 'draft';

            $entry = JournalEntry::create([
                'voucher_number' => $this->nextVoucherNumber($entryDate),
                'entry_date' => $entryDate,
                'accounting_period_id' => $period?->id,
                'type' => $data['type'] ?? 'journal',
                'reference_type' => $data['reference_type'] ?? null,
                'reference_id' => $data['reference_id'] ?? null,
                'currency_code' => $currencyCode,
                'exchange_rate' => $rate,
                'description' => $data['description'] ?? 'Journal voucher',
                'notes' => $data['notes'] ?? null,
                'status' => $status,
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
                'base_total_debit' => $baseDebit,
                'base_total_credit' => $baseCredit,
                'created_by' => $user?->id ?? auth()->id(),
                'posted_by' => $autoPost ? ($user?->id ?? auth()->id()) : null,
                'posted_at' => $autoPost ? now() : null,
            ]);

            foreach ($normalized as $line) {
                JournalLine::create([
                    'journal_entry_id' => $entry->id,
                    'account_id' => $line['account_id'],
                    'description' => $line['description'] ?? null,
                    'debit' => $line['debit'],
                    'credit' => $line['credit'],
                    'base_debit' => $line['base_debit'],
                    'base_credit' => $line['base_credit'],
                    'currency_code' => $currencyCode,
                    'exchange_rate' => $rate,
                    'party_type' => $line['party_type'] ?? null,
                    'party_id' => $line['party_id'] ?? null,
                    'cost_center' => $line['cost_center'] ?? null,
                ]);
            }

            return $entry->fresh(['lines.account']);
        });
    }

    /**
     * Post a balanced voucher from debit/credit account ids.
     *
     * @param  array<int, array<string, mixed>>  $lines
     */
    public function postSimple(string $type, string $entryDate, array $lines, string $description, array $meta = [], ?User $user = null): JournalEntry
    {
        return $this->create(array_merge($meta, [
            'entry_date' => $entryDate,
            'type' => $type,
            'description' => $description,
        ]), $lines, $user, true);
    }

    public function post(JournalEntry $entry, ?User $user = null): JournalEntry
    {
        if ($entry->status === 'posted') {
            return $entry;
        }

        if ($entry->status === 'void') {
            throw new RuntimeException('A voided voucher cannot be posted.');
        }

        $period = $entry->period ?? $this->resolveOpenPeriod($entry->entry_date->toDateString());

        if ($period && ! $period->isOpen()) {
            throw new RuntimeException('Accounting period is locked. Re-open the period first.');
        }

        $entry->update([
            'status' => 'posted',
            'posted_by' => $user?->id ?? auth()->id(),
            'posted_at' => now(),
            'accounting_period_id' => $period?->id,
        ]);

        return $entry->fresh();
    }

    public function void(JournalEntry $entry, string $reason, ?User $user = null): JournalEntry
    {
        if ($entry->status === 'void') {
            return $entry;
        }

        $entry->update([
            'status' => 'void',
            'voided_by' => $user?->id ?? auth()->id(),
            'voided_at' => now(),
            'void_reason' => $reason,
        ]);

        return $entry->fresh();
    }

    public function alreadyPosted(string $referenceType, int $referenceId): bool
    {
        return JournalEntry::query()
            ->where('reference_type', $referenceType)
            ->where('reference_id', $referenceId)
            ->where('status', 'posted')
            ->exists();
    }

    public function voidByReference(string $referenceType, int $referenceId, string $reason, ?User $user = null): void
    {
        JournalEntry::query()
            ->where('reference_type', $referenceType)
            ->where('reference_id', $referenceId)
            ->where('status', 'posted')
            ->get()
            ->each(fn (JournalEntry $entry) => $this->void($entry, $reason, $user));
    }

    public function resolveOpenPeriod(string $date): ?AccountingPeriod
    {
        return AccountingPeriod::query()
            ->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date)
            ->orderBy('start_date')
            ->first();
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     * @return array<int, array<string, mixed>>
     */
    private function normalizeLines(array $lines, string $currencyCode, float $rate): array
    {
        $normalized = [];

        foreach ($lines as $line) {
            $accountId = (int) ($line['account_id'] ?? 0);

            if (! $accountId) {
                continue;
            }

            $debit = round((float) ($line['debit'] ?? 0), 4);
            $credit = round((float) ($line['credit'] ?? 0), 4);

            if ($debit <= 0 && $credit <= 0) {
                continue;
            }

            if ($debit > 0 && $credit > 0) {
                throw new RuntimeException('A journal line cannot have both debit and credit.');
            }

            $account = Account::query()->find($accountId);

            if (! $account) {
                throw new RuntimeException('Account #'.$accountId.' not found.');
            }

            if ($account->is_group) {
                throw new RuntimeException('Account '.$account->code.' is a group and cannot be posted.');
            }

            if (! $account->is_active) {
                throw new RuntimeException('Account '.$account->code.' is inactive.');
            }

            $normalized[] = [
                'account_id' => $accountId,
                'description' => $line['description'] ?? null,
                'debit' => $debit,
                'credit' => $credit,
                'base_debit' => $debit > 0 ? round($debit * $rate, 4) : 0,
                'base_credit' => $credit > 0 ? round($credit * $rate, 4) : 0,
                'party_type' => $line['party_type'] ?? null,
                'party_id' => $line['party_id'] ?? null,
                'cost_center' => $line['cost_center'] ?? null,
            ];
        }

        if (count($normalized) < 2) {
            throw new RuntimeException('At least one debit and one credit line are required.');
        }

        $hasDebit = collect($normalized)->contains(fn ($line) => $line['debit'] > 0);
        $hasCredit = collect($normalized)->contains(fn ($line) => $line['credit'] > 0);

        if (! $hasDebit || ! $hasCredit) {
            throw new RuntimeException('A voucher must contain both a debit and a credit line.');
        }

        return $normalized;
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     */
    private function balanceBaseAmounts(array &$lines, float $totalDebit, float $rate): void
    {
        $baseDebit = array_sum(array_column($lines, 'base_debit'));
        $baseCredit = array_sum(array_column($lines, 'base_credit'));
        $diff = round($baseDebit - $baseCredit, 4);

        if (abs($diff) < 0.0001) {
            return;
        }

        $targetIndex = null;
        $largest = -1.0;

        foreach ($lines as $index => $line) {
            $amount = $line['debit'] > 0 ? $line['debit'] : $line['credit'];

            if ($amount > $largest) {
                $largest = $amount;
                $targetIndex = $index;
            }
        }

        if ($targetIndex === null) {
            return;
        }

        if ($lines[$targetIndex]['debit'] > 0) {
            $lines[$targetIndex]['base_debit'] = round($lines[$targetIndex]['base_debit'] - $diff, 4);
        } else {
            $lines[$targetIndex]['base_credit'] = round($lines[$targetIndex]['base_credit'] + $diff, 4);
        }
    }

    private function nextVoucherNumber(string $entryDate): string
    {
        $year = Carbon::parse($entryDate)->format('Y');
        $pattern = 'JV-'.$year.'-';

        $latest = JournalEntry::query()
            ->where('voucher_number', 'like', $pattern.'%')
            ->orderByDesc('id')
            ->lockForUpdate()
            ->value('voucher_number');

        $sequence = 1;

        if ($latest) {
            $sequence = (int) preg_replace('/\D/', '', substr((string) $latest, strlen($pattern))) + 1;
        }

        return $pattern.str_pad((string) $sequence, 5, '0', STR_PAD_LEFT);
    }
}
