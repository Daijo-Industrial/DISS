<?php

namespace App\Livewire\Assets;

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetServiceRecord;
use App\Models\Consumable;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class AssetDashboard extends Component
{
    public $totalAssets = 0;
    public $totalConsumablesInStock = 0;
    public $lowStockConsumables = 0;
    public $assignedAssets = 0;
    public $inStockAssets = 0;
    public $warrantyExpiring30 = 0;
    public $warrantyExpiring60 = 0;
    public $pendingServicesCount = 0;
    public $dueForMaintenanceCount = 0;
    public $currentPeriod = 1;
    public $currentYear = 2026;
    public array $statusCounts = [];
    public array $categoryChart = ['labels' => [], 'data' => []];
    public $recentAssets = [];
    public $recentConsumableIssues = [];

    public function mount(): void
    {
        $now = now();
        $this->currentYear = $now->year;
        $this->currentPeriod = ($now->month >= 1 && $now->month <= 4) ? 1 : (($now->month >= 5 && $now->month <= 8) ? 2 : 3);

        $rawStatus = Asset::select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        $this->statusCounts = [
            'in_stock' => (int) ($rawStatus['in_stock'] ?? 0),
            'assigned' => (int) ($rawStatus['assigned'] ?? 0),
            'maintenance' => (int) ($rawStatus['maintenance'] ?? 0),
            'retired' => (int) ($rawStatus['retired'] ?? 0),
        ];

        $this->totalAssets = array_sum($this->statusCounts);
        $this->inStockAssets = $this->statusCounts['in_stock'];
        $this->assignedAssets = $this->statusCounts['assigned'];
        $this->totalConsumablesInStock = (int) Consumable::sum('current_stock');
        $this->lowStockConsumables = Consumable::whereColumn('current_stock', '<=', 'min_stock')->count();
        $this->warrantyExpiring30 = Asset::whereNotNull('warranty_expiry')->whereBetween('warranty_expiry', [$now, $now->copy()->addDays(30)])->count();
        $this->warrantyExpiring60 = Asset::whereNotNull('warranty_expiry')->whereBetween('warranty_expiry', [$now, $now->copy()->addDays(60)])->count();

        $this->pendingServicesCount = AssetServiceRecord::whereNull('action_date')->count();
        $this->dueForMaintenanceCount = Asset::where('status', '!=', 'retired')
            ->whereDoesntHave('maintenanceReports', function ($q) {
                $q->where('year', $this->currentYear)
                    ->where('period', $this->currentPeriod);
            })
            ->count();

        $topCategories = AssetCategory::withCount('assets')
            ->orderByDesc('assets_count')
            ->limit(6)
            ->get();

        $this->categoryChart = [
            'labels' => $topCategories->pluck('name')->toArray(),
            'data' => $topCategories->pluck('assets_count')->toArray(),
        ];

        $this->recentAssets = Asset::with(['category', 'location', 'assignedTo', 'employee'])->orderByDesc('created_at')->limit(6)->get();
        $this->recentConsumableIssues = \App\Models\StockTransaction::with(['consumable', 'user', 'targetUser'])->where('type', 'Out')->orderByDesc('created_at')->limit(5)->get();
    }

    public function render()
    {
        return view('livewire.assets.asset-dashboard')
            ->layout('layouts.itam');
    }
}
