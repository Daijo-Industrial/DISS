<?php

namespace App\Models;

use App\Infrastructure\Persistence\Eloquent\Models\Employee;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class AttendanceRecord extends Model
{
    use LogsActivity;

    protected $table = 'attendance_records';

    protected $fillable = [
        'nik',
        'shift_date',
        'alpha',
        'telat',
        'cuti',
        'izin',
        'sakit',
        'synced_at',
    ];

    protected $casts = [
        'shift_date' => 'date',
        'synced_at'  => 'datetime',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['*'])
            ->logExcept(['synced_at'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'nik', 'nik');
    }
}
