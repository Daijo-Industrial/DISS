<?php

namespace App\Models;

use App\Infrastructure\Persistence\Eloquent\Models\Employee;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class EmployeeTraining extends Model
{
    use HasFactory, LogsActivity;

    public const EVALUATION_DUE_DAYS = 75;

    protected $fillable = ['employee_id', 'description', 'last_training_at', 'evaluated'];

    protected $casts = [
        'last_training_at' => 'date',
        'evaluated' => 'boolean',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['*'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function scopeUnevaluated(Builder $query): Builder
    {
        return $query->where('evaluated', false);
    }

    public function scopeDueForEvaluation(Builder $query): Builder
    {
        return $query
            ->where('evaluated', false)
            ->whereDate('last_training_at', '<=', Carbon::today()->subDays(self::EVALUATION_DUE_DAYS));
    }

    public function getIsDueAttribute(): bool
    {
        if ($this->evaluated || ! $this->last_training_at) {
            return false;
        }

        return $this->last_training_at->lte(Carbon::today()->subDays(self::EVALUATION_DUE_DAYS));
    }
}
