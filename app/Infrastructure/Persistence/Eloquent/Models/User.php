<?php

namespace App\Infrastructure\Persistence\Eloquent\Models;

use App\Domains\Ticketing\Entities\Ticket;
use App\Infrastructure\Common\PermissionRegistry;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Contracts\Auth\MustVerifyEmail;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, HasRoles, LogsActivity, Notifiable, SoftDeletes;

    protected string $guard_name = 'web';

    /**
     * Create a new factory instance for the model.
     *
     * Required because this model is in Infrastructure namespace
     * instead of the default App\Models namespace.
     */
    protected static function newFactory()
    {
        return UserFactory::new();
    }

    protected $table = 'users';

    protected $fillable = [
        'name',
        'email',
        'password',
        'employee_id',
        'email_notification_mode',
        'locale',
        'notification_preferences',
        'preferences',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_super_admin' => 'boolean',
        'employee_id' => 'integer',
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'notification_preferences' => 'array',
        'preferences' => 'array',
    ];

    protected $hidden = ['password', 'remember_token'];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('security')
            ->logOnly(['*'])
            ->logExcept(['password', 'remember_token'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function isSuperAdmin(): bool
    {
        return (bool) $this->is_super_admin;
    }

    public function scopeSuperAdmins(Builder $query): Builder
    {
        return $query->where('is_super_admin', true);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function getDepartmentAttribute()
    {
        if ($this->department_id) {
            return $this->department()->first();
        }

        return $this->employee ? $this->employee->department : null;
    }

    public function signatures(): HasMany
    {
        return $this->hasMany(UserSignature::class, 'user_id', 'id');
    }

    public function assignedTickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'assigned_to');
    }

    public function hasDefaultSignature(): bool
    {
        // First, check for an explicit default active signature
        $hasDefault = $this->signatures()
            ->where('is_default', true)
            ->whereNull('revoked_at')
            ->exists();

        if ($hasDefault) {
            return true;
        }

        // Fallback: If they have ANY active signature, consider it "good enough"
        // for the transition period to prevent redirect loops.
        return $this->signatures()
            ->whereNull('revoked_at')
            ->exists();
    }

    public function needsSignature(): bool
    {
        // Check for any permissions that MUST have a signature (Approvers/Makers/Admins)
        $signaturePermissions = PermissionRegistry::getSignatureRequiredPermissions();

        return $this->hasAnyPermission($signaturePermissions);
    }

    /**
     * Get the entity's notifications, supporting both legacy and infrastructure namespaces.
     */
    public function notifications()
    {
        return $this->morphMany(DatabaseNotification::class, 'notifiable')
            ->whereIn('notifiable_type', [
                self::class,
                'App\\Models\\User',
            ])
            ->latest();
    }
}
