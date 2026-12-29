<?php

declare(strict_types=1);

namespace App\Services\MasterData;

use App\Models\FgTransportCost;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class FgTransportCostService
{
    /**
     * Create a new effective-dated transport cost revision for an FG item_code.
     * Deactivates any previously active row atomically inside a transaction.
     */
    public function setCost(
        string $itemCode,
        float|int|string $amount,
        string $currency = 'IDR',
        string $costBasis = 'per_pcs',
        ?string $effectiveFrom = null,
        ?string $notes = null,
        ?int $userId = null,
    ): FgTransportCost {
        $itemCode = trim($itemCode);
        if ($itemCode === '') {
            throw new InvalidArgumentException('item_code cannot be empty.');
        }

        if (! is_numeric($amount) || (float) $amount < 0) {
            throw new InvalidArgumentException('amount must be a non-negative number.');
        }

        $currency = strtoupper(trim($currency ?: 'IDR'));
        if (strlen($currency) !== 3) {
            throw new InvalidArgumentException('currency must be a 3-letter ISO code.');
        }

        if (! array_key_exists($costBasis, FgTransportCost::COST_BASES)) {
            throw new InvalidArgumentException("Invalid cost_basis: {$costBasis}.");
        }

        $effectiveDate = $effectiveFrom
            ? Carbon::parse($effectiveFrom)->startOfDay()
            : Carbon::today();

        return DB::transaction(function () use (
            $itemCode,
            $amount,
            $currency,
            $costBasis,
            $effectiveDate,
            $notes,
            $userId
        ): FgTransportCost {
            $activeRows = FgTransportCost::query()
                ->where('item_code', $itemCode)
                ->where('is_active', true)
                ->lockForUpdate()
                ->get();

            foreach ($activeRows as $activeRow) {
                $effectiveTo = $activeRow->effective_to;
                if ($effectiveTo === null && $effectiveDate->gt($activeRow->effective_from)) {
                    $effectiveTo = $effectiveDate->copy()->subDay();
                }

                $activeRow->update([
                    'is_active' => false,
                    'effective_to' => $effectiveTo?->toDateString(),
                    'updated_by' => $userId,
                ]);
            }

            return FgTransportCost::create([
                'item_code' => $itemCode,
                'currency' => $currency,
                'cost_basis' => $costBasis,
                'amount' => round((float) $amount, 4),
                'effective_from' => $effectiveDate->toDateString(),
                'effective_to' => null,
                'is_active' => true,
                'notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
                'created_by' => $userId,
                'updated_by' => $userId,
            ]);
        });
    }

    public function getActiveCost(string $itemCode): ?FgTransportCost
    {
        return FgTransportCost::query()
            ->active()
            ->forItem(trim($itemCode))
            ->orderByDesc('effective_from')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * @return Collection<int, FgTransportCost>
     */
    public function getHistory(string $itemCode): Collection
    {
        return FgTransportCost::query()
            ->with(['creator:id,name', 'updater:id,name'])
            ->forItem(trim($itemCode))
            ->orderByDesc('effective_from')
            ->orderByDesc('id')
            ->get();
    }
}
