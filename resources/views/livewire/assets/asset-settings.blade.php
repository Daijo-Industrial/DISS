<div class="p-6 bg-gray-50 min-h-screen">
    <!-- Breadcrumb -->
    <nav class="text-sm text-gray-500 mb-3 flex items-center gap-2">
        <a href="{{ route('assets.dashboard') }}" class="hover:text-indigo-600 transition">Dashboard</a>
        <span>/</span>
        <span class="text-gray-800 font-medium">Settings</span>
    </nav>

    <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-800">Asset Settings</h1>
        <p class="text-gray-600">Manage lookup data for categories, component types, locations, and consumables.</p>
    </div>

    <!-- Tabs -->
    <div class="mb-6 border-b border-gray-200">
        <nav class="-mb-px flex flex-wrap gap-2" aria-label="Settings tabs">
            @php
                $tabs = [
                    'categories' => 'Asset Categories',
                    'component-types' => 'Component Types',
                    'locations' => 'Locations',
                    'consumable-categories' => 'Consumable Categories',
                ];
            @endphp
            @foreach($tabs as $key => $label)
                <button
                    type="button"
                    wire:click="setTab('{{ $key }}')"
                    class="px-4 py-2.5 text-sm font-semibold border-b-2 transition cursor-pointer {{ $activeTab === $key ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}"
                >
                    {{ $label }}
                </button>
            @endforeach
        </nav>
    </div>

    <!-- Active Tab Content (mount only active child to prevent query/pagination collisions) -->
    <div>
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
