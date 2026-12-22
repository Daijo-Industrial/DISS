<div class="space-y-5">
    <div>
        <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Settings</h1>
        <p class="text-sm text-slate-500 mt-0.5">Lookup tables for categories, component types, locations, and consumables.</p>
    </div>

    <div class="border-b border-slate-200">
        <nav class="-mb-px flex flex-wrap gap-1" aria-label="Settings tabs">
            @php
                $tabs = [
                    'categories' => ['label' => 'Asset Categories', 'icon' => 'bi-tag'],
                    'component-types' => ['label' => 'Component Types', 'icon' => 'bi-cpu'],
                    'locations' => ['label' => 'Locations', 'icon' => 'bi-geo-alt'],
                    'consumable-categories' => ['label' => 'Consumable Categories', 'icon' => 'bi-box-seam'],
                ];
            @endphp
            @foreach($tabs as $key => $tab)
                <button
                    type="button"
                    wire:click="setTab('{{ $key }}')"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2.5 text-sm font-medium border-b-2 transition cursor-pointer {{ $activeTab === $key ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-slate-500 hover:text-slate-800 hover:border-slate-300' }}"
                >
                    <i class="bi {{ $tab['icon'] }} text-xs"></i>
                    <span>{{ $tab['label'] }}</span>
                </button>
            @endforeach
        </nav>
    </div>

    <div class="bg-white rounded-lg border border-slate-200 p-4 lg:p-5">
        @if($activeTab === 'categories')
            @livewire(\App\Livewire\Assets\AssetCategoryManager::class, key('settings-categories'))
        @elseif($activeTab === 'component-types')
            @livewire(\App\Livewire\Assets\ComponentTypeManager::class, key('settings-component-types'))
        @elseif($activeTab === 'locations')
            @livewire(\App\Livewire\Locations\LocationManager::class, key('settings-locations'))
        @elseif($activeTab === 'consumable-categories')
            @livewire(\App\Livewire\Consumables\ConsumableCategoryManager::class, key('settings-consumable-categories'))
        @endif
    </div>
</div>
