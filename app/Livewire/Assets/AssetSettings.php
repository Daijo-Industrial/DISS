<?php

namespace App\Livewire\Assets;

use Livewire\Component;

class AssetSettings extends Component
{
    public string $activeTab = 'categories';

    protected array $allowedTabs = [
        'categories',
        'component-types',
        'locations',
        'consumable-categories',
    ];

    protected $queryString = [
        'activeTab' => ['as' => 'tab', 'except' => 'categories'],
    ];

    public function mount(): void
    {
        $requested = request()->query('tab', $this->activeTab);
        if (in_array($requested, $this->allowedTabs, true)) {
            $this->activeTab = $requested;
        } else {
            $this->activeTab = 'categories';
        }
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, $this->allowedTabs, true)) {
            $this->activeTab = $tab;
        }
    }

    public function render()
    {
        return view('livewire.assets.asset-settings')
            ->layout('layouts.itam');
    }
}
