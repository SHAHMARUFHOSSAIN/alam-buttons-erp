<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $guarded = [];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function managedWarehouse(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Warehouse::class, 'manager_id');
    }

    public function productionJobs(): HasMany
    {
        return $this->hasMany(ProductionJob::class, 'assigned_operator_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(ErpNotification::class);
    }

    public function unreadNotifications(): HasMany
    {
        return $this->hasMany(ErpNotification::class)->whereNull('read_at');
    }

    public function canWorkOnStage(string $stage): bool
    {
        if ($this->hasAnyRole(['Admin', 'Managing Director'])) {
            return true;
        }

        return match ($stage) {
            'STAGE_PM' => $this->hasAnyRole(['Production', 'Production Manager']),
            'STAGE_DESIGN' => $this->hasAnyRole(['Designer']),
            'STAGE_QC_PACKING' => $this->hasAnyRole(['QC Inspector', 'QC']),
            default => false,
        };
    }

    public static function requiredRoleLabelForStage(string $stage): string
    {
        return match ($stage) {
            'STAGE_PM' => 'Production Team (Material Prep)',
            'STAGE_DESIGN' => 'Designer (Design & Machining)',
            'STAGE_QC_PACKING' => 'QC Inspector (Quality & Packing)',
            default => 'Authorized Operator',
        };
    }
}
