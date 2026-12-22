<?php

namespace App\Livewire\Assets;

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetLocation;
use App\Models\User;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\WithFileUploads;

class AssetManager extends Component
{
    use WithPagination, WithFileUploads;

    public $search = '';
    public $selectedCategory = '';
    public $selectedStatus = '';

    public \App\Livewire\Forms\AssetForm $form;
    
    public $editingAssetId = null;
    public $showForm = false;

    // Bulk Label Printing
    public array $selectedAssetIds = [];
    public bool $selectAll = false;

    // Excel Import
    public bool $showImportModal = false;
    public $importFile = null;
    public ?array $importReport = null;

    // Advanced Filters
    public bool $showAdvancedFilters = false;
    public $filterIpAddress = '';
    public $filterUsername = '';
    public $filterPurpose = '';
    public $filterOs = '';
    public $filterDepartmentId = '';
    public $filterBrand = '';

    protected $queryString = [
        'search' => ['except' => ''],
        'selectedCategory' => ['except' => ''],
        'selectedStatus' => ['except' => ''],
        'filterIpAddress' => ['except' => ''],
        'filterUsername' => ['except' => ''],
        'filterPurpose' => ['except' => ''],
        'filterOs' => ['except' => ''],
        'filterDepartmentId' => ['except' => ''],
        'filterBrand' => ['except' => ''],
    ];

    public function updating($property): void
    {
        $filterProperties = [
            'search',
            'selectedCategory',
            'selectedStatus',
            'filterIpAddress',
            'filterUsername',
            'filterPurpose',
            'filterOs',
            'filterDepartmentId',
            'filterBrand',
        ];

        if (in_array($property, $filterProperties, true)) {
            $this->resetPage();
            $this->clearSelection();
        }
    }

    public function render()
    {
        $assets = $this->buildFilteredQuery()->paginate(10);

        $rawStatus = Asset::select('status', \Illuminate\Support\Facades\DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        $statusCounts = [
            'all' => array_sum($rawStatus),
            'in_stock' => (int) ($rawStatus['in_stock'] ?? 0),
            'assigned' => (int) ($rawStatus['assigned'] ?? 0),
            'maintenance' => (int) ($rawStatus['maintenance'] ?? 0),
            'retired' => (int) ($rawStatus['retired'] ?? 0),
        ];

        return view('livewire.assets.asset-manager', [
            'assets' => $assets,
            'statusCounts' => $statusCounts,
            'categories' => AssetCategory::all(),
            'locations' => AssetLocation::all(),
            'employees' => \App\Infrastructure\Persistence\Eloquent\Models\Employee::all(),
            'departments' => \App\Infrastructure\Persistence\Eloquent\Models\Department::all(),
        ])->layout('layouts.itam');
    }

    public function setStatusFilter(string $status): void
    {
        $this->selectedStatus = $status === 'all' ? '' : $status;
        $this->resetPage();
    }

    public function clearSelection(): void
    {
        $this->selectedAssetIds = [];
        $this->selectAll = false;
    }

    protected function buildFilteredQuery(): Builder
    {
        $search = trim((string) $this->search);

        $query = Asset::query()
            ->with(['category', 'location', 'employee', 'assignedTo', 'department'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', '%' . $search . '%')
                        ->orWhere('asset_tag', 'like', '%' . $search . '%')
                        ->orWhere('serial_number', 'like', '%' . $search . '%')
                        ->orWhere('ip_address', 'like', '%' . $search . '%')
                        ->orWhere('username', 'like', '%' . $search . '%');
                });
            })
            ->when($this->selectedCategory !== '' && $this->selectedCategory !== null, function ($query) {
                $query->where('category_id', $this->selectedCategory);
            })
            ->when($this->selectedStatus !== '' && $this->selectedStatus !== null, function ($query) {
                $query->where('status', $this->selectedStatus);
            })
            ->when($this->filterDepartmentId !== '' && $this->filterDepartmentId !== null, function ($query) {
                $query->where('department_id', $this->filterDepartmentId);
            });

        $filters = [
            'ip_address' => trim((string) $this->filterIpAddress),
            'username' => trim((string) $this->filterUsername),
            'purpose' => trim((string) $this->filterPurpose),
            'os' => trim((string) $this->filterOs),
            'brand' => trim((string) $this->filterBrand),
        ];

        foreach ($filters as $field => $value) {
            $query->when($value !== '', function ($query) use ($field, $value) {
                $query->where($field, 'like', '%' . $value . '%');
            });
        }

