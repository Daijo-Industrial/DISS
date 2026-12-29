<?php

declare(strict_types=1);

namespace App\Imports;

use App\Services\MasterData\FgTransportCostService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Throwable;

final class FgTransportCostsImport implements ToCollection, WithHeadingRow
{
    public int $updated = 0;

    public int $skipped = 0;

    /** @var list<string> */
    public array $errors = [];

    public function __construct(
        private readonly FgTransportCostService $service,
        private readonly ?int $userId = null,
    ) {}

    public function collection(Collection $rows): void
    {
        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2; // accounting for heading row
            $itemCode = trim((string) ($row['item_code'] ?? ''));
            $amountRaw = $row['amount'] ?? null;

            // Skip empty lines or rows where user didn't fill an amount
            if ($itemCode === '' || $amountRaw === null || trim((string) $amountRaw) === '') {
                $this->skipped++;
                continue;
            }

            $currency = trim((string) ($row['currency'] ?? 'IDR')) ?: 'IDR';
            $costBasis = trim((string) ($row['cost_basis'] ?? 'per_pcs')) ?: 'per_pcs';
            $effectiveFromRaw = $row['effective_from'] ?? null;
            $effectiveFrom = is_string($effectiveFromRaw) && trim($effectiveFromRaw) !== ''
                ? trim($effectiveFromRaw)
                : null;
            $notes = isset($row['notes']) ? (string) $row['notes'] : null;

            try {
                $this->service->setCost(
                    itemCode: $itemCode,
                    amount: $amountRaw,
                    currency: $currency,
                    costBasis: $costBasis,
                    effectiveFrom: $effectiveFrom,
                    notes: $notes,
                    userId: $this->userId,
                );
                $this->updated++;
            } catch (Throwable $e) {
                $this->skipped++;
                $this->errors[] = "Row {$rowNumber} ({$itemCode}): {$e->getMessage()}";
            }
        }
    }
}
