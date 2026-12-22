<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetLocation;
use App\Models\User;
use App\Models\AssetComponent;
use App\Models\ComponentType;
use App\Infrastructure\Persistence\Eloquent\Models\Department;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AssetManagerTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_asset_with_it_fields()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $category = AssetCategory::create(['name' => 'Server Hardware']);
        $location = AssetLocation::create(['name' => 'Datacenter A']);
        $department = Department::create([
            'name' => 'IT Department',
            'code' => 'IT',
            'dept_no' => '123',
            'is_office' => true
        ]);

        Livewire::test(\App\Livewire\Assets\AssetManager::class)
            ->set('form.name', 'IT Web Server')
            ->set('form.brand', 'Dell')
            ->set('form.category_id', $category->id)
            ->set('form.status', 'in_stock')
            ->set('form.location_id', $location->id)
            ->set('form.ip_address', '192.168.1.100')
            ->set('form.username', 'web-admin')
            ->set('form.purpose', 'Web Server hosting intranet')
            ->set('form.os', 'Ubuntu 22.04 LTS')
            ->set('form.department_id', $department->id)
            ->call('store')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('assets', [
            'name' => 'IT Web Server',
            'ip_address' => '192.168.1.100',
            'username' => 'web-admin',
            'department_id' => $department->id,
        ]);
    }

    public function test_can_manage_asset_components_and_service_records()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $category = AssetCategory::create(['name' => 'Laptops']);
        $asset = Asset::create([
            'name' => 'IT Laptop',
            'brand' => 'Lenovo',
            'asset_tag' => 'IT-LAP-2026-001',
            'category_id' => $category->id,
            'status' => 'in_stock',
        ]);

        $compType = ComponentType::create([
            'category' => 'hardware',
            'name' => 'Memory',
        ]);

        // Test AssetShow Livewire component
        Livewire::test(\App\Livewire\Assets\AssetShow::class, ['id' => $asset->id])
            ->set('componentType', 'hardware')
            ->set('componentTypeName', 'Memory')
            ->set('componentName', '16GB DDR4')
            ->set('componentBrand', 'Crucial')
            ->call('saveComponent')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('asset_components', [
            'asset_id' => $asset->id,
            'component_type' => 'hardware',
            'type_name' => 'Memory',
            'name' => '16GB DDR4',
        ]);

        // Log a service record
        Livewire::test(\App\Livewire\Assets\AssetShow::class, ['id' => $asset->id])
            ->set('serviceRequestedBy', 'John Doe')
            ->set('serviceAction', 'replacement')
            ->set('serviceComponentType', 'hardware')
            ->set('serviceOldPart', '16GB DDR4')
            ->set('serviceNewTypeName', 'Memory')
            ->set('serviceNewName', '32GB DDR4')
            ->set('serviceNewBrand', 'Corsair')
            ->call('saveService')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('asset_service_records', [
            'asset_id' => $asset->id,
            'requested_by' => 'John Doe',
            'action' => 'replacement',
            'old_part' => '16GB DDR4',
            'new_name' => '32GB DDR4',
        ]);

        $record = \App\Models\AssetServiceRecord::first();

        // Apply service record
        Livewire::test(\App\Livewire\Assets\AssetShow::class, ['id' => $asset->id])
            ->call('applyService', $record->id)
            ->assertHasNoErrors();

        // The component should be replaced
        $this->assertDatabaseHas('asset_components', [
            'asset_id' => $asset->id,
            'name' => '32GB DDR4',
            'brand' => 'Corsair',
        ]);

        // The service record should be marked as applied
        $this->assertNotNull($record->refresh()->action_date);
    }

    public function test_asset_show_tabs_and_maintenance_reports_load()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $category = AssetCategory::create(['name' => 'Laptops']);
        $asset = Asset::create([
            'name' => 'Hub Laptop',
            'asset_tag' => 'IT-LAP-2026-099',
            'category_id' => $category->id,
            'status' => 'in_stock',
        ]);

        \App\Models\AssetMaintenanceReport::create([
            'document_number' => 'MIR/261222/001',
            'asset_id' => $asset->id,
        ]);

        Livewire::test(\App\Livewire\Assets\AssetShow::class, ['id' => $asset->id])
            ->assertStatus(200)
            ->assertSet('activeTab', 'overview')
            ->call('setTab', 'maintenance')
            ->assertSet('activeTab', 'maintenance')
            ->assertSee('MIR/261222/001');
    }

    public function test_asset_settings_tabs_and_component_type_composite_uniqueness()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        Livewire::test(\App\Livewire\Assets\AssetSettings::class)
            ->assertStatus(200)
            ->assertSet('activeTab', 'categories')
            ->call('setTab', 'component-types')
            ->assertSet('activeTab', 'component-types');

        // Same name allowed across hardware and software
        ComponentType::create(['category' => 'hardware', 'name' => 'Firewall']);

        Livewire::test(\App\Livewire\Assets\ComponentTypeManager::class)
            ->set('category', 'software')
            ->set('name', 'Firewall')
            ->call('store')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('component_types', [
            'category' => 'software',
            'name' => 'Firewall',
        ]);
    }

    public function test_asset_import_creates_assets_lookups_and_skips_duplicates()
    {
        $category = AssetCategory::create(['name' => 'Laptops']);
        Asset::create([
            'name' => 'Existing Laptop',
            'asset_tag' => 'IT-LAP-2026-001',
            'category_id' => $category->id,
            'status' => 'in_stock',
        ]);

        $import = new \App\Imports\AssetImport();
        $import->collection(collect([
            // Valid row with blank tag (auto-generated) and new location
            collect(['name' => 'New Laptop', 'category' => 'Laptops', 'asset_tag' => '', 'location' => 'HQ Floor 2', 'status' => 'In Stock']),
            // Valid row with new category
            collect(['name' => 'Rack Switch', 'category' => 'Networking', 'asset_tag' => 'IT-NET-2026-010', 'location' => 'Server Room']),
            // Duplicate tag (should skip)
            collect(['name' => 'Duplicate Laptop', 'category' => 'Laptops', 'asset_tag' => 'IT-LAP-2026-001']),
            // Missing required name (should skip)
            collect(['name' => '', 'category' => 'Laptops', 'asset_tag' => 'IT-LAP-2026-999']),
        ]));

        $this->assertSame(2, $import->importedCount);
        $this->assertSame(2, $import->skippedCount);
        $this->assertSame(1, $import->createdCategoriesCount);
        $this->assertSame(2, $import->createdLocationsCount);
        $this->assertDatabaseHas('assets', ['name' => 'New Laptop', 'asset_tag' => 'IT-LAP-2026-002']);
        $this->assertDatabaseHas('assets', ['name' => 'Rack Switch', 'asset_tag' => 'IT-NET-2026-010']);
        $this->assertDatabaseHas('asset_categories', ['name' => 'Networking']);
        $this->assertDatabaseHas('asset_locations', ['name' => 'HQ Floor 2']);
    }
}
