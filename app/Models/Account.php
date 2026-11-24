<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Account extends Model
{
    protected $guarded = [];

    protected $casts = [
        'is_group' => 'boolean',
        'is_active' => 'boolean',
        'opening_balance' => 'decimal:4',
    ];

    public const TYPES = ['asset', 'liability', 'equity', 'income', 'expense'];

    protected static function booted(): void
    {
        static::saving(function (Account $account) {
            if (empty($account->normal_balance)) {
                $account->normal_balance = in_array($account->type, ['asset', 'expense'], true)
                    ? 'debit'
                    : 'credit';
            }
        });
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Account::class, 'parent_id')->orderBy('code');
    }

    public function journalLines(): HasMany
    {
        return $this->hasMany(JournalLine::class);
    }

    public function scopePostable(Builder $query): Builder
    {
        return $query->where('is_group', false)->where('is_active', true);
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    public function movement(?string $from = null, ?string $to = null): object
    {
        $query = JournalLine::query()
            ->where('journal_lines.account_id', $this->id)
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->where('journal_entries.status', 'posted');

        if ($from) {
            $query->whereDate('journal_entries.entry_date', '>=', $from);
        }

        if ($to) {
            $query->whereDate('journal_entries.entry_date', '<=', $to);
        }

        $row = $query->selectRaw('COALESCE(SUM(journal_lines.base_debit),0) as total_debit, COALESCE(SUM(journal_lines.base_credit),0) as total_credit')
            ->first();

        return (object) [
            'debit' => (float) ($row->total_debit ?? 0),
            'credit' => (float) ($row->total_credit ?? 0),
        ];
    }

    public function signedMovement(?string $from = null, ?string $to = null): float
    {
        $movement = $this->movement($from, $to);

        return $this->normal_balance === 'debit'
            ? $movement->debit - $movement->credit
            : $movement->credit - $movement->debit;
    }

    public function openingSigned(): float
    {
        $amount = (float) $this->opening_balance;

        if ($amount === 0.0) {
            return 0.0;
        }

        return $this->opening_balance_type === 'debit' ? $amount : -$amount;
    }
}
