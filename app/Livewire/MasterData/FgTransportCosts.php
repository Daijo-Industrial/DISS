<?php

declare(strict_types=1);

namespace App\Livewire\MasterData;

use App\Exports\FgTransportCostsExport;
use App\Imports\FgTransportCostsImport;
use App\Models\FgTransportCost;
use App\Services\MasterData\FgTransportCostService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class FgTransportCosts extends Component
{
    use WithFileUploads, WithPagination;

    public const REASON_PRESETS = [
        'Annual Rate Review',
        'Vendor Rate Change',
        'Fuel Surcharge',
        'Manual Correction',
    ];

    protected string $paginationTheme = 'tailwind';

    #[Url]
    public string $search = '';

    #[Url(as: 'group')]
    public string $itemGroup = '';

    #[Url]
    public string $status = 'all';

    public string $density = 'comfortable';

    // Unified slide-over drawer state
    public bool $showDrawer = false;

    public string $drawerTab = 'revise';

    public string $editingItemCode = '';

    public string $editingItemName = '';

    public ?int $editingStdPack = null;

    public string $currency = 'IDR';

    public string $costBasis = 'per_pcs';

    public string $amount = '';

    public string $effectiveFrom = '';

    public string $notes = '';

    /** @var array{currency:string, cost_basis:string, amount:float, effective_from:string|null}|null */
    public ?array $activeCostSnapshot = null;

    /** @var array<int, array<string, mixed>> */
    public array $historyRows = [];

    // Import modal state
    public bool $showImportModal = false;

    public $importFile = null;

    /** @var array{updated:int, skipped:int, errors:list<string>}|null */
    public ?array $importSummary = null;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingItemGroup(): void
    {
        $this->resetPage();
    }

    public function updatingStatus(): void
    {
        $this->resetPage();
    }

    public function setStatus(string $status): void
    {
        if (in_array($status, ['all', 'configured', 'missing'], true)) {
            $this->status = $status;
            $this->resetPage();
        }
    }

    public function setDensity(string $density): void
    {
        if (in_array($density, ['compact', 'comfortable'], true)) {
            $this->density = $density;
        }
    }

    public function openDrawer(
        string $itemCode,
        string $itemName = '',
        ?int $stdPack = null,
        string $tab = 'revise',
    ): void {
        $this->resetValidation();
        $service = app(FgTransportCostService::class);
        $active = $service->getActiveCost($itemCode);

        $this->editingItemCode = $itemCode;
        $this->editingItemName = $itemName;
        $this->editingStdPack = $stdPack;
        $this->drawerTab = in_array($tab, ['revise', 'history'], true) ? $tab : 'revise';

        $this->activeCostSnapshot = $active !== null
            ? [
                'currency' => $active->currency,
                'cost_basis' => $active->cost_basis,
                'amount' => (float) $active->amount,
                'effective_from' => $active->effective_from?->toDateString(),
            ]
            : null;

        $this->currency = $active?->currency ?? 'IDR';
        $this->costBasis = $active?->cost_basis ?? 'per_pcs';
        $this->amount = $active !== null ? (string) (float) $active->amount : '';
        $this->effectiveFrom = now()->toDateString();
        $this->notes = '';

        $this->loadHistory($service, $itemCode);
        $this->showDrawer = true;
    }

    public function closeDrawer(): void
    {
        $this->showDrawer = false;
        $this->resetValidation();
    }

    public function switchDrawerTab(string $tab): void
    {
        if (in_array($tab, ['revise', 'history'], true)) {
            $this->drawerTab = $tab;
        }
    }

    public function applyReasonPreset(string $preset): void
    {
        if (! in_array($preset, self::REASON_PRESETS, true)) {
            return;
        }

        $current = trim($this->notes);
        if ($current === '') {
            $this->notes = $preset;
        } elseif (! str_contains($current, $preset)) {
            $this->notes = $preset . ' — ' . $current;
        }
    }

    public function saveCost(FgTransportCostService $service): void
    {
        abort_unless(auth()->user()?->can('fg-transport-cost.manage'), 403);

        $this->validate([
            'editingItemCode' => ['required', 'string', 'max:255'],
            'currency' => ['required', 'string', 'size:3'],
            'costBasis' => ['required', Rule::in(array_keys(FgTransportCost::COST_BASES))],
            'amount' => ['required', 'numeric', 'min:0'],
            'effectiveFrom' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $saved = $service->setCost(
            itemCode: $this->editingItemCode,
            amount: $this->amount,
            currency: $this->currency,
            costBasis: $this->costBasis,
            effectiveFrom: $this->effectiveFrom,
            notes: $this->notes,
            userId: auth()->id(),
        );

        $this->activeCostSnapshot = [
            'currency' => $saved->currency,
            'cost_basis' => $saved->cost_basis,
            'amount' => (float) $saved->amount,
            'effective_from' => $saved->effective_from?->toDateString(),
        ];

        $this->loadHistory($service, $this->editingItemCode);
        $this->showDrawer = false;
        session()->flash('success', "Transport cost saved for {$this->editingItemCode}.");
    }

    public function openImportModal(): void
    {
        $this->resetValidation();
        $this->importFile = null;
        $this->importSummary = null;
        $this->showImportModal = true;
    }

    public function closeImportModal(): void
    {
        $this->showImportModal = false;
        $this->importFile = null;
    }

    public function importExcel(FgTransportCostService $service): void
    {
        abort_unless(auth()->user()?->can('fg-transport-cost.manage'), 403);

        $this->validate([
            'importFile' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
        ]);

        $import = new FgTransportCostsImport($service, auth()->id());
        Excel::import($import, $this->importFile);

        $this->importSummary = [
            'updated' => $import->updated,
            'skipped' => $import->skipped,
            'errors' => array_slice($import->errors, 0, 20),
        ];
        $this->importFile = null;

        session()->flash(
            'success',
            "Import finished: {$import->updated} updated, {$import->skipped} skipped."
        );
    }

    public function exportExcel(): BinaryFileResponse
    {
        $filename = 'fg-transport-costs-' . now()->format('Ymd-His') . '.xlsx';

        return Excel::download(
            new FgTransportCostsExport($this->search, $this->itemGroup, $this->status),
            $filename
        );
    }

    public function isBackdated(): bool
    {
        $activeDate = $this->activeCostSnapshot['effective_from'] ?? null;
        if ($activeDate === null || trim($this->effectiveFrom) === '') {
            return false;
        }

        try {
            return Carbon::parse($this->effectiveFrom)->startOfDay()
                ->lte(Carbon::parse($activeDate)->startOfDay());
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * @return array{diff:float, percent:float|null, direction:string}|null
     */
    public function getDeltaPreview(): ?array
    {
        if ($this->activeCostSnapshot === null || ! is_numeric($this->amount)) {
            return null;
        }

        $old = (float) $this->activeCostSnapshot['amount'];
        $new = (float) $this->amount;
        $diff = round($new - $old, 4);

        if ($diff === 0.0) {
            return [
                'diff' => 0.0,
                'percent' => 0.0,
                'direction' => 'same',
            ];
        }

        $percent = $old > 0 ? round(($diff / $old) * 100, 2) : null;

        return [
            'diff' => $diff,
            'percent' => $percent,
            'direction' => $diff > 0 ? 'up' : 'down',
        ];
    }

    public function getDerivedPerPcs(): ?float
    {
        if ($this->costBasis !== 'per_box' || ! $this->editingStdPack || $this->editingStdPack <= 0) {
            return null;
        }

        if (! is_numeric($this->amount)) {
            return null;
        }

        return round((float) $this->amount / $this->editingStdPack, 4);
    }

    private function loadHistory(FgTransportCostService $service, string $itemCode): void
    {
        $this->historyRows = $service->getHistory($itemCode)
            ->map(static fn (FgTransportCost $row): array => [
                'id' => $row->id,
                'currency' => $row->currency,
                'cost_basis' => $row->cost_basis,
                'amount' => (float) $row->amount,
                'effective_from' => $row->effective_from?->toDateString(),
                'effective_to' => $row->effective_to?->toDateString(),
                'is_active' => $row->is_active,
                'notes' => $row->notes,
                'created_by' => $row->creator?->name ?? 'System',
                'updated_at' => $row->updated_at?->format('Y-m-d H:i'),
            ])
            ->all();
    }

    public function render(): View
    {
        $kpiRow = DB::table('sap_inventory_fg as fg')
            ->leftJoin('fg_transport_costs as tc', function ($join) {
                $join->on('tc.item_code', '=', 'fg.item_code')
                    ->where('tc.is_active', '=', true);
            })
            ->selectRaw('COUNT(*) as total_count')
            ->selectRaw('SUM(CASE WHEN tc.id IS NOT NULL THEN 1 ELSE 0 END) as configured_count')
            ->selectRaw('SUM(CASE WHEN tc.id IS NULL THEN 1 ELSE 0 END) as missing_count')
            ->selectRaw('MAX(tc.updated_at) as last_updated_at')
            ->first();

        $totalCount = (int) ($kpiRow->total_count ?? 0);
        $configuredCount = (int) ($kpiRow->configured_count ?? 0);
        $missingCount = (int) ($kpiRow->missing_count ?? 0);
        $coveragePercent = $totalCount > 0 ? round(($configuredCount / $totalCount) * 100, 1) : 0.0;
        $lastUpdatedLabel = $kpiRow?->last_updated_at
            ? Carbon::parse($kpiRow->last_updated_at)->diffForHumans()
            : 'Never';
        $lastUpdatedAbsolute = $kpiRow?->last_updated_at
            ? Carbon::parse($kpiRow->last_updated_at)->format('Y-m-d H:i')
            : '';

        $query = DB::table('sap_inventory_fg as fg')
            ->leftJoin('fg_transport_costs as tc', function ($join) {
                $join->on('tc.item_code', '=', 'fg.item_code')
                    ->where('tc.is_active', '=', true);
            })
            ->select([
                'fg.item_code',
                'fg.item_name',
                'fg.item_group',
                'fg.warehouse',
                'fg.standar_packing',
                'tc.id as cost_id',
                'tc.currency',
                'tc.cost_basis',
                'tc.amount',
                'tc.effective_from',
                'tc.notes',
            ])
            ->orderBy('fg.item_code');

        if ($this->search !== '') {
            $like = '%' . $this->search . '%';
            $query->where(function ($sub) use ($like) {
                $sub->where('fg.item_code', 'like', $like)
                    ->orWhere('fg.item_name', 'like', $like);
            });
        }

        if ($this->itemGroup !== '') {
            $query->where('fg.item_group', (int) $this->itemGroup);
        }

        if ($this->status === 'configured') {
            $query->whereNotNull('tc.id');
        } elseif ($this->status === 'missing') {
            $query->whereNull('tc.id');
        }

        $itemGroups = DB::table('sap_inventory_fg')
            ->whereNotNull('item_group')
            ->distinct()
            ->orderBy('item_group')
            ->pluck('item_group');

        return view('livewire.master-data.fg-transport-costs', [
            'items' => $query->paginate(25),
            'itemGroups' => $itemGroups,
            'costBases' => FgTransportCost::COST_BASES,
            'currencies' => FgTransportCost::CURRENCIES,
            'reasonPresets' => self::REASON_PRESETS,
            'kpis' => [
                'total' => $totalCount,
                'configured' => $configuredCount,
                'missing' => $missingCount,
                'coverage' => $coveragePercent,
                'last_updated' => $lastUpdatedLabel,
                'last_updated_abs' => $lastUpdatedAbsolute,
            ],
            'isBackdated' => $this->isBackdated(),
            'deltaPreview' => $this->getDeltaPreview(),
            'derivedPerPcs' => $this->getDerivedPerPcs(),
            'canManage' => (bool) auth()->user()?->can('fg-transport-cost.manage'),
        ]);
    }
}
