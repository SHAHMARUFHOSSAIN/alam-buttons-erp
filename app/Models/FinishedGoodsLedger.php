<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinishedGoodsLedger extends Model
{
    protected $guarded = [];

    public function lot(): BelongsTo
    {
        return $this->belongsTo(FinishedGoodLot::class, 'finished_good_lot_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }
}
