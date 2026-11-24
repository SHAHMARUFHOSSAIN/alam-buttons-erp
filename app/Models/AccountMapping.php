<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountMapping extends Model
{
    protected $guarded = [];

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public static function accountId(string $key): ?int
    {
        $id = static::query()->where('key', $key)->value('account_id');

        return $id ? (int) $id : null;
    }
}
