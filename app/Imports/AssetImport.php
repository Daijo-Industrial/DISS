<?php

namespace App\Imports;

use App\Infrastructure\Persistence\Eloquent\Models\Department;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetLocation;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class AssetImport implements ToCollection, WithHeadingRow
{
    public int $importedCount = 0;
    public int $skippedCount = 0;
    public int $createdCategoriesCount = 0;
    public int $createdLocationsCount = 0;
    /** @var array<int, array{row: int, tag: string, reason: string}> */
    public array $skippedRows = [];
    /** @var array<int, string> */
    public array $warnings = [];

    /** @var array<string, int> */
    protected array $sequenceCache = [];

    /** @var array<string, int> */
    protected array $categoryCache = [];

    /** @var array<string, int> */
    protected array $locationCache = [];

    /** @var array<string, int> */
    protected array $departmentCache = [];

    /** @var array<string, bool> */
    protected array $existingTags = [];

    protected array $validStatuses = ['in_stock', 'assigned', 'maintenance', 'retired'];

    public function collection(Collection $rows): void
    {
        $this->categoryCache = AssetCategory::all()
            ->mapWithKeys(fn (AssetCategory $c) => [mb_strtolower(trim($c->name)) => $c->id])
            ->toArray();

        $this->locationCache = AssetLocation::all()
            ->mapWithKeys(fn (AssetLocation $l) => [mb_strtolower(trim($l->name)) => $l->id])
            ->toArray();

        foreach (Department::all(['id', 'name', 'code']) as $dept) {
            $this->departmentCache[mb_strtolower(trim($dept->name))] = $dept->id;
            if (! empty($dept->code)) {
                $this->departmentCache[mb_strtolower(trim($dept->code))] = $dept->id;
            }
        }

        $this->existingTags = Asset::pluck('asset_tag')
            ->mapWithKeys(fn (string $tag) => [mb_strtolower(trim($tag)) => true])
            ->toArray();

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2; // Account for heading row
            $data = $row instanceof Collection ? $row->toArray() : (array) $row;

            // Skip completely blank rows
            $hasAnyValue = collect($data)->contains(fn ($v) => trim((string) $v) !== '');
            if (! $hasAnyValue) {
                continue;
            }

            $name = $this->cleanString($data['name'] ?? null);
            $categoryName = $this->cleanString($data['category'] ?? null);
            $rawTag = $this->cleanString($data['asset_tag'] ?? null);

            if ($name === '') {
                $this->skipRow($rowNumber, $rawTag ?: '-', 'Missing required "name" value.');
                continue;
            }

            if ($categoryName === '') {
                $this->skipRow($rowNumber, $rawTag ?: '-', 'Missing required "category" value.');
                continue;
            }

            // Resolve or auto-create category
            $categoryId = $this->resolveCategoryId($categoryName);

            // Resolve or generate unique asset_tag
            if ($rawTag !== '') {
                $tagKey = mb_strtolower($rawTag);
                if (isset($this->existingTags[$tagKey])) {
                    $this->skipRow($rowNumber, $rawTag, 'Duplicate asset_tag (already exists).');
                    continue;
                }
                $assetTag = $rawTag;
            } else {
                $assetTag = $this->generateUniqueTag($categoryName);
            }

            // Resolve or auto-create location
            $locationName = $this->cleanString($data['location'] ?? null);
            $locationId = $locationName !== '' ? $this->resolveLocationId($locationName) : null;

            // Match department by name or code (nullable if unmatched)
            $departmentRaw = $this->cleanString($data['department'] ?? null);
            $departmentId = null;
            if ($departmentRaw !== '') {
                $deptKey = mb_strtolower($departmentRaw);
                if (isset($this->departmentCache[$deptKey])) {
                    $departmentId = $this->departmentCache[$deptKey];
                } else {
                    $this->warnings[] = "Row {$rowNumber} ({$assetTag}): Department \"{$departmentRaw}\" not found — left blank.";
                }
            }

            // Normalize status
            $statusRaw = Str::of((string) ($data['status'] ?? ''))
                ->lower()
                ->trim()
                ->replace(' ', '_')
                ->toString();
            $status = in_array($statusRaw, $this->validStatuses, true) ? $statusRaw : 'in_stock';

            $purchaseCostRaw = $data['purchase_cost'] ?? null;
            $purchaseCost = is_numeric($purchaseCostRaw) ? (float) $purchaseCostRaw : null;

            $assignedToNik = $this->cleanString($data['assigned_to_nik'] ?? null);

            Asset::create([
                'name' => $name,
                'brand' => $this->cleanString($data['brand'] ?? null) ?: null,
                'asset_tag' => $assetTag,
                'serial_number' => $this->cleanString($data['serial_number'] ?? null) ?: null,
                'category_id' => $categoryId,
                'status' => $status,
                'location_id' => $locationId,
                'department_id' => $departmentId,
                'assigned_to_nik' => $assignedToNik !== '' ? $assignedToNik : null,
                'ip_address' => $this->cleanString($data['ip_address'] ?? null) ?: null,
                'username' => $this->cleanString($data['username'] ?? null) ?: null,
                'purpose' => $this->cleanString($data['purpose'] ?? null) ?: null,
                'os' => $this->cleanString($data['os'] ?? null) ?: null,
                'purchase_date' => $this->parseDate($data['purchase_date'] ?? null),
                'purchase_cost' => $purchaseCost,
                'warranty_expiry' => $this->parseDate($data['warranty_expiry'] ?? null),
                'notes' => $this->cleanString($data['notes'] ?? null) ?: null,
            ]);

            $this->existingTags[mb_strtolower($assetTag)] = true;
            $this->importedCount++;
        }
    }

    protected function resolveCategoryId(string $name): int
    {
        $key = mb_strtolower($name);
        if (isset($this->categoryCache[$key])) {
            return $this->categoryCache[$key];
        }

        $category = AssetCategory::create(['name' => $name]);
        $this->categoryCache[$key] = $category->id;
        $this->createdCategoriesCount++;

        return $category->id;
    }

    protected function resolveLocationId(string $name): int
    {
        $key = mb_strtolower($name);
        if (isset($this->locationCache[$key])) {
            return $this->locationCache[$key];
        }

        $location = AssetLocation::create(['name' => $name]);
        $this->locationCache[$key] = $location->id;
        $this->createdLocationsCount++;

        return $location->id;
    }

    protected function generateUniqueTag(string $categoryName): string
    {
        $prefix = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $categoryName) ?: 'AST', 0, 3));
        $year = date('Y');
        $baseTag = "IT-{$prefix}-{$year}-";

        if (! isset($this->sequenceCache[$baseTag])) {
            $lastAsset = Asset::where('asset_tag', 'like', $baseTag . '%')
                ->orderByDesc('asset_tag')
                ->first(['asset_tag']);

            $this->sequenceCache[$baseTag] = $lastAsset
                ? (int) substr($lastAsset->asset_tag, -3)
                : 0;
        }

        do {
            $this->sequenceCache[$baseTag]++;
            $candidate = $baseTag . str_pad((string) $this->sequenceCache[$baseTag], 3, '0', STR_PAD_LEFT);
        } while (isset($this->existingTags[mb_strtolower($candidate)]));

        return $candidate;
    }

    protected function parseDate(mixed $value): ?string
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        try {
            if (is_numeric($value)) {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $value))->format('Y-m-d');
            }

            return Carbon::parse((string) $value)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    protected function cleanString(mixed $value): string
    {
        return trim((string) ($value ?? ''));
    }

    protected function skipRow(int $rowNumber, string $tag, string $reason): void
    {
        $this->skippedCount++;
        $this->skippedRows[] = [
            'row' => $rowNumber,
            'tag' => $tag,
            'reason' => $reason,
        ];
    }

    public function summary(): array
    {
        return [
            'imported' => $this->importedCount,
            'skipped' => $this->skippedCount,
            'created_categories' => $this->createdCategoriesCount,
            'created_locations' => $this->createdLocationsCount,
            'skipped_rows' => $this->skippedRows,
            'warnings' => $this->warnings,
        ];
    }
}
