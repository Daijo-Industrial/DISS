<?php

declare(strict_types=1);

namespace App\Livewire\MasterData;

use App\Exports\FgTransportCostsExport;
use App\Imports\FgTransportCostsImport;
use App\Models\FgTransportCost;
use App\Services\MasterData\FgTransportCostService;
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

    protected string $paginationTheme = 'tailwind';

    #[Url]
    public string $search = '';

    #[Url(as: 'group')]
    public string $itemGroup = '';

    #[Url]
    public string $status = 'all';

    // Edit modal state
    public bool $showEditModal = false;

    public string $editingItemCode = '';

    public string $editingItemName = '';

    public string $currency = 'IDR';

    public string $costBasis = 'per_pcs';

    public string $amount = '';

    public string $effectiveFrom = '';

    public string $notes = '';

    // History modal state
    public bool $showHistoryModal = false;

    public string $historyItemCode = '';

    public string $historyItemName = '';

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

    public function openEditModal(string $itemCode, string $itemName = ''): void
    {
        $this->resetValidation();
        $active = app(FgTransportCostService::class)->getActiveCost($itemCode);

        $this->editingItemCode = $itemCode;
        $this->editingItemName = $itemName;
        $this->currency = $active?->currency ?? 'IDR';
        $this->costBasis = $active?->cost_basis ?? 'per_pcs';
        $this->amount = $active !== null ? (string) (float) $active->amount : '';
        $this->effectiveFrom = now()->toDateString();
        $this->notes = $active?->notes ?? '';
        $this->showEditModal = true;
    }

    public function closeEditModal(): void
    {
        $this->showEditModal = false;
        $this->resetValidation();
    }

    public function saveCost(FgTransportCostService $service): void
    {
        $this->validate([
            'editingItemCode' => ['required', 'string', 'max:255'],
            'currency' => ['required', 'string', 'size:3'],
            'costBasis' => ['required', Rule::in(array_keys(FgTransportCost::COST_BASES))],
            'amount' => ['required', 'numeric', 'min:0'],
            'effectiveFrom' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $service->setCost(
            itemCode: $this->editingItemCode,
            amount: $this->amount,
            currency: $this->currency,
            costBasis: $this->costBasis,
            effectiveFrom: $this->effectiveFrom,
            notes: $this->notes,
            userId: auth()->id(),
        );

        $this->showEditModal = false;
        session()->flash('success', "Transport cost saved for {$this->editingItemCode}.");
    }

    public function openHistoryModal(string $itemCode, string $itemName, FgTransportCostService $service): void
    {
        $this->historyItemCode = $itemCode;
        $this->historyItemName = $itemName;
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
        $this->showHistoryModal = true;
    }

    public function closeHistoryModal(): void
    {
        $this->showHistoryModal = false;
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

    public function render(): View
    {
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
        ]);
    }
}
