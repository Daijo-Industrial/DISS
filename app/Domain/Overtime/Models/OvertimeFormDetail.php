<?php

namespace App\Domain\Overtime\Models;

use App\Infrastructure\Persistence\Eloquent\Models\Employee;
use App\Models\ActualOvertimeDetail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class OvertimeFormDetail extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'detail_form_overtime';

    protected $fillable = [
        'header_id',
        'NIK',
        'name',
        'overtime_date',
        'job_desc',
        'start_date',
        'start_time',
        'end_date',
        'end_time',
        'break',
        'remarks',
        'status',
        'reason',
        'payroll_voucher_id',
    ];

    public function header()
    {
        return $this->belongsTo(OvertimeForm::class, 'header_id', 'id');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'NIK', 'nik');
    }

    public function actualOvertimeDetail()
    {
        return $this->hasOne(ActualOvertimeDetail::class, 'key', 'id');
    }

    /**
     * Scope: Only include detail rows that should count as active conflicts
     * when creating or importing overtime requests.
     *
     * Excludes:
     * - Detail rows manually rejected (status = 'Rejected', case-insensitive)
     * - Soft-deleted parent headers (via whereHas on SoftDeletes model)
     * - Parent headers whose unified approval request is REJECTED, CANCELLED, or CANCELED
     */
    public function scopeActiveForConflictCheck(Builder $query): Builder
    {
        return $query
            ->where(function (Builder $q) {
                $q->whereNull('detail_form_overtime.status')
                    ->orWhereRaw('LOWER(detail_form_overtime.status) != ?', ['rejected']);
            })
            ->whereHas('header', function (Builder $hq) {
                $hq->whereDoesntHave('approvalRequest', function (Builder $aq) {
                    $aq->whereIn('status', ['REJECTED', 'CANCELLED', 'CANCELED']);
                });
            });
    }
}
