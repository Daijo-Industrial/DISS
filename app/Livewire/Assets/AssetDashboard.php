<?php

namespace App\Livewire\Assets;

use App\Models\Asset;
use App\Models\AssetServiceRecord;
use App\Models\Consumable;
use Livewire\Component;

class AssetDashboard extends Component
{
    public $totalAssets = 0;
    public $totalConsumablesInStock = 0;
    public $lowStockConsumables = 0;
    public $assignedAssets = 0;
    public $warrantyExpiring30 = 0;
    public $warrantyExpiring60 = 0;
    public $pendingServicesCount = 0;
    public $dueForMaintenanceCount = 0;
    public $currentPeriod = 1;
    public $currentYear = 2026;
    public $recentAssets = [];
    public $recentConsumableIssues = [];

    public function mount()
    {
        $now = now();
        $this->currentYear = $now->year;
        $this->currentPeriod = ($now->month >= 1 && $now->month <= 4) ? 1 : (($now->month >= 5 && $now->month <= 8) ? 2 : 3);

        $this->totalAssets = Asset::count();
        $this->totalConsumablesInStock = Consumable::sum('current_stock');
        $this->lowStockConsumables = Consumable::whereColumn('current_stock', '<=', 'min_stock')->count();
        $this->assignedAssets = Asset::where('status', 'assigned')->count();
        $this->warrantyExpiring30 = Asset::whereNotNull('warranty_expiry')->whereBetween('warranty_expiry', [$now, $now->copy()->addDays(30)])->count();
        $this->warrantyExpiring60 = Asset::whereNotNull('warranty_expiry')->whereBetween('warranty_expiry', [$now, $now->copy()->addDays(60)])->count();

        $this->pendingServicesCount = AssetServiceRecord::whereNull('action_date')->count();
        $this->dueForMaintenanceCount = Asset::where('status', '!=', 'retired')
            ->whereDoesntHave('maintenanceReports', function ($q) {
                $q->where('year', $this->currentYear)
                    ->where('period', $this->currentPeriod);
            })
            ->count();

        $this->recentAssets = Asset::with(['category', 'location', 'assignedTo'])->orderByDesc('created_at')->limit(5)->get();
        $this->recentConsumableIssues = \App\Models\StockTransaction::with(['consumable', 'user', 'targetUser'])->where('type', 'Out')->orderByDesc('created_at')->limit(5)->get();
    }

    public function render()
    {
        return view('livewire.assets.asset-dashboard');
    }
}
