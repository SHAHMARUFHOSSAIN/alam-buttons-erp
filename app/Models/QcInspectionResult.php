<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QcInspectionResult extends Model
{
    protected $guarded = [];

    public function inspection(): BelongsTo
    {
        return $this->belongsTo(QcInspection::class, 'qc_inspection_id');
    }

    public function defectCode(): BelongsTo
    {
        return $this->belongsTo(QcDefectCode::class, 'qc_defect_code_id');
    }
}
