<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Machine extends Model
{
    protected $guarded = [];

    protected $casts = [
        'purchase_date' => 'date',
        'last_serviced_at' => 'date',
        'is_active' => 'boolean',
    ];

    protected $appends = ['image_url'];

    public function getImageUrlAttribute(): ?string
    {
        return $this->image_path ? asset('storage/' . $this->image_path) : null;
    }

    public function productionJobs(): HasMany
    {
        return $this->hasMany(ProductionJob::class);
    }

    public function maintenanceLogs(): HasMany
    {
        return $this->hasMany(MachineMaintenanceLog::class)->latest('started_at');
    }

    public function sparePartLedgers(): HasMany
    {
        return $this->hasMany(SparePartLedger::class)->latest('id');
    }
}
