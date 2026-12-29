<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

final class FgTransportCost extends Model
{
    use HasFactory, LogsActivity;

    public const COST_BASES = [
        'per_pcs' => 'Per Pcs',
        'per_box' => 'Per Box',
        'per_trip' => 'Per Trip',
    ];

    public const CURRENCIES = ['IDR', 'USD', 'JPY'];

    protected $fillable = [
        'item_code',
        'currency',
        'cost_basis',
        'amount',
        'effective_from',
        'effective_to',
        'is_active',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'amount' => 'decimal:4',
        'effective_from' => 'date',
        'effective_to' => 'date',
        'is_active' => 'boolean',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['*'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeForItem(Builder $query, string $itemCode): Builder
    {
        return $query->where('item_code', $itemCode);
    }

    public function fgItem(): BelongsTo
    {
        return $this->belongsTo(sapInventoryFg::class, 'item_code', 'item_code');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
