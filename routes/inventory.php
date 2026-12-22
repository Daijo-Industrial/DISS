<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Inventory & Assets Routes
|--------------------------------------------------------------------------
|
| Routes for the standalone IT Asset Console (ITAM), maintenance reports,
| consumables, and asset settings.
|
| RECOMMENDED PERMISSIONS:
| - inventory.view
| - inventory.manage
|
| RECOMMENDED ROLES: admin, super-admin, inventory, operations
|
*/

Route::middleware('auth')->group(function () {
    Route::get('assets/dashboard', \App\Livewire\Assets\AssetDashboard::class)->name('assets.dashboard');
    Route::get('assets/manage', \App\Livewire\Assets\AssetManager::class)->name('assets.manage');
    Route::get('assets/settings', \App\Livewire\Assets\AssetSettings::class)->name('assets.settings');
    Route::get('assets/maintenance-reports', \App\Livewire\Assets\AssetMaintenanceReportManager::class)->name('assets.maintenance-reports');
    Route::get('assets/scan/{tag}', function (string $tag) {
        $asset = \App\Models\Asset::where('asset_tag', trim($tag))->first();
        if (! $asset) {
            return redirect()->route('assets.manage')
                ->with('itam_error', 'No asset found with tag "' . $tag . '".');
        }

        return redirect()->route('assets.show', $asset->id);
    })->name('assets.scan');
    Route::get('assets/{id}', \App\Livewire\Assets\AssetShow::class)->name('assets.show');
    Route::get('consumables/manage', \App\Livewire\Consumables\ConsumableManager::class)->name('consumables.manage');

    // Legacy master-data routes redirected into tabbed Asset Settings (named routes preserved)
    Route::redirect('assets/categories', 'assets/settings?tab=categories')->name('assets.categories');
    Route::redirect('assets/component-types', 'assets/settings?tab=component-types')->name('assets.component-types');
    Route::redirect('locations/manage', 'assets/settings?tab=locations')->name('locations.manage');
    Route::redirect('consumables/categories', 'assets/settings?tab=consumable-categories')->name('consumables.categories');
});