        return $query;
    }

    public function updatedSelectAll($value): void
    {
        if ($value) {
            $this->selectedAssetIds = $this->buildFilteredQuery()
                ->paginate(10)
                ->pluck('id')
                ->map(fn ($id) => (string) $id)
                ->toArray();
        } else {
            $this->selectedAssetIds = [];
        }
    }

    public function updatedSelectedAssetIds(): void
    {
        $pageIds = $this->buildFilteredQuery()
            ->paginate(10)
            ->pluck('id')
            ->map(fn ($id) => (string) $id)
            ->toArray();

        $this->selectAll = !empty($pageIds) && count(array_diff($pageIds, array_map('strval', $this->selectedAssetIds))) === 0;
    }

    public function printSelectedLabels(): void
    {
        if (empty($this->selectedAssetIds)) {
            session()->flash('message', 'Select at least one asset to print labels.');
            return;
        }

        $assets = Asset::whereIn('id', $this->selectedAssetIds)
            ->orderBy('asset_tag')
            ->get(['id', 'asset_tag', 'name']);

        $this->dispatchLabelsForAssets($assets);
    }

    public function printFilteredLabels(): void
    {
        $assets = $this->buildFilteredQuery()
            ->orderBy('asset_tag')
            ->get(['id', 'asset_tag', 'name']);

        $this->dispatchLabelsForAssets($assets);
    }

    protected function dispatchLabelsForAssets($assets): void
    {
        $writer = new PngWriter();
        $labels = [];

        foreach ($assets as $asset) {
            if (empty($asset->asset_tag)) {
                continue;
            }

            try {
                $qrCodeObj = new QrCode(
                    data: $asset->asset_tag,
                    errorCorrectionLevel: ErrorCorrectionLevel::High,
                    size: 150,
                    margin: 5
                );
                $qrCodeResult = $writer->write($qrCodeObj);
                $labels[] = [
                    'qr' => base64_encode($qrCodeResult->getString()),
                    'tag' => $asset->asset_tag,
                    'name' => $asset->name,
                ];
            } catch (\Exception $e) {
                // Skip invalid QR entries without breaking the rest of the batch
            }
        }

        if (empty($labels)) {
            session()->flash('message', 'No printable QR labels found.');
            return;
        }

        $this->dispatch('print-asset-labels', labels: $labels);
    }

    public function resetFields()
    {
        $this->form->reset();
        $this->editingAssetId = null;
        $this->showForm = false;
    }

    public function showAddForm()
    {
        $this->resetFields();
        $this->showForm = true;
    }

    public function store()
    {
        if (!$this->editingAssetId && empty($this->form->asset_tag)) {
            $category = AssetCategory::find($this->form->category_id);
            if ($category) {
                $prefix = strtoupper(substr($category->name, 0, 3));
                $year = date('Y');
                $baseTag = "IT-{$prefix}-{$year}-";
                
                $lastAsset = Asset::where('asset_tag', 'like', $baseTag . '%')
                    ->orderBy('asset_tag', 'desc')
                    ->first();
                    
                if ($lastAsset) {
                    $lastSeq = (int) substr($lastAsset->asset_tag, -3);
                    $seq = str_pad($lastSeq + 1, 3, '0', STR_PAD_LEFT);
                } else {
                    $seq = '001';
                }
                
                $this->form->asset_tag = $baseTag . $seq;
            }
        }

        $this->validate([
            'form.asset_tag' => 'required|unique:assets,asset_tag,' . $this->editingAssetId,
            'form.position_image' => 'nullable|' . (is_object($this->form->position_image) ? 'image|max:2048' : 'string'),
        ]);

        $imagePath = is_object($this->form->position_image) 
            ? $this->form->position_image->store('assets', 'public') 
            : $this->form->position_image;

        $this->form->save($imagePath);

        $this->resetFields();
        session()->flash('message', $this->editingAssetId ? 'Asset updated.' : 'Asset created.');
    }

    public function edit($id)
    {
        $asset = Asset::findOrFail($id);
        $this->editingAssetId = $id;
        $this->form->setAsset($asset);
        $this->showForm = true;
    }

    public function delete($id)
    {
        Asset::find($id)->delete();
        session()->flash('message', 'Asset deleted.');
    }

    public function resetFilters()
    {
        $this->search = '';
        $this->selectedCategory = '';
        $this->selectedStatus = '';
        $this->filterIpAddress = '';
        $this->filterUsername = '';
        $this->filterPurpose = '';
        $this->filterOs = '';
        $this->filterDepartmentId = '';
        $this->filterBrand = '';
        $this->selectedAssetIds = [];
        $this->selectAll = false;
        $this->resetPage();
    }

    public function export()
    {
        return \Maatwebsite\Excel\Facades\Excel::download(new \App\Exports\AssetExport(), 'assets.xlsx');
    }

    public function openImportModal(): void
    {
        $this->resetValidation('importFile');
        $this->importFile = null;
        $this->importReport = null;
        $this->showImportModal = true;
    }

    public function closeImportModal(): void
    {
        $this->resetValidation('importFile');
        $this->importFile = null;
        $this->showImportModal = false;
    }

    public function downloadImportTemplate()
    {
        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\AssetTemplateExport(),
            'assets-import-template.xlsx'
        );
    }

    public function importAssets(): void
    {
        $this->validate([
            'importFile' => 'required|file|mimes:xlsx,xls,csv|max:10240',
        ]);

        $import = new \App\Imports\AssetImport();
        \Maatwebsite\Excel\Facades\Excel::import($import, $this->importFile);

        $this->importReport = $import->summary();
        $this->importFile = null;
        $this->resetPage();
    }
}
