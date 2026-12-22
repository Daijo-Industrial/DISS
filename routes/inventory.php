<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Inventory & Assets Routes
|--------------------------------------------------------------------------
|
| Routes for managing inventory, stock, and asset tracking.
| Includes master tinta (ink), master inventory, and maintenance inventory.
|
| RECOMMENDED PERMISSIONS:
| - inventory.view
| - inventory.create
| - inventory.update
| - inventory.delete
| - inventory.manage-types
|
| RECOMMENDED ROLES: admin, super-admin, inventory, operations
|
*/

Route::middleware('auth')->group(function () {
    Route::get('assets/dashboard', \App\Livewire\Assets\AssetDashboard::class)->name('assets.dashboard');
    Route::get('assets/manage', \App\Livewire\Assets\AssetManager::class)->name('assets.manage');
    Route::get('assets/settings', \App\Livewire\Assets\AssetSettings::class)->name('assets.settings');
    Route::get('assets/maintenance-reports', \App\Livewire\Assets\AssetMaintenanceReportManager::class)->name('assets.maintenance-reports');
    Route::get('assets/{id}', \App\Livewire\Assets\AssetShow::class)->name('assets.show');
    Route::get('consumables/manage', \App\Livewire\Consumables\ConsumableManager::class)->name('consumables.manage');

    // Legacy master-data routes redirected into tabbed Asset Settings (named routes preserved)
    Route::redirect('assets/categories', 'assets/settings?tab=categories')->name('assets.categories');
    Route::redirect('assets/component-types', 'assets/settings?tab=component-types')->name('assets.component-types');
    Route::redirect('locations/manage', 'assets/settings?tab=locations')->name('locations.manage');
    Route::redirect('consumables/categories', 'assets/settings?tab=consumable-categories')->name('consumables.categories');
});
