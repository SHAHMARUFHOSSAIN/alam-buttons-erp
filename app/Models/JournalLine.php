<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class JournalLine extends Model
{
    protected $guarded = [];

    protected $casts = [
        'debit' => 'decimal:4',
        'credit' => 'decimal:4',
        'base_debit' => 'decimal:4',
        'base_credit' => 'decimal:4',
        'exchange_rate' => 'decimal:8',
    ];

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function party(): MorphTo
    {
        return $this->morphTo();
    }
}
