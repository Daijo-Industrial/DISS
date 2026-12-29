<?php

namespace Tests\Feature;

use App\Enums\VehicleStatus;
use App\Infrastructure\Persistence\Eloquent\Models\Vehicle;
use App\Livewire\Vehicles\Form;
use App\Livewire\Vehicles\Form as VehicleForm;
use App\Livewire\Vehicles\Index as VehiclesIndex;
use App\Livewire\Vehicles\InspectionForm;
use App\Livewire\Vehicles\Operations as VehiclesOperations;
use App\Livewire\Vehicles\Radar as VehiclesRadar;
use App\Livewire\Vehicles\Scan as VehicleScan;
use App\Livewire\Vehicles\Show as VehicleShow;
use App\Models\ServiceRecord;
use App\Models\User;
use App\Models\VehicleDocument;
use App\Models\VehicleInspection;
use App\Notifications\VehicleDocumentExpiryNotification;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class VehicleInspectionAndComplianceTest extends TestCase
{
    use DatabaseTransactions;

    protected User $user;

    protected Vehicle $vehicle;

    protected Vehicle $truck;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        Permission::firstOrCreate(['name' => 'fleet.manage', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'fleet.view', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'fleet.inspect', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'fleet.documents', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'fleet.view-costs', 'guard_name' => 'web']);
        $this->user->givePermissionTo(['fleet.manage', 'fleet.view', 'fleet.inspect', 'fleet.documents', 'fleet.view-costs']);
        $this->actingAs($this->user);

        // Passenger vehicle (Primary for P2H inspections)
        $this->vehicle = Vehicle::create([
            'plate_number' => 'B 9999 DISS',
            'driver_name' => 'Ahmad Supir',
            'brand' => 'Toyota',
            'model' => 'Innova Zenix',
            'category' => 'passenger',
            'fuel_type' => 'petrol',
            'requires_kir' => false,
            'odometer' => 50000,
            'status' => VehicleStatus::ACTIVE,
        ]);

        // Commercial truck (For KIR and non-passenger restriction tests)
        $this->truck = Vehicle::create([
            'plate_number' => 'B 8888 TRK',
            'driver_name' => 'Pak Supir Truk',
            'brand' => 'Hino',
            'model' => 'Dutro 130 HD',
            'category' => 'commercial_truck',
            'fuel_type' => 'diesel',
            'requires_kir' => true,
            'odometer' => 75000,
            'status' => VehicleStatus::ACTIVE,
        ]);
    }

    public function test_vehicle_model_attributes_and_relationships()
    {
        $this->assertEquals('Mobil Penumpang / Kecil', $this->vehicle->category_label);
        $this->assertEquals('Bensin', $this->vehicle->fuel_type_label);
        $this->assertFalse($this->vehicle->requires_kir);
        $this->assertFalse($this->vehicle->is_out_on_trip);
        $this->assertStringContainsString('DKI Jakarta', $this->vehicle->region_name);

        $this->assertEquals('Truk / Mobil Gede', $this->truck->category_label);
        $this->assertEquals('Solar / Diesel', $this->truck->fuel_type_label);
        $this->assertTrue($this->truck->requires_kir);
    }

    public function test_vehicle_document_status_calculation()
    {
        // Expired KIR document on commercial truck
        $expiredDoc = VehicleDocument::create([
            'vehicle_id' => $this->truck->id,
            'document_type' => VehicleDocument::TYPE_KIR,
            'document_number' => 'KIR-TEST-001',
            'expired_date' => now()->subDays(5)->toDateString(),
        ]);

        $this->assertEquals('expired', $expiredDoc->status);
        $this->assertStringContainsString('Expired', $expiredDoc->status_label);

        // Upcoming STNK 1-year document (expiring in 10 days)
        $warningDoc = VehicleDocument::create([
            'vehicle_id' => $this->vehicle->id,
            'document_type' => VehicleDocument::TYPE_STNK_ANNUAL,
            'document_number' => 'STNK-TEST-001',
            'expired_date' => now()->addDays(10)->toDateString(),
        ]);

        $this->assertEquals('warning', $warningDoc->status);
        $this->assertStringContainsString('Perlu Diperpanjang', $warningDoc->status_label);

        // Safe STNK 5-year document (expiring in 200 days)
        $safeDoc = VehicleDocument::create([
            'vehicle_id' => $this->vehicle->id,
            'document_type' => VehicleDocument::TYPE_STNK_FIVE_YEAR,
            'document_number' => 'STNK5-TEST-001',
            'expired_date' => now()->addDays(200)->toDateString(),
        ]);

        $this->assertEquals('valid', $safeDoc->status);
    }

    public function test_p2h_checkout_and_checkin_lifecycle()
    {
        // 1. Perform Check-out (Pre-trip)
        Livewire::test(InspectionForm::class, ['vehicle' => $this->vehicle, 'type' => 'check_out'])
            ->set('driver_name', 'Ahmad Supir')
            ->set('created_by', 'Petugas GA')
            ->set('odometer', 50100)
            ->set('fuel_percentage', 100)
            ->set('trip_purpose', 'Kirim komponen ke pabrik Cikarang')
            ->set('severity', 'none')
            ->call('save')
            ->assertRedirect(route('vehicles.index'));

        $this->vehicle->refresh();
        $this->assertEquals(50100, $this->vehicle->odometer);
        $this->assertTrue($this->vehicle->is_out_on_trip);
        $this->assertNotNull($this->vehicle->activeCheckOut);
        $this->assertEquals('Petugas GA', $this->vehicle->activeCheckOut->created_by);

        $checkOutInspection = $this->vehicle->activeCheckOut;

        // 2. Perform Check-in (Post-trip)
        Livewire::test(InspectionForm::class, ['vehicle' => $this->vehicle, 'type' => 'check_in'])
            ->set('driver_name', 'Ahmad Supir')
            ->set('created_by', 'Petugas Malam')
            ->set('odometer', 50250) // 150 km traveled
            ->set('fuel_percentage', 75)
            ->set('severity', 'none')
            ->call('save')
            ->assertRedirect(route('vehicles.index'));

        $this->vehicle->refresh();
        $this->assertEquals(50250, $this->vehicle->odometer);
        $this->assertFalse($this->vehicle->is_out_on_trip);

        // Verify trip distance calculation and created_by
        $latestInspection = $this->vehicle->inspections()->latest()->first();
        $this->assertEquals('check_in', $latestInspection->inspection_type);
        $this->assertEquals('Petugas Malam', $latestInspection->created_by);
        $this->assertEquals(150, $latestInspection->trip_distance);
        $this->assertEquals($checkOutInspection->id, $latestInspection->parent_inspection_id);
    }

    public function test_critical_defect_grounds_vehicle_to_maintenance()
    {
        Livewire::test(InspectionForm::class, ['vehicle' => $this->vehicle, 'type' => 'check_out'])
            ->set('driver_name', 'Ahmad Supir')
            ->set('created_by', 'Petugas Bengkel')
            ->set('trip_purpose', 'Uji kelayakan jalan')
            ->set('odometer', 50300)
            ->set('fuel_percentage', 100)
            ->set('checklist.brake_lights.status', 'issue')
            ->set('checklist.brake_lights.notes', 'Lampu rem mati total')
            ->set('severity', 'critical_grounded')
            ->set('defect_notes', 'Lampu rem mati total, kabel putus')
            ->call('save')
            ->assertRedirect(route('vehicles.index'));

        $this->vehicle->refresh();
        $this->assertEquals(VehicleStatus::MAINTENANCE, $this->vehicle->status);
    }

    public function test_p2h_inspection_supports_photos_per_point_and_optional_defect_notes()
    {
        Storage::fake('public');

        $photo1 = UploadedFile::fake()->image('headlight_crack.jpg');
        $photo2 = UploadedFile::fake()->image('headlight_close.jpg');
        $photoTire = UploadedFile::fake()->image('tire_tread.jpg');

        Livewire::test(InspectionForm::class, ['vehicle' => $this->vehicle, 'type' => 'check_out'])
            ->set('driver_name', 'Ahmad Supir')
            ->set('created_by', 'Petugas Lapangan')
            ->set('trip_purpose', 'Operasional antar divisi')
            ->set('odometer', 50400)
            ->set('fuel_percentage', 90)
            ->set('checklist.headlights.status', 'issue')
            ->set('checklist.headlights.notes', 'Mika lampu depan retak halus')
            ->set('point_photos.headlights', [$photo1, $photo2])
            ->set('checklist.tires.notes', 'Tekanan angin 35 psi')
            ->set('point_photos.tires', [$photoTire])
            ->set('severity', 'minor')
            ->set('defect_notes', null) // Uraian temuan is optional even when severity is minor
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('vehicles.index'));

        $inspection = $this->vehicle->inspections()->latest()->first();
        $this->assertNotNull($inspection);
        $this->assertEquals('minor', $inspection->severity);
        $this->assertEquals('Petugas Lapangan', $inspection->created_by);
        $this->assertNull($inspection->defect_notes);

        $checklistResults = $inspection->checklist_results;
        $this->assertEquals('issue', $checklistResults['headlights']['status']);
        $this->assertEquals('Mika lampu depan retak halus', $checklistResults['headlights']['notes']);
        $this->assertCount(2, $checklistResults['headlights']['photos']);
        $this->assertEquals('Tekanan angin 35 psi', $checklistResults['tires']['notes']);
        $this->assertCount(1, $checklistResults['tires']['photos']);

        // Check storage has stored the files
        Storage::disk('public')->assertExists($checklistResults['headlights']['photos'][0]);
        Storage::disk('public')->assertExists($checklistResults['headlights']['photos'][1]);
        Storage::disk('public')->assertExists($checklistResults['tires']['photos'][0]);
    }

    public function test_check_reminders_command_notifies_recipients()
    {
        Notification::fake();
        $this->user->forceFill(['is_super_admin' => true])->save();

        // Buat dokumen yang akan expired 5 hari lagi
        $doc = VehicleDocument::create([
            'vehicle_id' => $this->truck->id,
            'document_type' => VehicleDocument::TYPE_KIR,
            'document_number' => 'KIR-ALERTER-1',
            'expired_date' => now()->addDays(5)->toDateString(),
        ]);

        $this->artisan('fleet:check-reminders')
            ->assertSuccessful();

        Notification::assertSentTo(
            $this->user,
            VehicleDocumentExpiryNotification::class,
            function ($notification) use ($doc) {
                return $notification->document->id === $doc->id;
            }
        );
    }

    public function test_vehicle_form_validation_and_category_kir_auto_toggle()
    {
        $this->user->forceFill(['is_super_admin' => true])->save();

        Livewire::test(VehicleForm::class)
            ->assertSet('category', 'passenger')
            ->assertSet('requires_kir', false)
            ->set('category', 'commercial_truck')
            ->assertSet('requires_kir', true)
            ->set('plate_number', 'B 8888 NEW')
            ->set('driver_name', 'Budi Santoso')
            ->set('brand', 'Isuzu')
            ->set('model', 'Giga')
            ->set('fuel_type', 'diesel')
            ->set('odometer', 12000)
            ->set('status', 'active')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('vehicles', [
            'plate_number' => 'B 8888 NEW',
            'category' => 'commercial_truck',
            'fuel_type' => 'diesel',
            'requires_kir' => 1,
            'brand' => 'Isuzu',
            'model' => 'Giga',
        ]);
    }

    public function test_indonesian_plate_number_standard_validation_and_auto_normalization()
    {
        $this->user->forceFill(['is_super_admin' => true])->save();

        // 1. Invalid plate number format should fail regex validation
        Livewire::test(VehicleForm::class)
            ->set('plate_number', 'INVALID_PLATE')
            ->call('save')
            ->assertHasErrors(['plate_number' => 'regex']);

        Livewire::test(VehicleForm::class)
            ->set('plate_number', 'B 0123 XYZ') // Cannot start with 0
            ->call('save')
            ->assertHasErrors(['plate_number' => 'regex']);

        // 2. Unspaced or lowercase plate should be auto-normalized into standard Indonesian format (B 1234 XYZ)
        Livewire::test(VehicleForm::class)
            ->set('plate_number', 'b1234xyz')
            ->set('category', 'passenger')
            ->set('fuel_type', 'petrol')
            ->set('status', 'active')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('vehicles', [
            'plate_number' => 'B 1234 XYZ',
        ]);

        // 3. Enforce uniqueness: duplicate plate number fails real-time and save validation
        Livewire::test(VehicleForm::class)
            ->set('plate_number', 'b1234xyz')
            ->assertHasErrors(['plate_number' => 'unique'])
            ->set('category', 'passenger')
            ->set('fuel_type', 'petrol')
            ->set('status', 'active')
            ->call('save')
            ->assertHasErrors(['plate_number' => 'unique']);

        // 4. Editing vehicle allows keeping its own plate number
        $createdVehicle = Vehicle::where('plate_number', 'B 1234 XYZ')->firstOrFail();
        Livewire::test(VehicleForm::class, ['vehicle' => $createdVehicle])
            ->set('driver_name', 'Supir Update')
            ->call('save')
            ->assertHasNoErrors();

        // 5. Blur validation methods (validatePlateNumber and validateOnly) work without MethodNotFoundException
        Livewire::test(VehicleForm::class)
            ->set('plate_number', 'B 9999 DISS')
            ->call('validatePlateNumber')
            ->assertHasErrors(['plate_number' => 'unique']);

        Livewire::test(VehicleForm::class)
            ->set('plate_number', 'B 9999 DISS')
            ->call('validateOnly', 'plate_number')
            ->assertHasErrors(['plate_number' => 'unique']);

        Livewire::test(VehicleForm::class)
            ->set('plate_number', 'b 2345 abc')
            ->call('validatePlateNumber')
            ->assertHasNoErrors(['plate_number'])
            ->assertSet('plate_number', 'B 2345 ABC');
    }

    public function test_vehicle_uuid_primary_key_generated_automatically()
    {
        $newVehicle = Vehicle::create([
            'plate_number' => 'D 5678 GHI',
            'driver_name' => 'Budi',
            'category' => 'passenger',
            'fuel_type' => 'petrol',
            'status' => VehicleStatus::ACTIVE,
        ]);

        $this->assertIsString($newVehicle->id);
        $this->assertEquals(36, strlen($newVehicle->id));
        $this->assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/', $newVehicle->id);
    }

    public function test_vehicle_show_generates_qr_code_with_uuid_payload()
    {
        $this->user->forceFill(['is_super_admin' => true])->save();

        $component = Livewire::test(VehicleShow::class, ['vehicle' => $this->vehicle])
            ->assertSet('showQrModal', false)
            ->call('openQrModal')
            ->assertSet('showQrModal', true);

        $this->assertNotNull($component->get('qrCodeBase64'));
        $this->assertNotEmpty($component->get('qrCodeBase64'));

        $component->call('closeQrModal')
            ->assertSet('showQrModal', false);
    }

    public function test_inspection_form_auto_detects_and_switches_type()
    {
        // When vehicle is in pool, default is check_out
        $this->assertFalse($this->vehicle->is_out_on_trip);
        $component = Livewire::test(InspectionForm::class, ['vehicle' => $this->vehicle]);
        $component->assertSet('type', 'check_out');

        // Can switch to check_in seamlessly
        $component->call('switchType', 'check_in')
            ->assertSet('type', 'check_in');

        // And switch back to check_out
        $component->call('switchType', 'check_out')
            ->assertSet('type', 'check_out');
    }

    public function test_vehicles_index_operational_tabs_filtering()
    {
        $this->user->forceFill(['is_super_admin' => true])->save();

        $component = Livewire::test(VehiclesIndex::class);

        // Default tab is 'all'
        $component->assertSet('operationalTab', 'all')
            ->assertSee($this->vehicle->plate_number);

        // Filter 'in_pool' (our vehicle is not checked out, so it is in pool)
        $component->call('setOperationalTab', 'in_pool')
            ->assertSet('operationalTab', 'in_pool')
            ->assertSee($this->vehicle->plate_number);

        // Filter 'on_trip' (our vehicle is in pool, so on_trip should not show it)
        $component->call('setOperationalTab', 'on_trip')
            ->assertSet('operationalTab', 'on_trip')
            ->assertDontSee($this->vehicle->plate_number);

        // Filter 'maintenance'
        $component->call('setOperationalTab', 'maintenance')
            ->assertSet('operationalTab', 'maintenance')
            ->assertDontSee($this->vehicle->plate_number);
    }

    public function test_vehicle_profile_photo_upload_in_form_and_cockpit_management()
    {
        Storage::fake('public');
        $this->user->forceFill(['is_super_admin' => true])->save();

        // 1. Upload photo via Vehicle Form
        $profilePhoto = UploadedFile::fake()->image('innova_front.jpg');

        Livewire::test(VehicleForm::class)
            ->set('plate_number', 'B 7777 FTO')
            ->set('driver_name', 'Joko')
            ->set('brand', 'Toyota')
            ->set('model', 'Innova Zenix')
            ->set('category', 'passenger')
            ->set('fuel_type', 'petrol')
            ->set('status', 'active')
            ->set('photo', $profilePhoto)
            ->call('save')
            ->assertHasNoErrors();

        $newVehicle = Vehicle::where('plate_number', 'B 7777 FTO')->first();
        $this->assertNotNull($newVehicle);
        $this->assertNotNull($newVehicle->image_path);
        $this->assertNotNull($newVehicle->image_url);
        Storage::disk('public')->assertExists($newVehicle->image_path);

        // 2. Change / Upload photo via Vehicle Show Cockpit
        $newCockpitPhoto = UploadedFile::fake()->image('innova_new.jpg');

        Livewire::test(VehicleShow::class, ['vehicle' => $newVehicle])
            ->call('openPhotoModal')
            ->assertSet('showPhotoModal', true)
            ->set('new_photo', $newCockpitPhoto)
            ->call('saveVehiclePhoto')
            ->assertHasNoErrors()
            ->assertSet('showPhotoModal', false);

        $newVehicle->refresh();
        Storage::disk('public')->assertExists($newVehicle->image_path);

        // 3. Test lightbox toggle
        Livewire::test(VehicleShow::class, ['vehicle' => $newVehicle])
            ->call('openLightbox')
            ->assertSet('showLightbox', true)
            ->call('closeLightbox')
            ->assertSet('showLightbox', false);

        // 4. Delete photo via Vehicle Show Cockpit
        Livewire::test(VehicleShow::class, ['vehicle' => $newVehicle])
            ->call('deleteVehiclePhoto')
            ->assertHasNoErrors();

        $newVehicle->refresh();
        $this->assertNull($newVehicle->image_path);
        $this->assertNull($newVehicle->image_url);
    }

    public function test_vehicle_qr_scanner_page_and_resolution()
    {
        // 1. HTTP GET route to scanner page requires authentication
        $response = $this->actingAs($this->user)->get(route('vehicles.scan'));
        $response->assertStatus(200);
        $response->assertSee('Pindai QR Stiker Armada');

        // 2. Resolve raw UUID string
        Livewire::actingAs($this->user)
            ->test(VehicleScan::class)
            ->call('resolve', (string) $this->vehicle->id)
            ->assertRedirect(route('vehicles.inspect', ['vehicle' => $this->vehicle->id]));

        // 3. Resolve QR containing URL with UUID
        $urlWithUuid = 'https://diss.daijo.co.id/vehicles/' . $this->vehicle->id . '/inspect';
        Livewire::actingAs($this->user)
            ->test(VehicleScan::class)
            ->call('resolve', $urlWithUuid)
            ->assertRedirect(route('vehicles.inspect', ['vehicle' => $this->vehicle->id]));
    }

    public function test_vehicle_qr_scanner_manual_search_and_invalid_codes()
    {
        // 1. Resolve by plate number
        Livewire::actingAs($this->user)
            ->test(VehicleScan::class)
            ->set('manualInput', 'b9999diss')
            ->call('searchManual')
            ->assertRedirect(route('vehicles.inspect', ['vehicle' => $this->vehicle->id]));

        // 2. Resolve by vehicle details (model, brand, driver name, partial plate)
        Livewire::actingAs($this->user)
            ->test(VehicleScan::class)
            ->set('manualInput', 'Innova')
            ->call('searchManual')
            ->assertRedirect(route('vehicles.inspect', ['vehicle' => $this->vehicle->id]));

        Livewire::actingAs($this->user)
            ->test(VehicleScan::class)
            ->set('manualInput', '9999')
            ->call('searchManual')
            ->assertRedirect(route('vehicles.inspect', ['vehicle' => $this->vehicle->id]));

        // 3. Search by UUID in manual search is explicitly disallowed
        Livewire::actingAs($this->user)
            ->test(VehicleScan::class)
            ->set('manualInput', (string) $this->vehicle->id)
            ->call('searchManual')
            ->assertSet('errorMessage', __('fleet.scanner.uuid_not_allowed'))
            ->assertNoRedirect();

        // 4. Non-existent vehicle returns error message and dispatches scan-failed
        Livewire::actingAs($this->user)
            ->test(VehicleScan::class)
            ->call('resolve', '00000000-0000-0000-0000-000000000000')
            ->assertSet('errorMessage', "Armada dengan kode/plat '00000000-0000-0000-0000-000000000000' tidak ditemukan dalam sistem DISS.")
            ->assertDispatched('scan-failed');

        // 5. Empty input returns generic error and dispatches scan-failed
        Livewire::actingAs($this->user)
            ->test(VehicleScan::class)
            ->call('resolve', '')
            ->assertSet('errorMessage', __('fleet.scanner.not_found_alert'))
            ->assertDispatched('scan-failed');

        // 6. Camera QR scan resolve() does NOT fallback to plate number or vehicle details
        Livewire::actingAs($this->user)
            ->test(VehicleScan::class)
            ->call('resolve', $this->vehicle->plate_number)
            ->assertSet('errorMessage', "Armada dengan kode/plat '{$this->vehicle->plate_number}' tidak ditemukan dalam sistem DISS.")
            ->assertDispatched('scan-failed')
            ->assertNoRedirect();
    }

    public function test_user_with_fleet_manage_permission_has_full_management_access()
    {
        Permission::firstOrCreate(['name' => 'fleet.manage', 'guard_name' => 'web']);
        $managerUser = User::factory()->create();
        $managerUser->givePermissionTo('fleet.manage');

        // 1. VehiclesIndex has canManage = true, canInspect = false (no quick action P2H buttons or scan button)
        Livewire::actingAs($managerUser)
            ->test(VehiclesIndex::class)
            ->assertSet('canManage', true)
            ->assertSet('canInspect', false)
            ->assertSee(__('fleet.index.add_vehicle'))
            ->assertSee('Operasional Harian')
            ->assertDontSee(__('fleet.index.scan_qr'))
            ->assertDontSee('P2H Check-out →');

        // 2. VehicleShow has canManage = true, canInspect = false (no primary check-in/out button, but can view inspection logs)
        Livewire::actingAs($managerUser)
            ->test(VehicleShow::class, ['vehicle' => $this->vehicle])
            ->assertSet('canManage', true)
            ->assertSet('canInspect', false)
            ->assertDontSee(__('fleet.show.btn_checkout'))
            ->assertDontSee(__('fleet.show.btn_checkin'))
            ->assertSee(__('fleet.show.inspections_title'));

        // 3. VehicleForm can create new vehicle
        Livewire::actingAs($managerUser)
            ->test(VehicleForm::class)
            ->assertSet('canManage', true)
            ->set('plate_number', 'B 5555 MGR')
            ->set('category', 'passenger')
            ->set('fuel_type', 'petrol')
            ->set('status', 'active')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('vehicles', ['plate_number' => 'B 5555 MGR']);
    }

    public function test_user_without_fleet_manage_permission_cannot_create_or_delete_vehicle()
    {
        Permission::firstOrCreate(['name' => 'fleet.view', 'guard_name' => 'web']);
        $viewerUser = User::factory()->create();
        $viewerUser->givePermissionTo('fleet.view');

        // 1. Cannot delete vehicle
        Livewire::actingAs($viewerUser)
            ->test(VehiclesIndex::class)
            ->assertSet('canManage', false)
            ->assertDontSee('Registrasi Armada')
            ->call('deleteVehicle', $this->vehicle->id)
            ->assertStatus(403);

        // 2. Cannot access vehicle create form
        Livewire::actingAs($viewerUser)
            ->test(VehicleForm::class)
            ->assertStatus(403);

        // 3. VehicleShow has canManage = false
        Livewire::actingAs($viewerUser)
            ->test(VehicleShow::class, ['vehicle' => $this->vehicle])
            ->assertSet('canManage', false);
    }

    public function test_p2h_photos_and_documents_render_with_lightbox_triggers()
    {
        $this->user->forceFill(['is_super_admin' => true])->save();

        // Create an inspection with checklist photos and defect photos
        VehicleInspection::create([
            'vehicle_id' => $this->vehicle->id,
            'inspection_type' => 'check_out',
            'driver_name' => 'Budi',
            'odometer' => 50100,
            'fuel_percentage' => 80,
            'checklist_results' => [
                'headlights' => [
                    'title' => 'Lampu Depan',
                    'status' => 'good',
                    'notes' => 'Kondisi jernih',
                    'photos' => ['vehicles/inspections/points/test_headlight.jpg'],
                ],
            ],
            'defect_photos' => ['vehicles/inspections/defects/test_defect.jpg'],
            'severity' => 'none',
            'inspector_id' => $this->user->id,
        ]);

        $component = Livewire::actingAs($this->user)
            ->test(VehicleShow::class, ['vehicle' => $this->vehicle, 'tab' => 'inspections']);

        // Assert Lightbox dispatch event is present in the rendered HTML
        $component->assertSeeHtml('$dispatch(\'open-lightbox\'');
        $component->assertSeeHtml('test_headlight.jpg');
        $component->assertSeeHtml('test_defect.jpg');
    }

    public function test_user_locale_switching_and_persistence()
    {
        // 1. Initially user locale is null, default locale is 'id'
        $this->assertNull($this->user->locale);
        $this->assertEquals('id', app()->getLocale());

        // 2. Switch to English
        $response = $this->actingAs($this->user)->get(route('locale.switch', 'en'));
        $response->assertRedirect();
        $this->assertEquals('en', session('locale'));
        $this->assertEquals('en', $this->user->fresh()->locale);

        // 3. Switch back to Indonesian
        $response = $this->actingAs($this->user)->get(route('locale.switch', 'id'));
        $response->assertRedirect();
        $this->assertEquals('id', session('locale'));
        $this->assertEquals('id', $this->user->fresh()->locale);
    }

    public function test_vehicle_domain_localization_in_indonesian_and_english()
    {
        // Indonesian (Default)
        app()->setLocale('id');
        $this->assertEquals('Mobil Penumpang / Kecil', $this->vehicle->category_label);
        $this->assertEquals('Bensin', $this->vehicle->fuel_type_label);
        $this->assertEquals('Truk / Mobil Gede', $this->truck->category_label);
        $this->assertEquals('Solar / Diesel', $this->truck->fuel_type_label);

        $doc = new VehicleDocument([
            'document_type' => 'kir',
            'expired_date' => now()->addDays(10),
        ]);
        $this->assertEquals('Uji Berkala KIR', $doc->type_label);
        $this->assertStringContainsString('Perlu Diperpanjang', $doc->status_label);

        $inspection = new VehicleInspection([
            'severity' => VehicleInspection::SEVERITY_NONE,
        ]);
        $this->assertEquals('Aman (Fit to Drive)', $inspection->severity_label);

        // Verify P2H form renders Indonesian
        Livewire::actingAs($this->user)
            ->test(InspectionForm::class, ['vehicle' => $this->vehicle, 'type' => 'check_out'])
            ->assertSee('1. Data Perjalanan')
            ->assertSee('Driver & Info Awal')
            ->assertSee('Lanjut ke Checklist Fisik')
            ->assertSee('Operasional Kantor')
            ->assertSee('Kunjungan Lapangan / Proyek');

        // Verify Daily Operations and Live Radar render Indonesian
        Livewire::actingAs($this->user)
            ->test(VehiclesOperations::class)
            ->assertSee('Operasional Harian')
            ->assertSee('Log Operasional Harian')
            ->assertSee('Hari Ini');

        Livewire::actingAs($this->user)
            ->test(VehiclesRadar::class)
            ->assertSee('Live Operational Radar')
            ->assertSee('Diperbarui');

        $this->assertEquals('Dalam Perawatan', __('fleet.statuses.maintenance'));
        $this->assertEquals('Terjual', __('fleet.statuses.sold'));
        $this->assertStringContainsString('Catatan Keberangkatan Lama Belum Terselesaikan', __('fleet.operations.orphan_alert_title', ['count' => 3]));

        // English (Switched)
        app()->setLocale('en');
        $this->assertEquals('Passenger Car / Small', $this->vehicle->category_label);
        $this->assertEquals('Petrol / Gasoline', $this->vehicle->fuel_type_label);
        $this->assertEquals('Commercial Truck / Heavy', $this->truck->category_label);
        $this->assertEquals('Diesel', $this->truck->fuel_type_label);
        $this->assertEquals('Periodic KIR Inspection', $doc->type_label);
        $this->assertStringContainsString('Renewal Due', $doc->status_label);
        $this->assertEquals('Safe (Fit to Drive)', $inspection->severity_label);
        $this->assertEquals('In Maintenance', __('fleet.statuses.maintenance'));
        $this->assertEquals('Sold', __('fleet.statuses.sold'));
        $this->assertStringContainsString('Unresolved Historical Checkouts', __('fleet.operations.orphan_alert_title', ['count' => 3]));

        // Verify P2H form renders English
        Livewire::actingAs($this->user)
            ->test(InspectionForm::class, ['vehicle' => $this->vehicle, 'type' => 'check_out'])
            ->assertSee('1. Trip Info')
            ->assertSee('Driver & Initial Info')
            ->assertSee('Proceed to Physical Checklist')
            ->assertSee('Office Operations')
            ->assertSee('Field / Project Visit');

        // Verify Daily Operations and Live Radar render English
        Livewire::actingAs($this->user)
            ->test(VehiclesOperations::class)
            ->assertSee('Daily Operations')
            ->assertSee('Daily Operational Log')
            ->assertSee('Today');

        Livewire::actingAs($this->user)
            ->test(VehiclesRadar::class)
            ->assertSee('Live Operational Radar')
            ->assertSee('Updated');

        // Reset back to id
        app()->setLocale('id');
    }

    public function test_vehicle_legal_documents_lifecycle_lightbox_and_storage_cleanup()
    {
        Storage::fake('public');
        Permission::firstOrCreate(['name' => 'fleet.manage', 'guard_name' => 'web']);
        $this->user->givePermissionTo('fleet.manage');

        // 1. Invalid mime type is rejected
        $invalidFile = UploadedFile::fake()->create('script.sh', 50, 'application/x-sh');
        Livewire::actingAs($this->user)
            ->test(VehicleShow::class, ['vehicle' => $this->vehicle, 'tab' => 'documents'])
            ->call('openDocModal', VehicleDocument::TYPE_KIR)
            ->set('doc_type', VehicleDocument::TYPE_KIR)
            ->set('doc_number', 'KIR-TEST-001')
            ->set('expired_date', now()->addMonths(6)->toDateString())
            ->set('attachment', $invalidFile)
            ->call('saveDocument')
            ->assertHasErrors(['attachment' => 'mimes']);

        // 2. Valid image upload succeeds and stores file
        $validImage = UploadedFile::fake()->image('kir_scan.jpg');
        Livewire::actingAs($this->user)
            ->test(VehicleShow::class, ['vehicle' => $this->vehicle, 'tab' => 'documents'])
            ->call('openDocModal', VehicleDocument::TYPE_KIR)
            ->set('doc_type', VehicleDocument::TYPE_KIR)
            ->set('doc_number', 'KIR-TEST-001')
            ->set('expired_date', now()->addMonths(6)->toDateString())
            ->set('attachment', $validImage)
            ->call('saveDocument')
            ->assertHasNoErrors()
            ->assertSet('showDocModal', false);

        $savedDoc = VehicleDocument::where('vehicle_id', $this->vehicle->id)
            ->where('document_number', 'KIR-TEST-001')
            ->first();

        $this->assertNotNull($savedDoc);
        $this->assertNotNull($savedDoc->attachment_path);
        Storage::disk('public')->assertExists($savedDoc->attachment_path);
        $this->assertTrue($savedDoc->is_image_attachment);
        $this->assertEquals('Uji Berkala KIR', $savedDoc->document_type_label);
        $this->assertNotEmpty($savedDoc->attachment_url);

        // 3. Tab view renders lightbox trigger and document details
        $component = Livewire::actingAs($this->user)
            ->test(VehicleShow::class, ['vehicle' => $this->vehicle, 'tab' => 'documents']);
        $component->assertSeeHtml('$dispatch(\'open-lightbox\'');
        $component->assertSee('KIR-TEST-001');

        // 4. Delete document unlinks physical file from storage disk
        $attachmentPath = $savedDoc->attachment_path;
        Livewire::actingAs($this->user)
            ->test(VehicleShow::class, ['vehicle' => $this->vehicle, 'tab' => 'documents'])
            ->call('deleteDocument', $savedDoc->id)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('vehicle_documents', ['id' => $savedDoc->id]);
        Storage::disk('public')->assertMissing($attachmentPath);

        // 5. User without fleet.manage permission cannot delete document
        $newDoc = VehicleDocument::create([
            'vehicle_id' => $this->vehicle->id,
            'document_type' => VehicleDocument::TYPE_OTHER,
            'document_number' => 'DOC-READONLY',
            'expired_date' => now()->addYear(),
        ]);

        $viewerUser = User::factory()->create();
        $viewerUser->givePermissionTo('fleet.view');
        Livewire::actingAs($viewerUser)
            ->test(VehicleShow::class, ['vehicle' => $this->vehicle, 'tab' => 'documents'])
            ->call('deleteDocument', $newDoc->id)
            ->assertStatus(403);
    }

    public function test_vehicle_unified_stnk_creation_and_synchronization()
    {
        Storage::fake('public');
        Permission::firstOrCreate(['name' => 'fleet.manage', 'guard_name' => 'web']);
        $this->user->givePermissionTo('fleet.manage');

        $annualDate = now()->addYear()->toDateString();
        $fiveYearDate = now()->addYears(5)->toDateString();

        // 1. Initial registration: no existing STNK, is_initial_stnk is true, last_renewed_date is null
        $initComponent = Livewire::actingAs($this->user)
            ->test(VehicleShow::class, ['vehicle' => $this->vehicle, 'tab' => 'documents'])
            ->call('openDocModal', VehicleDocument::TYPE_STNK)
            ->assertSet('is_initial_stnk', true)
            ->assertSet('renew_five_year', true)
            ->assertSet('last_renewed_date', null);

        // Validation fails if dates are empty
        $initComponent->set('doc_number', 'STNK-001/JK/2026')
            ->set('stnk_annual_expired_date', '')
            ->set('stnk_five_year_expired_date', '')
            ->call('saveDocument')
            ->assertHasErrors(['stnk_annual_expired_date', 'stnk_five_year_expired_date']);

        // 2. Successful initial creation saves both stnk_annual and stnk_five_year with null last_renewed_date
        $stnkScan = UploadedFile::fake()->image('stnk_scan.jpg');

        $initComponent->set('doc_number', 'STNK-001/JK/2026')
            ->set('stnk_annual_expired_date', $annualDate)
            ->set('stnk_five_year_expired_date', $fiveYearDate)
            ->set('attachment', $stnkScan)
            ->call('saveDocument')
            ->assertHasNoErrors()
            ->assertSet('showDocModal', false);

        $annualDoc = VehicleDocument::where('vehicle_id', $this->vehicle->id)
            ->where('document_type', VehicleDocument::TYPE_STNK_ANNUAL)
            ->first();

        $fiveYearDoc = VehicleDocument::where('vehicle_id', $this->vehicle->id)
            ->where('document_type', VehicleDocument::TYPE_STNK_FIVE_YEAR)
            ->first();

        $this->assertNotNull($annualDoc);
        $this->assertNotNull($fiveYearDoc);
        $this->assertNull($annualDoc->last_renewed_date);
        $this->assertNull($fiveYearDoc->last_renewed_date);
        $this->assertEquals($annualDate, $annualDoc->expired_date->toDateString());
        $this->assertEquals($fiveYearDate, $fiveYearDoc->expired_date->toDateString());
        Storage::disk('public')->assertExists($annualDoc->attachment_path);

        // 3. Document Tab renders unified STNK card with both dates
        $tabComponent = Livewire::actingAs($this->user)
            ->test(VehicleShow::class, ['vehicle' => $this->vehicle, 'tab' => 'documents']);
        $tabComponent->assertSee('STNK-001/JK/2026');
        $tabComponent->assertSee(__('fleet.show.stnk_card_title'));
        $tabComponent->assertSee(__('fleet.show.stnk_annual_label'));
        $tabComponent->assertSee(__('fleet.show.stnk_five_year_label'));

        // 4. Subsequent Routine Renewal: is_initial_stnk is false, last_renewed_date defaults to today
        $renewalPaymentDate = now()->subDays(2)->toDateString();
        $expectedNextAnnual = now()->subDays(2)->addYear()->toDateString();

        $renewalComponent = Livewire::actingAs($this->user)
            ->test(VehicleShow::class, ['vehicle' => $this->vehicle, 'tab' => 'documents'])
            ->call('openDocModal', 'stnk')
            ->assertSet('is_initial_stnk', false)
            ->assertSet('renew_five_year', false)
            ->assertSet('doc_number', 'STNK-001/JK/2026')
            ->assertSet('last_renewed_date', now()->toDateString())
            // Simulate changing the payment date to test auto-calculation of next 1-year tax
            ->set('last_renewed_date', $renewalPaymentDate)
            ->assertSet('stnk_annual_expired_date', $expectedNextAnnual);

        // Save routine renewal (only stnk_annual is renewed, 5-year plate is retained)
        $renewalComponent->call('saveDocument')
            ->assertHasNoErrors()
            ->assertSet('showDocModal', false);

        $latestAnnual = VehicleDocument::where('vehicle_id', $this->vehicle->id)
            ->where('document_type', VehicleDocument::TYPE_STNK_ANNUAL)
            ->latest('id')
            ->first();

        $this->assertEquals($expectedNextAnnual, $latestAnnual->expired_date->toDateString());
        $this->assertEquals($renewalPaymentDate, $latestAnnual->last_renewed_date->toDateString());
        // 5-Year STNK was NOT duplicated
        $this->assertEquals(1, VehicleDocument::where('vehicle_id', $this->vehicle->id)->where('document_type', VehicleDocument::TYPE_STNK_FIVE_YEAR)->count());

        // 5. deleteDocument on one record preserves the attachment for sibling STNK records
        Livewire::actingAs($this->user)
            ->test(VehicleShow::class, ['vehicle' => $this->vehicle, 'tab' => 'documents'])
            ->call('deleteDocument', $annualDoc->id)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('vehicle_documents', ['id' => $annualDoc->id]);
        $this->assertDatabaseHas('vehicle_documents', ['id' => $fiveYearDoc->id]);
        Storage::disk('public')->assertExists($fiveYearDoc->attachment_path);

        // 6. deleteStnk cleans up all remaining STNK records and unlinks file
        Livewire::actingAs($this->user)
            ->test(VehicleShow::class, ['vehicle' => $this->vehicle, 'tab' => 'documents'])
            ->call('deleteStnk')
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('vehicle_documents', ['vehicle_id' => $this->vehicle->id, 'document_type' => VehicleDocument::TYPE_STNK_FIVE_YEAR]);
        Storage::disk('public')->assertMissing($fiveYearDoc->attachment_path);
    }

    public function test_inspector_role_can_access_scanner_and_submit_p2h(): void
    {
        $inspector = User::factory()->create();
        $inspector->givePermissionTo(['fleet.view', 'fleet.inspect']);

        // 1. Can access scanner
        Livewire::actingAs($inspector)
            ->test(VehicleScan::class)
            ->assertOk()
            ->call('resolve', (string) $this->vehicle->id)
            ->assertRedirect(route('vehicles.inspect', ['vehicle' => $this->vehicle->id]));

        // 2. Can submit P2H inspection and gets redirected to vehicles.index
        Livewire::actingAs($inspector)
            ->test(InspectionForm::class, ['vehicle' => $this->vehicle, 'type' => 'check_out'])
            ->set('driver_name', 'Inspector Budi')
            ->set('created_by', 'Inspector Budi')
            ->set('trip_purpose', 'Patroli area industri')
            ->set('odometer', 50600)
            ->set('fuel_percentage', 95)
            ->set('severity', 'none')
            ->call('save')
            ->assertRedirect(route('vehicles.index'));

        // 3. Vehicles index shows scan button with standby CTA for inspector
        Livewire::actingAs($inspector)
            ->test(VehiclesIndex::class)
            ->assertSet('canInspect', true)
            ->assertSet('canManage', false)
            ->assertSee(__('fleet.index.scan_qr'));
    }

    public function test_inspector_cannot_access_sensitive_documents_or_service_costs(): void
    {
        $inspector = User::factory()->create();
        $inspector->givePermissionTo(['fleet.view', 'fleet.inspect']);

        // Create a legal document and a service record with cost
        VehicleDocument::create([
            'vehicle_id' => $this->vehicle->id,
            'document_type' => VehicleDocument::TYPE_STNK_ANNUAL,
            'document_number' => 'SECRET-STNK-999',
            'expired_date' => now()->addYear(),
        ]);

        ServiceRecord::create([
            'vehicle_id' => $this->vehicle->id,
            'service_date' => now()->subDays(5),
            'workshop' => 'Bengkel Resmi Hino',
            'odometer' => 49500,
            'total_cost' => 2500000,
        ]);

        // 1. VehicleShow defaults ?tab=documents back to inspections for inspector
        $component = Livewire::actingAs($inspector)
            ->test(VehicleShow::class, ['vehicle' => $this->vehicle, 'tab' => 'documents'])
            ->assertSet('canViewDocuments', false)
            ->assertSet('canViewCosts', false)
            ->assertSet('tab', 'inspections')
            ->assertDontSee('SECRET-STNK-999');

        // 2. Calling setTab('documents') also falls back to inspections
        $component->call('setTab', 'documents')
            ->assertSet('tab', 'inspections')
            ->assertDontSee('SECRET-STNK-999');

        // 3. Viewing services tab hides financial figures
        $component->call('setTab', 'services')
            ->assertSet('tab', 'services')
            ->assertSee('Bengkel Resmi Hino')
            ->assertDontSee('Rp 2.500.000');
    }

    public function test_manager_retains_full_visibility_and_management_access(): void
    {
        $manager = User::factory()->create();
        $manager->givePermissionTo(['fleet.manage']);

        // Create a service record with cost
        ServiceRecord::create([
            'vehicle_id' => $this->vehicle->id,
            'service_date' => now()->subDays(2),
            'workshop' => 'Bengkel Authorized',
            'odometer' => 49800,
            'total_cost' => 1750000,
        ]);

        Livewire::actingAs($manager)
            ->test(VehicleShow::class, ['vehicle' => $this->vehicle, 'tab' => 'services'])
            ->assertSet('canManage', true)
            ->assertSet('canViewDocuments', true)
            ->assertSet('canViewCosts', true)
            ->assertSee('Rp 1.750.000')
            ->assertSee(__('fleet.show.btn_add_service'))
            ->assertSee(__('fleet.show.btn_edit_vehicle'));
    }

    public function test_p2h_validation_requires_trip_purpose_and_created_by(): void
    {
        // 1. Missing trip_purpose and created_by should fail step 1 validation
        Livewire::test(InspectionForm::class, ['vehicle' => $this->vehicle, 'type' => 'check_out'])
            ->set('driver_name', 'Bambang supriyanto')
            ->set('created_by', '')
            ->set('trip_purpose', '')
            ->set('odometer', 50100)
            ->set('fuel_percentage', 100)
            ->call('nextStep')
            ->assertHasErrors(['created_by', 'trip_purpose'])
            ->assertSet('currentStep', 1);

        // 2. Fails save if missing trip_purpose or created_by
        Livewire::test(InspectionForm::class, ['vehicle' => $this->vehicle, 'type' => 'check_out'])
            ->set('driver_name', 'Bambang supriyanto')
            ->set('created_by', '')
            ->set('trip_purpose', '')
            ->set('odometer', 50100)
            ->set('fuel_percentage', 100)
            ->call('save')
            ->assertHasErrors(['created_by', 'trip_purpose']);
    }

    public function test_p2h_odometer_cannot_be_submitted_with_zero_default_value(): void
    {
        // 1. Vehicle with 0 km in database (default initial value) cannot submit with odometer 0
        $zeroVehicle = Vehicle::create([
            'plate_number' => 'B 1000 NUL',
            'driver_name' => 'Driver Baru',
            'brand' => 'Toyota',
            'model' => 'Calya',
            'category' => 'passenger',
            'fuel_type' => 'petrol',
            'requires_kir' => false,
            'odometer' => 0,
            'status' => VehicleStatus::ACTIVE,
        ]);

        // Attempting to advance step with default 0 odometer fails
        Livewire::test(InspectionForm::class, ['vehicle' => $zeroVehicle, 'type' => 'check_out'])
            ->set('driver_name', 'Driver Baru')
            ->set('created_by', 'SABAR BASUKI')
            ->set('trip_purpose', 'Uji Coba Armada Baru')
            ->set('odometer', 0)
            ->call('nextStep')
            ->assertHasErrors(['odometer'])
            ->assertSet('currentStep', 1);

        // Attempting to save with default 0 odometer fails and routes back to step 1
        Livewire::test(InspectionForm::class, ['vehicle' => $zeroVehicle, 'type' => 'check_out'])
            ->set('driver_name', 'Driver Baru')
            ->set('created_by', 'SABAR BASUKI')
            ->set('trip_purpose', 'Uji Coba Armada Baru')
            ->set('odometer', 0)
            ->call('save')
            ->assertHasErrors(['odometer'])
            ->assertSet('currentStep', 1);

        // Providing a valid > 0 odometer passes validation
        Livewire::test(InspectionForm::class, ['vehicle' => $zeroVehicle, 'type' => 'check_out'])
            ->set('driver_name', 'Driver Baru')
            ->set('created_by', 'SABAR BASUKI')
            ->set('trip_purpose', 'Uji Coba Armada Baru')
            ->set('odometer', 150)
            ->call('nextStep')
            ->assertHasNoErrors(['odometer'])
            ->assertSet('currentStep', 2);
    }

    public function test_driver_name_and_created_by_support_custom_and_configured_values(): void
    {
        $configuredDrivers = config('fleet.drivers');
        $this->assertContains('Bambang supriyanto', $configuredDrivers);
        $this->assertContains('Khumedi', $configuredDrivers);
        $this->assertContains('Endang', $configuredDrivers);

        config(['fleet.inspectors' => ['SABAR BASUKI']]);
        $configuredInspectors = config('fleet.inspectors');
        $this->assertNotEmpty($configuredInspectors);
        $this->assertContains('SABAR BASUKI', $configuredInspectors);

        // Verify HTML renders TomSelect dropdown markup for both driver and created_by
        Livewire::test(InspectionForm::class, ['vehicle' => $this->vehicle, 'type' => 'check_out'])
            ->assertSeeHtml('x-ref="driverSelect"')
            ->assertSeeHtml('x-ref="inspectorSelect"')
            ->assertSeeHtml('window.p2hDriverSelect')
            ->assertSeeHtml('window.p2hInspectorSelect')
            ->assertSee('SABAR BASUKI');

        // 1. Can submit using a configured driver name and configured inspector name
        Livewire::test(InspectionForm::class, ['vehicle' => $this->vehicle, 'type' => 'check_out'])
            ->set('driver_name', 'Bambang supriyanto')
            ->set('created_by', 'SABAR BASUKI')
            ->set('trip_purpose', 'Antar barang divisi produksi ke Plant 2')
            ->set('odometer', 50200)
            ->set('fuel_percentage', 85)
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('vehicles.index'));

        $inspection = $this->vehicle->inspections()->latest()->first();
        $this->assertEquals('Bambang supriyanto', $inspection->driver_name);
        $this->assertEquals('SABAR BASUKI', $inspection->created_by);
        $this->assertEquals('Antar barang divisi produksi ke Plant 2', $inspection->trip_purpose);

        // Verify master vehicle driver_name was NOT overwritten by inspection
        $this->vehicle->refresh();
        $this->assertEquals('Ahmad Supir', $this->vehicle->driver_name);

        // 2. Can submit with a custom typed driver name and custom created_by
        Livewire::test(InspectionForm::class, ['vehicle' => $this->vehicle, 'type' => 'check_in'])
            ->set('driver_name', 'Supir Rental Baru')
            ->set('created_by', 'Inspektor Khusus')
            ->set('trip_purpose', 'Kembali dari Plant 2')
            ->set('odometer', 50350)
            ->set('fuel_percentage', 60)
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('vehicles.index'));

        $checkIn = $this->vehicle->inspections()->latest()->first();
        $this->assertEquals('check_in', $checkIn->inspection_type);
        $this->assertEquals('Supir Rental Baru', $checkIn->driver_name);
        $this->assertEquals('Inspektor Khusus', $checkIn->created_by);

        // Verify master vehicle driver_name remains intact and is the default fallback
        $this->vehicle->refresh();
        $this->assertEquals('Ahmad Supir', $this->vehicle->driver_name);

        Livewire::test(InspectionForm::class, ['vehicle' => $this->vehicle, 'type' => 'check_out'])
            ->assertSet('driver_name', 'Ahmad Supir');

        // 3. User with fleet.manage CAN alter master vehicle driver_name via Vehicle Form
        Livewire::test(Form::class, ['vehicle' => $this->vehicle])
            ->set('driver_name', 'Driver Resmi Baru')
            ->call('save')
            ->assertHasNoErrors();

        $this->vehicle->refresh();
        $this->assertEquals('Driver Resmi Baru', $this->vehicle->driver_name);
    }

    public function test_p2h_inspection_strictly_restricted_to_passenger_category(): void
    {
        // 1. Direct InspectionForm mount aborts 403 on non-passenger vehicle
        Livewire::test(InspectionForm::class, ['vehicle' => $this->truck])
            ->assertStatus(403);

        // 2. Scanner resolve with truck UUID rejects with passenger_only error and scan-failed event
        Livewire::test(VehicleScan::class)
            ->call('resolve', (string) $this->truck->id)
            ->assertSet('errorMessage', __('fleet.scanner.passenger_only'))
            ->assertDispatched('scan-failed')
            ->assertNoRedirect();

        // 3. Scanner manual search with truck plate number rejects with passenger_only error
        Livewire::test(VehicleScan::class)
            ->set('manualInput', $this->truck->plate_number)
            ->call('searchManual')
            ->assertSet('errorMessage', __('fleet.scanner.passenger_only'))
            ->assertNoRedirect();

        // 4. Scanner selectVehicle with truck ID rejects with passenger_only error
        Livewire::test(VehicleScan::class)
            ->call('selectVehicle', (string) $this->truck->id)
            ->assertSet('errorMessage', __('fleet.scanner.passenger_only'))
            ->assertNoRedirect();

        // 5. Scanner recent list only returns passenger vehicles
        Livewire::test(VehicleScan::class)
            ->assertSee($this->vehicle->plate_number)
            ->assertDontSee($this->truck->plate_number);

        // 6. VehiclesIndex defaults to passenger category, hiding truck and showing passenger
        Livewire::test(VehiclesIndex::class)
            ->assertSet('category', 'passenger')
            ->assertSee($this->vehicle->plate_number)
            ->assertDontSee($this->truck->plate_number)
            ->assertSeeHtml(route('vehicles.inspect', ['vehicle' => $this->vehicle, 'type' => 'check_out']));

        // When category is changed to all, both vehicles are visible, but only passenger has P2H link
        Livewire::test(VehiclesIndex::class)
            ->set('category', 'all')
            ->assertSee($this->vehicle->plate_number)
            ->assertSee($this->truck->plate_number)
            ->assertSeeHtml(route('vehicles.inspect', ['vehicle' => $this->vehicle, 'type' => 'check_out']))
            ->assertDontSeeHtml(route('vehicles.inspect', ['vehicle' => $this->truck, 'type' => 'check_out']));

        // 7. VehicleShow cockpit view does not show P2H button for truck
        Livewire::test(VehicleShow::class, ['vehicle' => $this->truck])
            ->assertDontSeeHtml(route('vehicles.inspect', ['vehicle' => $this->truck, 'type' => 'check_out']));

        // But shows P2H button for passenger vehicle
        Livewire::test(VehicleShow::class, ['vehicle' => $this->vehicle])
            ->assertSeeHtml(route('vehicles.inspect', ['vehicle' => $this->vehicle, 'type' => 'check_out']));
    }

    public function test_sold_and_retired_vehicles_are_excluded_from_active_index_and_available_in_sold_tab(): void
    {
        // 1. Create a sold vehicle and a retired vehicle
        $soldVehicle = Vehicle::create([
            'plate_number' => 'B 1111 SOLD',
            'driver_name' => 'Eks Supir',
            'brand' => 'Daihatsu',
            'model' => 'Xenia',
            'category' => 'passenger',
            'fuel_type' => 'petrol',
            'requires_kir' => false,
            'odometer' => 120000,
            'status' => VehicleStatus::SOLD,
            'sold_at' => now()->subMonths(2)->toDateString(),
        ]);

        $retiredVehicle = Vehicle::create([
            'plate_number' => 'B 2222 RET',
            'driver_name' => 'Eks Supir 2',
            'brand' => 'Suzuki',
            'model' => 'APV',
            'category' => 'passenger',
            'fuel_type' => 'petrol',
            'requires_kir' => false,
            'odometer' => 180000,
            'status' => VehicleStatus::RETIRED,
        ]);

        $this->assertTrue($soldVehicle->is_sold);

        // 2. Active index view (operationalTab = 'all') does NOT show sold or retired vehicles
        Livewire::test(VehiclesIndex::class)
            ->assertSet('operationalTab', 'all')
            ->assertSee($this->vehicle->plate_number)
            ->assertDontSee($soldVehicle->plate_number)
            ->assertDontSee($retiredVehicle->plate_number);

        // 3. In-pool tab does NOT show sold or retired vehicles
        Livewire::test(VehiclesIndex::class)
            ->call('setOperationalTab', 'in_pool')
            ->assertSee($this->vehicle->plate_number)
            ->assertDontSee($soldVehicle->plate_number)
            ->assertDontSee($retiredVehicle->plate_number);

        // 4. Viewer without canManage cannot access sold tab
        $viewerUser = User::factory()->create();
        $viewerUser->givePermissionTo('fleet.view');

        Livewire::actingAs($viewerUser)
            ->test(VehiclesIndex::class)
            ->assertDontSeeHtml('<option value="sold">')
            ->call('setOperationalTab', 'sold')
            ->assertSet('operationalTab', 'all') // Rejected from setting sold tab
            ->assertDontSee($soldVehicle->plate_number);

        // 5. Manager with canManage can see sold tab with counter and access sold/retired units
        Livewire::actingAs($this->user)
            ->test(VehiclesIndex::class)
            ->assertSeeHtml('<option value="sold">')
            ->call('setOperationalTab', 'sold')
            ->assertSet('operationalTab', 'sold')
            ->assertSee($soldVehicle->plate_number)
            ->assertSee($retiredVehicle->plate_number)
            ->assertDontSee($this->vehicle->plate_number) // Active unit not in sold tab
            ->assertSee('Terjual')
            ->assertSee('Purnatugas')
            // Sold units never show P2H inspection button
            ->assertDontSeeHtml(route('vehicles.inspect', ['vehicle' => $soldVehicle, 'type' => 'check_out']));
    }

    public function test_inspector_can_explicitly_specify_p2h_checked_at_timestamp_with_initial_now(): void
    {
        $nowFormatted = now()->format('Y-m-d\TH:i');

        // 1. Initial value is now() and requires checked_at
        $component = Livewire::actingAs($this->user)
            ->test(InspectionForm::class, ['vehicle' => $this->vehicle, 'type' => 'check_out'])
            ->assertSet('checked_at', $nowFormatted);

        $component->set('checked_at', '')
            ->call('nextStep')
            ->assertHasErrors(['checked_at' => 'required']);

        // 2. Inspector explicitly specifies check-out timestamp (e.g. 08:30 morning trip)
        $explicitCheckOutTime = '2026-10-05T08:30';
        $component->set('driver_name', 'Ahmad Supir')
            ->set('created_by', 'Inspektor GA Pagi')
            ->set('checked_at', $explicitCheckOutTime)
            ->set('odometer', 50120)
            ->set('fuel_percentage', 90)
            ->set('trip_purpose', 'Kunjungan supplier di Kawasan KIIC Karawang')
            ->set('severity', 'none')
            ->call('save')
            ->assertRedirect(route('vehicles.index'));

        $this->vehicle->refresh();
        $this->assertTrue($this->vehicle->is_out_on_trip);
        $checkOut = $this->vehicle->activeCheckOut;
        $this->assertNotNull($checkOut);
        $this->assertEquals('2026-10-05 08:30:00', $checkOut->checked_at->format('Y-m-d H:i:s'));

        // 3. Views show the explicit check-out timestamp instead of created_at
        Livewire::actingAs($this->user)
            ->test(VehicleShow::class, ['vehicle' => $this->vehicle])
            ->assertSeeHtml('08:30 WIB');

        Livewire::actingAs($this->user)
            ->test(VehiclesIndex::class)
            ->assertSeeHtml('08:30 WIB');

        // 4. Check-in stepper displays parent explicit checkout time
        $checkInComponent = Livewire::actingAs($this->user)
            ->test(InspectionForm::class, ['vehicle' => $this->vehicle, 'type' => 'check_in'])
            ->assertSeeHtml('08:30');

        // 5. Inspector explicitly specifies check-in timestamp (e.g. 17:45 sore)
        $explicitCheckInTime = '2026-10-05T17:45';
        $checkInComponent->set('driver_name', 'Ahmad Supir')
            ->set('created_by', 'Satpam Pos 1')
            ->set('checked_at', $explicitCheckInTime)
            ->set('odometer', 50280)
            ->set('fuel_percentage', 70)
            ->set('severity', 'none')
            ->call('save')
            ->assertRedirect(route('vehicles.index'));

        $this->vehicle->refresh();
        $this->assertFalse($this->vehicle->is_out_on_trip);

        $checkIn = $this->vehicle->inspections()->where('inspection_type', 'check_in')->first();
        $this->assertNotNull($checkIn);
        $this->assertEquals('2026-10-05 17:45:00', $checkIn->checked_at->format('Y-m-d H:i:s'));
        $this->assertEquals(160, $checkIn->trip_distance);

        // 6. Inspections tab displays both explicit timestamps
        Livewire::actingAs($this->user)
            ->test(VehicleShow::class, ['vehicle' => $this->vehicle, 'tab' => 'inspections'])
            ->assertSeeHtml('08:30')
            ->assertSeeHtml('17:45');

        // 7. Fallback behavior: if checked_at is null, access safely falls back to created_at
        $legacy = new VehicleInspection;
        $legacy->created_at = now()->subDays(2);
        $this->assertEquals($legacy->created_at->toDateTimeString(), $legacy->checked_at->toDateTimeString());
    }

    public function test_inspection_form_fuel_presets_removed_and_index_filters_initially_hidden(): void
    {
        // 1. Inspection form has numeric input and range slider, but no quick presets
        Livewire::actingAs($this->user)
            ->test(InspectionForm::class, ['vehicle' => $this->vehicle, 'type' => 'check_out'])
            ->assertDontSeeHtml('wire:click="$set(\'fuel_percentage\'')
            ->assertDontSee('Preset:')
            ->assertSeeHtml('type="range"')
            ->assertSeeHtml('wire:model.live.debounce.300ms="fuel_percentage"');

        // 2. Vehicles index view initially hides available filters, removes Baris label, uses status dropdown, and provides selectable table sorting
        Livewire::actingAs($this->user)
            ->test(VehiclesIndex::class)
            ->assertSeeHtml('showFilters: false')
            ->assertSeeHtml('@click="showFilters = !showFilters"')
            ->assertSeeHtml('x-show="showFilters && viewMode === \'grid\'"')
            ->assertDontSee('Baris:')
            ->assertSeeHtml('10 / hal')
            ->assertSeeHtml('wire:model.live="operationalTab"')
            ->assertSeeHtml('wire:click="sortBy(\'plate_number\')"');
    }

    public function test_vehicle_show_permanent_two_column_cockpit_and_paired_p2h_journeys(): void
    {
        // 1. Initial mount has permanent two-column layout and default catalog back link
        $component = Livewire::actingAs($this->user)
            ->test(VehicleShow::class, ['vehicle' => $this->vehicle]);

        $component->assertSeeHtml('max-w-7xl')
            ->assertDontSeeHtml('max-w-xl')
            ->assertDontSee('Buka Detail')
            ->assertSee(__('fleet.show.inspections_title'))
            ->assertSee(__('fleet.show.empty_inspections'))
            ->assertSee(__('fleet.show.back_to_index'));

        // 1b. Contextual back links when coming from operations or radar
        Livewire::actingAs($this->user)
            ->test(VehicleShow::class, ['vehicle' => $this->vehicle, 'from' => 'operations'])
            ->assertSee(__('fleet.show.back_to_operations'))
            ->assertSeeHtml(route('vehicles.operations'));

        Livewire::actingAs($this->user)
            ->test(VehicleShow::class, ['vehicle' => $this->vehicle, 'from' => 'radar'])
            ->assertSee(__('fleet.show.back_to_radar'))
            ->assertSeeHtml(route('vehicles.radar'));

        // 2. Tab switching updates tab property
        $component->call('setTab', 'documents')
            ->assertSet('tab', 'documents')
            ->call('setTab', 'services')
            ->assertSet('tab', 'services')
            ->call('setTab', 'inspections')
            ->assertSet('tab', 'inspections');

        // 3. Mounting with explicit tab query param opens that tab
        Livewire::actingAs($this->user)
            ->test(VehicleShow::class, ['vehicle' => $this->vehicle, 'tab' => 'services'])
            ->assertSet('tab', 'services');

        // 4. Paired P2H journeys render properly with driver, delta distance, and search filtering
        $checkOut = VehicleInspection::create([
            'vehicle_id' => $this->vehicle->id,
            'inspection_type' => 'check_out',
            'driver_name' => 'Bambang Sudirno',
            'trip_purpose' => 'Kunjungan Proyek Cikarang',
            'odometer' => 10000,
            'fuel_percentage' => 90,
            'checklist_results' => [],
            'severity' => 'none',
            'inspector_id' => $this->user->id,
            'checked_at' => now()->subHours(4),
        ]);

        $checkIn = VehicleInspection::create([
            'vehicle_id' => $this->vehicle->id,
            'parent_inspection_id' => $checkOut->id,
            'inspection_type' => 'check_in',
            'driver_name' => 'Bambang Sudirno',
            'trip_purpose' => 'Kunjungan Proyek Cikarang',
            'odometer' => 10085,
            'fuel_percentage' => 75,
            'checklist_results' => [],
            'severity' => 'minor',
            'defect_notes' => 'Baret halus pintu kiri belakang',
            'inspector_id' => $this->user->id,
            'checked_at' => now()->subHours(1),
        ]);

        $inspectionComponent = Livewire::actingAs($this->user)
            ->test(VehicleShow::class, ['vehicle' => $this->vehicle, 'tab' => 'inspections']);

        $inspectionComponent->assertSee(__('fleet.show.th_date_time'))
            ->assertSee(__('fleet.show.th_driver_purpose'))
            ->assertSee(__('fleet.show.th_distance_odo'))
            ->assertSee(__('fleet.show.th_fuel'))
            ->assertSee(__('fleet.show.th_status'))
            ->assertSee('Bambang Sudirno')
            ->assertSee('Kunjungan Proyek Cikarang')
            ->assertSeeHtml('+85 km')
            ->assertSeeHtml('90% → 75%')
            ->assertSee(__('fleet.inspection.severity_minor'))
            ->assertSee('Baret halus pintu kiri belakang');

        // 5. Live search filters by driver name and displays reset filter button when empty
        $inspectionComponent->set('p2hSearch', 'NonExistentDriver')
            ->assertDontSee('Bambang Sudirno')
            ->assertSee(__('fleet.show.no_filter_inspections'))
            ->assertSee(__('fleet.show.reset_filter'))
            ->call('resetP2hFilters')
            ->assertSee('Bambang Sudirno')
            ->set('p2hSearch', 'Bambang')
            ->assertSee('Bambang Sudirno');

        // 6. Defect toggle filters
        $inspectionComponent->set('p2hSearch', '')
            ->set('p2hDefect', 'defects_only')
            ->assertSee('Bambang Sudirno');

        // 7. Standalone Check-in (no parent check-out) renders cleanly without duplicating telemetry
        VehicleInspection::create([
            'vehicle_id' => $this->vehicle->id,
            'parent_inspection_id' => null,
            'inspection_type' => 'check_in',
            'driver_name' => 'Doni Saputra',
            'trip_purpose' => 'Pengembalian Langsung',
            'odometer' => 10200,
            'fuel_percentage' => 80,
            'checklist_results' => [],
            'severity' => 'none',
            'inspector_id' => $this->user->id,
            'checked_at' => now(),
        ]);

        $standaloneComponent = Livewire::actingAs($this->user)
            ->test(VehicleShow::class, ['vehicle' => $this->vehicle, 'tab' => 'inspections']);

        $standaloneComponent->assertSee('Doni Saputra')
            ->assertSee(__('fleet.show.direct_checkin'))
            ->assertSee(__('fleet.show.no_departure_data'));
    }

    public function test_vehicles_index_table_view_multi_select_category_and_status_filtering(): void
    {
        // Setup additional vehicles
        $pickup = Vehicle::create([
            'plate_number' => 'B 7777 PKP',
            'driver_name' => 'Supir Pickup',
            'brand' => 'Daihatsu',
            'model' => 'Gran Max',
            'category' => 'pickup',
            'fuel_type' => 'petrol',
            'requires_kir' => false,
            'odometer' => 30000,
            'status' => VehicleStatus::ACTIVE,
        ]);

        $tripVehicle = Vehicle::create([
            'plate_number' => 'B 6666 TRIP',
            'driver_name' => 'Supir Trip',
            'brand' => 'Toyota',
            'model' => 'Avanza',
            'category' => 'passenger',
            'fuel_type' => 'petrol',
            'requires_kir' => false,
            'odometer' => 45000,
            'status' => VehicleStatus::ACTIVE,
        ]);

        // Create active checkout for tripVehicle
        VehicleInspection::create([
            'vehicle_id' => $tripVehicle->id,
            'inspection_type' => 'check_out',
            'checked_at' => now()->subHours(2),
            'driver_name' => 'Supir Trip',
            'created_by' => 'Petugas GA',
            'trip_purpose' => 'Antar tamu VIP',
            'odometer' => 45000,
            'fuel_percentage' => 100,
            'checklist_results' => [],
            'severity' => 'none',
            'inspector_id' => $this->user->id,
        ]);

        $maintenanceVehicle = Vehicle::create([
            'plate_number' => 'B 5555 MNT',
            'driver_name' => 'Supir Bengkel',
            'brand' => 'Toyota',
            'model' => 'Calya',
            'category' => 'passenger',
            'fuel_type' => 'petrol',
            'requires_kir' => false,
            'odometer' => 60000,
            'status' => VehicleStatus::MAINTENANCE,
        ]);

        $component = Livewire::actingAs($this->user)
            ->test(VehiclesIndex::class);

        // 1. Initial default state: passenger category only and active operational statuses
        $component->assertSet('selectedCategories', ['passenger'])
            ->assertSet('category', 'passenger')
            ->assertSet('selectedStatuses', ['in_pool', 'on_trip', 'maintenance'])
            ->assertSet('operationalTab', 'all')
            ->assertSet('hasCustomCategory', false)
            ->assertSet('hasCustomStatus', false)
            ->assertSet('hasActiveFilters', false)
            ->assertDontSeeHtml('wire:click="resetFilters"')
            ->assertDontSeeHtml('bg-indigo-50 border-indigo-200 text-indigo-700 font-bold')
            ->assertSeeHtml('bg-slate-100 text-slate-600')
            ->assertSee($this->vehicle->plate_number)
            ->assertSee($tripVehicle->plate_number)
            ->assertSee($maintenanceVehicle->plate_number)
            ->assertDontSee($this->truck->plate_number)
            ->assertDontSee($pickup->plate_number);

        // 2. Select multiple categories: passenger & commercial_truck
        $component->set('selectedCategories', ['passenger', 'commercial_truck'])
            ->assertSet('category', 'custom')
            ->assertSet('hasCustomCategory', true)
            ->assertSet('hasActiveFilters', true)
            ->assertSeeHtml('wire:click="resetFilters"')
            ->assertSeeHtml('bg-indigo-50 border-indigo-200 text-indigo-700 font-bold')
            ->assertSee($this->vehicle->plate_number)
            ->assertSee($this->truck->plate_number)
            ->assertDontSee($pickup->plate_number);

        // 3. Select all categories helper
        $component->call('selectAllCategories')
            ->assertSet('category', 'all')
            ->assertSet('hasCustomCategory', true)
            ->assertSee($this->vehicle->plate_number)
            ->assertSee($this->truck->plate_number)
            ->assertSee($pickup->plate_number);

        // 4. Reset category filter helper
        $component->call('resetCategoryFilter')
            ->assertSet('selectedCategories', ['passenger'])
            ->assertSet('category', 'passenger')
            ->assertSet('hasCustomCategory', false)
            ->assertSee($this->vehicle->plate_number)
            ->assertDontSee($this->truck->plate_number)
            ->assertDontSee($pickup->plate_number);

        // 5. Status multi-select: in_pool and on_trip only (excludes maintenance)
        $component->set('selectedStatuses', ['in_pool', 'on_trip'])
            ->assertSet('operationalTab', 'custom')
            ->assertSee($this->vehicle->plate_number)
            ->assertSee($tripVehicle->plate_number)
            ->assertDontSee($maintenanceVehicle->plate_number);

        // 6. Status multi-select: maintenance only
        $component->set('selectedStatuses', ['maintenance'])
            ->assertSet('operationalTab', 'maintenance')
            ->assertSee($maintenanceVehicle->plate_number)
            ->assertDontSee($this->vehicle->plate_number)
            ->assertDontSee($tripVehicle->plate_number);

        // 7. Select all statuses and reset status filter
        $component->call('selectAllStatuses')
            ->assertSet('operationalTab', 'custom')
            ->assertSee($this->vehicle->plate_number)
            ->assertSee($tripVehicle->plate_number)
            ->assertSee($maintenanceVehicle->plate_number);

        $component->call('resetStatusFilter')
            ->assertSet('selectedStatuses', ['in_pool', 'on_trip', 'maintenance'])
            ->assertSet('operationalTab', 'all')
            ->assertSee($this->vehicle->plate_number)
            ->assertSee($tripVehicle->plate_number)
            ->assertSee($maintenanceVehicle->plate_number);

        // 8. Filters compose with search query and sorting
        $component->set('selectedCategories', ['passenger', 'commercial_truck'])
            ->set('q', 'TRK')
            ->assertSee($this->truck->plate_number)
            ->assertDontSee($this->vehicle->plate_number)
            ->assertDontSee($tripVehicle->plate_number);

        // 9. Table view contains interactive popover triggers and custom selection indicator
        $component->set('q', '')
            ->set('selectedCategories', ['passenger', 'commercial_truck'])
            ->set('selectedStatuses', ['in_pool', 'on_trip'])
            ->assertSeeHtml('catFilterOpen')
            ->assertSeeHtml('statusFilterOpen')
            ->assertSeeHtml('Filter Kategori')
            ->assertSeeHtml('Filter Status Armada')
            ->assertSeeHtml('Semua')
            ->assertSeeHtml('Reset')
            ->assertSeeHtml('wire:click="resetFilters"');

        // 10. resetFilters() resets both multi-select category and status
        $component->call('resetFilters')
            ->assertSet('selectedCategories', ['passenger'])
            ->assertSet('category', 'passenger')
            ->assertSet('selectedStatuses', ['in_pool', 'on_trip', 'maintenance'])
            ->assertSet('operationalTab', 'all')
            ->assertSet('q', '')
            ->assertSet('sort', 'updated_at')
            ->assertSet('dir', 'desc')
            ->assertDontSeeHtml('wire:click="resetFilters"');
    }

    public function test_vehicle_form_stepper_navigation_validation_and_submission(): void
    {
        $this->user->forceFill(['is_super_admin' => true])->save();

        $component = Livewire::actingAs($this->user)
            ->test(VehicleForm::class);

        // 1. Initial state: Step 1 active with total 3 steps
        $component->assertSet('currentStep', 1)
            ->assertSet('totalSteps', 3)
            ->assertSeeHtml('1. Identitas &amp; Status')
            ->assertSeeHtml('2. Kategori &amp; Regulasi')
            ->assertSeeHtml('3. Spesifikasi Teknis');

        // 2. Advancing without filling required plate number triggers Step 1 validation
        $component->call('nextStep')
            ->assertHasErrors(['plate_number' => 'required'])
            ->assertSet('currentStep', 1);

        // 3. Advancing with invalid plate number regex fails validation
        $component->set('plate_number', 'INVALID')
            ->call('nextStep')
            ->assertHasErrors(['plate_number' => 'regex'])
            ->assertSet('currentStep', 1);

        // 4. Fill valid Step 1 data and advance to Step 2
        $component->set('plate_number', 'b1111stp')
            ->set('driver_name', 'Supir Stepper')
            ->set('status', 'active')
            ->call('nextStep')
            ->assertHasNoErrors()
            ->assertSet('currentStep', 2)
            ->assertSet('plate_number', 'B 1111 STP');

        // 5. In Step 2: Selecting commercial_truck auto-toggles requires_kir
        $component->set('category', 'commercial_truck')
            ->assertSet('requires_kir', true)
            ->set('fuel_type', 'diesel')
            ->call('nextStep')
            ->assertHasNoErrors()
            ->assertSet('currentStep', 3);

        // 6. In Step 3: Navigating backward to Step 2
        $component->call('previousStep')
            ->assertSet('currentStep', 2);

        // 7. Jumping backward to Step 1 via goToStep(1)
        $component->call('goToStep', 1)
            ->assertSet('currentStep', 1);

        // 8. Jumping forward to Step 3 via goToStep(3) validates intermediate steps
        $component->call('goToStep', 3)
            ->assertHasNoErrors()
            ->assertSet('currentStep', 3);

        // 9. Complete Step 3 specs and submit form
        $component->set('brand', 'Hino')
            ->set('model', 'Dutro 130 HD')
            ->set('year', 2024)
            ->set('vin', 'MHF1234567890')
            ->set('odometer', 15000)
            ->call('save')
            ->assertHasNoErrors();

        $newVehicle = Vehicle::where('plate_number', 'B 1111 STP')->first();
        $this->assertNotNull($newVehicle);
        $this->assertEquals('Hino', $newVehicle->brand);
        $this->assertEquals('Dutro 130 HD', $newVehicle->model);
        $this->assertEquals('commercial_truck', $newVehicle->category);
        $this->assertEquals('diesel', $newVehicle->fuel_type);
        $this->assertTrue($newVehicle->requires_kir);
        $this->assertEquals(15000, $newVehicle->odometer);

        // 10. Non-manager editing mode has totalSteps = 1 and ignores forward navigation
        $viewerUser = User::factory()->create();
        $viewerUser->givePermissionTo('fleet.view');

        Livewire::actingAs($viewerUser)
            ->test(VehicleForm::class, ['vehicle' => $newVehicle])
            ->assertSet('canManage', false)
            ->assertSet('totalSteps', 1)
            ->assertSet('currentStep', 1)
            ->call('goToStep', 2)
            ->assertSet('currentStep', 1)
            ->call('nextStep')
            ->assertSet('currentStep', 1);
    }

    public function test_vehicles_index_orders_by_updated_at_descending_by_default(): void
    {
        $this->user->forceFill(['is_super_admin' => true])->save();

        // Ensure all existing vehicles have updated_at in the past
        Vehicle::query()->update(['updated_at' => now()->subHours(10)]);

        // 1. Create a newly added vehicle
        $newestVehicle = Vehicle::create([
            'plate_number' => 'B 3333 NEW',
            'driver_name' => 'Driver Baru',
            'brand' => 'Toyota',
            'model' => 'Veloz',
            'category' => 'passenger',
            'fuel_type' => 'petrol',
            'status' => VehicleStatus::ACTIVE,
            'odometer' => 1000,
        ]);
        Vehicle::where('id', $newestVehicle->id)->update(['updated_at' => now()->subMinutes(5)]);

        // Verify index defaults to sort = 'updated_at' and dir = 'desc'
        $component = Livewire::actingAs($this->user)
            ->test(VehiclesIndex::class)
            ->assertSet('sort', 'updated_at')
            ->assertSet('dir', 'desc');

        // Check that newest vehicle appears first in paginated vehicles
        $vehicles = $component->viewData('vehicles');
        $this->assertEquals($newestVehicle->id, $vehicles->first()->id);

        // 2. Updating an existing older vehicle moves it to the top
        Vehicle::where('id', $this->vehicle->id)->update(['updated_at' => now()]);

        $componentUpdated = Livewire::actingAs($this->user)
            ->test(VehiclesIndex::class);
        $vehiclesUpdated = $componentUpdated->viewData('vehicles');
        $this->assertEquals($this->vehicle->id, $vehiclesUpdated->first()->id);
    }

    public function test_p2h_form_mobile_ergonomics_progressive_disclosure_and_non_digital_fuel(): void
    {
        // 1. Step 1: Uniform linear vertical stack, non-digital fuel bar assistant, 48px touch targets
        $component = Livewire::actingAs($this->user)
            ->test(InspectionForm::class, ['vehicle' => $this->vehicle, 'type' => 'check_out'])
            ->assertSet('currentStep', 1)
            ->assertSeeHtml('min-h-[48px]')
            ->assertSeeHtml('totalBars: 8')
            ->assertSeeHtml('barOptions: [6, 8]')
            ->assertDontSeeHtml('4 Bar')
            ->assertDontSeeHtml('10 Bar')
            ->assertDontSeeHtml('12 Bar')
            ->assertSeeHtml('placeholder="Max"')
            ->assertSeeHtml('showBarHelper: true')
            ->assertSeeHtml('trip-purposes-datalist')
            ->assertSeeHtml('Operasional Kantor')
            ->assertSeeHtml('Kunjungan Lapangan / Proyek');

        // Diesel vehicle initializes showBarHelper to false
        $dieselVehicle = Vehicle::create([
            'plate_number' => 'B 8888 DSL',
            'driver_name' => 'Driver Diesel',
            'brand' => 'Toyota',
            'model' => 'Fortuner 2.8',
            'category' => 'passenger',
            'fuel_type' => 'diesel',
            'requires_kir' => false,
            'odometer' => 30000,
            'status' => VehicleStatus::ACTIVE,
        ]);
        Livewire::actingAs($this->user)
            ->test(InspectionForm::class, ['vehicle' => $dieselVehicle, 'type' => 'check_out'])
            ->assertSeeHtml('showBarHelper: false');

        // Fill Step 1 and proceed to Step 2 (supporting formatted odometer with thousand separator)
        $component->set('driver_name', 'Bambang supriyanto')
            ->set('created_by', 'SABAR BASUKI')
            ->set('checked_at', now()->format('Y-m-d\TH:i'))
            ->set('odometer', '50.500')
            ->set('fuel_percentage', 75)
            ->set('trip_purpose', 'Kunjungan Lapangan Pabrik')
            ->call('nextStep')
            ->assertSet('currentStep', 2)
            ->assertSet('odometer', 50500);

        // 2. Step 2: Progressive disclosure and haptic feedback
        $component->assertSeeHtml('navigator.vibrate')
            ->assertSeeHtml('showOptional')
            ->assertSeeHtml('Semua OK')
            ->assertSeeHtml('+ Tambah Catatan / Foto');

        // Set one defect item: should auto switch to issue and step 3 should default to minor severity
        $component->call('setChecklistStatus', 'headlights', 'issue')
            ->call('nextStep')
            ->assertSet('currentStep', 3);

        // 3. Step 3: Zero friction severity (default minor without mandatory grounding configuration)
        $component->assertSet('severity', 'minor')
            ->assertSeeHtml('showGroundingOption')
            ->assertSee('Status Kelayakan: Tetap Boleh Beroperasi (Minor)')
            ->assertSeeHtml('min-h-[52px]');
    }

    public function test_daily_operations_live_radar_displays_active_trips_with_elapsed_time(): void
    {
        $this->user->forceFill(['is_super_admin' => true])->save();

        // Create an active departure 2 hours ago
        VehicleInspection::create([
            'vehicle_id' => $this->vehicle->id,
            'inspector_id' => $this->user->id,
            'inspection_type' => VehicleInspection::TYPE_CHECK_OUT,
            'checked_at' => now()->subHours(2),
            'driver_name' => 'Budi Santoso',
            'trip_purpose' => 'Antar Tamu Direksi',
            'created_by' => 'Gate Security',
            'odometer' => 45000,
            'fuel_percentage' => 80,
            'checklist_results' => [],
            'severity' => VehicleInspection::SEVERITY_NONE,
        ]);

        $radarComponent = Livewire::actingAs($this->user)
            ->test(VehiclesRadar::class);

        // 1. Dedicated radar view shows Live Operational Radar
        $radarComponent->assertSeeHtml('Live Operational Radar')
            ->assertSee('Budi Santoso')
            ->assertSee('Antar Tamu Direksi')
            ->assertSee('Gate Security')
            ->assertSee('Berjalan 2 jam')
            ->assertDontSee('Check-In Sekarang')
            ->assertSeeHtml('wire:poll.30s');

        // 2. Count active trips in property strictly matches vehicle count
        $this->assertCount(1, $radarComponent->get('liveActiveTrips'));

        // 3. Ongoing trip is NOT duplicated in operations dayLog completed_trips
        $operationsComponent = Livewire::actingAs($this->user)
            ->test(VehiclesOperations::class);
        $dayLog = $operationsComponent->get('dayLog');
        $this->assertCount(0, $dayLog->completed_trips);
    }

    public function test_daily_operations_timeline_groups_paired_trips_and_defects_for_today_and_yesterday(): void
    {
        $this->user->forceFill(['is_super_admin' => true])->save();

        // Completed trip today: 50 km distance
        $todayOut = VehicleInspection::create([
            'vehicle_id' => $this->vehicle->id,
            'inspector_id' => $this->user->id,
            'inspection_type' => VehicleInspection::TYPE_CHECK_OUT,
            'checked_at' => now()->startOfDay()->addHours(8),
            'driver_name' => 'Driver Pagi',
            'trip_purpose' => 'Kirim Sample Hari Ini',
            'created_by' => 'Gate Security',
            'odometer' => 50000,
            'fuel_percentage' => 80,
            'checklist_results' => [],
            'severity' => VehicleInspection::SEVERITY_NONE,
        ]);

        VehicleInspection::create([
            'vehicle_id' => $this->vehicle->id,
            'inspector_id' => $this->user->id,
            'parent_inspection_id' => $todayOut->id,
            'inspection_type' => VehicleInspection::TYPE_CHECK_IN,
            'checked_at' => now()->startOfDay()->addHours(10)->addMinutes(30),
            'driver_name' => 'Driver Pagi',
            'trip_purpose' => 'Kirim Sample Hari Ini',
            'created_by' => 'Gate Security',
            'odometer' => 50050,
            'fuel_percentage' => 70,
            'checklist_results' => [],
            'severity' => VehicleInspection::SEVERITY_NONE,
        ]);

        // Completed trip yesterday: 120 km distance with minor defect
        $yesterdayOut = VehicleInspection::create([
            'vehicle_id' => $this->vehicle->id,
            'inspector_id' => $this->user->id,
            'inspection_type' => VehicleInspection::TYPE_CHECK_OUT,
            'checked_at' => now()->subDay()->startOfDay()->addHours(9),
            'driver_name' => 'Driver Kemarin',
            'trip_purpose' => 'Kunjungan Luar Kota Kemarin',
            'created_by' => 'Gate Security',
            'odometer' => 49800,
            'fuel_percentage' => 90,
            'checklist_results' => [],
            'severity' => VehicleInspection::SEVERITY_NONE,
        ]);

        VehicleInspection::create([
            'vehicle_id' => $this->vehicle->id,
            'inspector_id' => $this->user->id,
            'parent_inspection_id' => $yesterdayOut->id,
            'inspection_type' => VehicleInspection::TYPE_CHECK_IN,
            'checked_at' => now()->subDay()->startOfDay()->addHours(14),
            'driver_name' => 'Driver Kemarin',
            'trip_purpose' => 'Kunjungan Luar Kota Kemarin',
            'created_by' => 'Gate Security',
            'odometer' => 49920,
            'fuel_percentage' => 75,
            'checklist_results' => [],
            'severity' => VehicleInspection::SEVERITY_MINOR,
            'defect_notes' => 'Lampu sein kanan mati',
        ]);

        $component = Livewire::actingAs($this->user)
            ->test(VehiclesOperations::class);

        // 1. Initial dayLog is Today: Unified single-layer card with integrated footer ledger (no accordion toggle)
        $todayLog = $component->get('dayLog');
        $this->assertTrue($todayLog->is_today);
        $this->assertEquals(1, $todayLog->total_trips);
        $this->assertEquals(50, $todayLog->total_distance);
        $this->assertEquals(0, $todayLog->total_defects);
        $component->assertSee('+50 km')
            ->assertSee('50,000 → 50,050 km')
            ->assertSee('BBM 70%')
            ->assertSee('Gate Security')
            ->assertSee(__('fleet.operations.view_vehicle'))
            ->assertSee('Kirim Sample Hari Ini')
            ->assertDontSee(__('fleet.operations.view_telemetry'))
            ->assertDontSee(__('fleet.operations.hide_telemetry'));

        // 2. Switch to Yesterday: Unified card displays defect text note cleanly without accordion
        $component->call('setDatePreset', 'yesterday');
        $yesterdayLog = $component->get('dayLog');
        $this->assertTrue($yesterdayLog->is_yesterday);
        $this->assertEquals(1, $yesterdayLog->total_trips);
        $this->assertEquals(120, $yesterdayLog->total_distance);
        $this->assertEquals(1, $yesterdayLog->total_defects);
        $component->assertSee('Lampu sein kanan mati')
            ->assertSee('+120 km')
            ->assertSee('49,800 → 49,920 km')
            ->assertSee('BBM 75%')
            ->assertSee('Kunjungan Luar Kota Kemarin')
            ->assertDontSee(__('fleet.operations.defect_findings'));
    }

    public function test_daily_operations_date_filtering_and_navigation(): void
    {
        $this->user->forceFill(['is_super_admin' => true])->save();

        $component = Livewire::actingAs($this->user)
            ->test(VehiclesOperations::class);

        // 1. Initial state is today
        $this->assertEquals(now()->toDateString(), $component->get('selectedDate'));
        $this->assertTrue($component->get('isToday'));
        $this->assertFalse($component->get('canGoNextDay'));

        // 2. Go to previous day
        $component->call('previousDay');
        $this->assertEquals(now()->subDay()->toDateString(), $component->get('selectedDate'));
        $this->assertTrue($component->get('isYesterday'));
        $this->assertTrue($component->get('canGoNextDay'));

        // 3. Go to next day (returns to today)
        $component->call('nextDay');
        $this->assertEquals(now()->toDateString(), $component->get('selectedDate'));
        $this->assertTrue($component->get('isToday'));

        // 4. Switch date preset to yesterday
        $component->call('setDatePreset', 'yesterday');
        $this->assertEquals(now()->subDay()->toDateString(), $component->get('selectedDate'));

        // 5. Switch back to today
        $component->call('setDatePreset', 'today');
        $this->assertEquals(now()->toDateString(), $component->get('selectedDate'));

        // 6. Set custom date
        $component->set('selectedDate', '2026-10-25');
        $this->assertEquals('2026-10-25', $component->get('selectedDate'));
        $this->assertFalse($component->get('isToday'));

        // 7. Non-manager user gets 403 Forbidden on dedicated operations route
        $viewerUser = User::factory()->create();
        $viewerUser->givePermissionTo('fleet.view');
        $this->actingAs($viewerUser)
            ->get(route('vehicles.operations'))
            ->assertForbidden();

        // 8. Vehicles index includes direct link to dedicated operations page for managers
        Livewire::actingAs($this->user)
            ->test(VehiclesIndex::class)
            ->assertSeeHtml(route('vehicles.operations'))
            ->assertSee('Operasional Harian');

        // 9. Vehicles index hides operations jump pill for non-managers
        Livewire::actingAs($viewerUser)
            ->test(VehiclesIndex::class)
            ->assertDontSeeHtml(route('vehicles.operations'));

        // 10. Query param ?tab=operations on index redirects to dedicated operations page
        Livewire::actingAs($this->user)
            ->withQueryParams(['tab' => 'operations'])
            ->test(VehiclesIndex::class)
            ->assertRedirect(route('vehicles.operations'));
    }

    public function test_dedicated_live_radar_authorization_scoping_and_orphan_checkouts(): void
    {
        $this->user->forceFill(['is_super_admin' => true])->save();

        // 1. Create a legitimate active ongoing trip for $this->vehicle
        VehicleInspection::create([
            'vehicle_id' => $this->vehicle->id,
            'inspector_id' => $this->user->id,
            'inspection_type' => VehicleInspection::TYPE_CHECK_OUT,
            'checked_at' => now()->subHours(1),
            'driver_name' => 'Active Driver',
            'trip_purpose' => 'Antar Logistik Urgent',
            'created_by' => 'Gate Security',
            'odometer' => 50000,
            'fuel_percentage' => 85,
            'checklist_results' => [],
            'severity' => VehicleInspection::SEVERITY_NONE,
        ]);

        // 2. Create a second vehicle that has an old abandoned checkout from 5 days ago,
        // but was later checked out and returned back to the pool
        $secondVehicle = Vehicle::create([
            'plate_number' => 'B 9999 ORP',
            'brand' => 'Toyota',
            'model' => 'Innova Zenix',
            'category' => 'passenger',
            'fuel_type' => 'petrol',
            'status' => VehicleStatus::ACTIVE,
        ]);

        // Orphan checkout (never closed)
        $orphanInspection = VehicleInspection::create([
            'vehicle_id' => $secondVehicle->id,
            'inspector_id' => $this->user->id,
            'inspection_type' => VehicleInspection::TYPE_CHECK_OUT,
            'checked_at' => now()->subDays(5),
            'driver_name' => 'Old Driver',
            'trip_purpose' => 'Perjalanan Lama',
            'created_by' => 'Gate Security',
            'odometer' => 10000,
            'fuel_percentage' => 70,
            'checklist_results' => [],
            'severity' => VehicleInspection::SEVERITY_NONE,
        ]);

        // Newer checkout and check-in for second vehicle (it is currently returned in pool)
        $newerOut = VehicleInspection::create([
            'vehicle_id' => $secondVehicle->id,
            'inspector_id' => $this->user->id,
            'inspection_type' => VehicleInspection::TYPE_CHECK_OUT,
            'checked_at' => now()->subHours(5),
            'driver_name' => 'New Driver',
            'trip_purpose' => 'Tugas Pagi',
            'created_by' => 'Gate Security',
            'odometer' => 10100,
            'fuel_percentage' => 60,
            'checklist_results' => [],
            'severity' => VehicleInspection::SEVERITY_NONE,
        ]);

        VehicleInspection::create([
            'vehicle_id' => $secondVehicle->id,
            'inspector_id' => $this->user->id,
            'parent_inspection_id' => $newerOut->id,
            'inspection_type' => VehicleInspection::TYPE_CHECK_IN,
            'checked_at' => now()->subHours(2),
            'driver_name' => 'New Driver',
            'trip_purpose' => 'Tugas Pagi',
            'created_by' => 'Gate Security',
            'odometer' => 10150,
            'fuel_percentage' => 55,
            'checklist_results' => [],
            'severity' => VehicleInspection::SEVERITY_NONE,
        ]);

        // 3. Test Live Radar: Strictly 1 card for active vehicle ($this->vehicle)
        $radarComponent = Livewire::actingAs($this->user)
            ->test(VehiclesRadar::class);

        $this->assertNotEmpty($radarComponent->get('lastUpdatedAt'));
        $radarComponent->assertSee(__('fleet.operations.last_updated'))
            ->assertSee('WIB');

        $this->assertCount(1, $radarComponent->get('liveActiveTrips'));
        $radarComponent->assertSee('Active Driver')
            ->assertSee('Antar Logistik Urgent')
            ->assertDontSeeHtml('wire:key="live-radar-' . $secondVehicle->id);

        // 4. Test Orphan Checkouts detection in Live Radar
        $orphans = $radarComponent->get('orphanCheckouts');
        $this->assertCount(1, $orphans);
        $this->assertEquals($orphanInspection->id, $orphans->first()->id);

        $radarComponent->assertSeeHtml('Catatan Keberangkatan Lama Belum Terselesaikan')
            ->assertSee('B 9999 ORP')
            ->assertSee('Old Driver');

        // 5. Test Live Radar authorization for fleet.view users (viewer without fleet.inspect cannot see orphan alert)
        $viewerUser = User::factory()->create();
        $viewerUser->givePermissionTo('fleet.view');

        $viewerRadar = Livewire::actingAs($viewerUser)
            ->test(VehiclesRadar::class);

        $this->assertCount(0, $viewerRadar->get('orphanCheckouts'));
        $viewerRadar->assertDontSeeHtml('Catatan Keberangkatan Lama Belum Terselesaikan');

        $this->actingAs($viewerUser)
            ->get(route('vehicles.radar'))
            ->assertOk();

        // 6. Test Live Radar 403 Forbidden for unauthorized users
        $unauthorizedUser = User::factory()->create();
        $this->actingAs($unauthorizedUser)
            ->get(route('vehicles.radar'))
            ->assertForbidden();
    }

    public function test_cross_navigation_links_between_catalog_radar_and_operations(): void
    {
        $this->user->forceFill(['is_super_admin' => true])->save();

        // 1. Manager on Catalog (/vehicles) sees all 3 links
        Livewire::actingAs($this->user)
            ->test(VehiclesIndex::class)
            ->assertSeeHtml(route('vehicles.radar'))
            ->assertSeeHtml(route('vehicles.operations'))
            ->assertSee('Live Radar')
            ->assertSee('Operasional Harian');

        // 2. Manager on Live Radar (/vehicles/radar) has LIVE indicator, last updated timestamp, and refresh button, without redundant auto-refresh label or header navigation buttons
        Livewire::actingAs($this->user)
            ->test(VehiclesRadar::class)
            ->assertSee('LIVE')
            ->assertDontSee(__('fleet.operations.auto_refresh'))
            ->assertSee(__('fleet.operations.last_updated'))
            ->assertSee('WIB')
            ->assertSeeHtml('wire:click="$refresh"');

        // 3. Manager on Daily Operations (/vehicles/operations) has breadcrumb, without redundant header navigation buttons
        Livewire::actingAs($this->user)
            ->test(VehiclesOperations::class)
            ->assertSeeHtml(route('vehicles.index'))
            ->assertSee('Operasional Harian');

        // 4. Non-manager with fleet.view sees Catalog and Radar, but NOT Operations
        $viewerUser = User::factory()->create();
        $viewerUser->givePermissionTo('fleet.view');

        Livewire::actingAs($viewerUser)
            ->test(VehiclesIndex::class)
            ->assertSeeHtml(route('vehicles.radar'))
            ->assertDontSeeHtml(route('vehicles.operations'));

        Livewire::actingAs($viewerUser)
            ->test(VehiclesRadar::class)
            ->assertSeeHtml(route('vehicles.index'))
            ->assertDontSeeHtml(route('vehicles.operations'));
    }

    public function test_daily_operations_command_center_kpis_filters_and_direct_checkin(): void
    {
        $this->user->forceFill(['is_super_admin' => true])->save();

        // 1. Create a vehicle with an active checkout (ongoing trip)
        $activeTrip = VehicleInspection::create([
            'vehicle_id' => $this->vehicle->id,
            'inspector_id' => $this->user->id,
            'inspection_type' => VehicleInspection::TYPE_CHECK_OUT,
            'checked_at' => now()->subMinutes(45),
            'driver_name' => 'Driver Aktif Sekarang',
            'trip_purpose' => 'Antar Logistik Urgent',
            'created_by' => 'Gate Security',
            'odometer' => 52000,
            'fuel_percentage' => 85,
            'checklist_results' => [],
            'severity' => VehicleInspection::SEVERITY_NONE,
        ]);

        // 2. Create another vehicle with a standalone direct check-in today (no checkout parent)
        $vehicle2 = Vehicle::create([
            'category' => 'passenger',
            'plate_number' => 'B 9999 DIR',
            'brand' => 'Toyota',
            'model' => 'Camry',
            'fuel_type' => 'petrol',
            'requires_kir' => false,
            'odometer' => 15000,
            'status' => VehicleStatus::ACTIVE,
        ]);

        $directCheckIn = VehicleInspection::create([
            'vehicle_id' => $vehicle2->id,
            'inspector_id' => $this->user->id,
            'parent_inspection_id' => null,
            'inspection_type' => VehicleInspection::TYPE_CHECK_IN,
            'checked_at' => now()->startOfDay()->addHours(11),
            'driver_name' => 'Driver Tamu VIP',
            'trip_purpose' => 'Kepulangan Tamu VIP',
            'created_by' => 'Security Pos 1',
            'odometer' => 15000,
            'fuel_percentage' => 80,
            'checklist_results' => [],
            'severity' => VehicleInspection::SEVERITY_NONE,
        ]);

        $component = Livewire::actingAs($this->user)
            ->test(VehiclesOperations::class);

        // 3. KPI bar, vehicles on trip section, and redundant buttons are removed from operations view
        $component->assertDontSee('Driver Aktif Sekarang')
            ->assertDontSee(__('fleet.operational_statuses.maintenance'));

        // 4. Standalone Direct Check-in displays [Check-in Langsung] and correct trip purpose
        $component->assertSee(__('fleet.show.direct_check_in'))
            ->assertSee('Kepulangan Tamu VIP')
            ->assertSee('Driver Tamu VIP')
            ->assertSee('15,000 km')
            ->assertDontSee('0 → 15,000 km');

        // 5. Category and search filters work
        $component->call('setDatePreset', 'today')
            ->set('q', 'Camry')
            ->assertSee('B 9999 DIR');

        // 6. Activity filter works
        $component->set('q', '')
            ->call('setActivityFilter', 'defects')
            ->call('setActivityFilter', 'all')
            ->assertSee('Kepulangan Tamu VIP');
    }

    public function test_fleet_views_do_not_add_extra_gmt_offset_to_stored_timestamps(): void
    {
        $this->user->forceFill(['is_super_admin' => true])->save();

        // Create completed trip with explicit stored times (GMT+7 Asia/Jakarta)
        $checkoutTime = Carbon::parse('2026-10-29 09:15:00');
        $checkinTime = Carbon::parse('2026-10-29 14:45:00');

        $checkout = VehicleInspection::create([
            'vehicle_id' => $this->vehicle->id,
            'inspector_id' => $this->user->id,
            'inspection_type' => VehicleInspection::TYPE_CHECK_OUT,
            'checked_at' => $checkoutTime,
            'driver_name' => 'Driver Tepat Waktu',
            'trip_purpose' => 'Uji Zona Waktu GMT+7',
            'created_by' => 'Security Gate',
            'odometer' => 30000,
            'fuel_percentage' => 100,
            'checklist_results' => [],
            'severity' => VehicleInspection::SEVERITY_NONE,
        ]);

        $checkin = VehicleInspection::create([
            'vehicle_id' => $this->vehicle->id,
            'parent_inspection_id' => $checkout->id,
            'inspector_id' => $this->user->id,
            'inspection_type' => VehicleInspection::TYPE_CHECK_IN,
            'checked_at' => $checkinTime,
            'driver_name' => 'Driver Tepat Waktu',
            'trip_purpose' => 'Uji Zona Waktu GMT+7',
            'created_by' => 'Security Gate',
            'odometer' => 30050,
            'fuel_percentage' => 90,
            'checklist_results' => [],
            'severity' => VehicleInspection::SEVERITY_NONE,
        ]);

        // 1. Verify in VehiclesOperations: exactly 14:45 WIB and 09:15, NOT shifted +7 hours (21:45 or 16:15)
        Livewire::actingAs($this->user)
            ->test(VehiclesOperations::class)
            ->call('selectDate', '2026-10-29')
            ->assertSee('14:45 WIB')
            ->assertSee('09:15')
            ->assertDontSee('21:45')
            ->assertDontSee('16:15');

        // 2. Verify in VehicleShow (inspections tab): exactly 09:15 and 14:45, NOT shifted +7 hours
        Livewire::actingAs($this->user)
            ->test(VehicleShow::class, ['vehicle' => $this->vehicle, 'tab' => 'inspections'])
            ->assertSeeHtml('09:15')
            ->assertSeeHtml('14:45')
            ->assertDontSeeHtml('16:15')
            ->assertDontSeeHtml('21:45');
    }

    public function test_vehicles_index_grid_view_mode_defaults_to_twelve_per_page(): void
    {
        Permission::firstOrCreate(['name' => 'fleet.view', 'guard_name' => 'web']);
        $this->user->givePermissionTo('fleet.view');

        // 1. Initial table view mode defaults to 10 per page
        $component = Livewire::actingAs($this->user)
            ->test(VehiclesIndex::class);

        $this->assertEquals('table', $component->get('viewMode'));
        $this->assertEquals(10, $component->get('perPage'));
        $component->assertSeeHtml('10 / hal');

        // 2. Switching to grid view mode updates perPage to 12
        $component->call('setViewMode', 'grid');
        $this->assertEquals('grid', $component->get('viewMode'));
        $this->assertEquals(12, $component->get('perPage'));
        $component->assertSeeHtml('12 / hal');

        // 3. Switching back to table view mode updates perPage to 10
        $component->call('setViewMode', 'table');
        $this->assertEquals('table', $component->get('viewMode'));
        $this->assertEquals(10, $component->get('perPage'));
        $component->assertSeeHtml('10 / hal');

        // 4. Initializing with grid view in query parameter loads 12 per page directly
        $gridComponent = Livewire::actingAs($this->user)
            ->withQueryParams(['view' => 'grid'])
            ->test(VehiclesIndex::class);

        $this->assertEquals('grid', $gridComponent->get('viewMode'));
        $this->assertEquals(12, $gridComponent->get('perPage'));
        $gridComponent->assertSeeHtml('12 / hal');
    }

    public function test_daily_operations_multi_scope_period_navigation_and_aggregates(): void
    {
        $this->user->forceFill(['is_super_admin' => true])->save();

        // Create completed trip on Day 1 (Today)
        $outToday = VehicleInspection::create([
            'vehicle_id' => $this->vehicle->id,
            'inspector_id' => $this->user->id,
            'inspection_type' => VehicleInspection::TYPE_CHECK_OUT,
            'checked_at' => now()->startOfDay()->addHours(8),
            'driver_name' => 'Driver Hari Ini',
            'trip_purpose' => 'Dinas Hari Ini',
            'created_by' => 'Gate Security',
            'odometer' => 50000,
            'fuel_percentage' => 80,
            'checklist_results' => [],
            'severity' => VehicleInspection::SEVERITY_NONE,
        ]);

        VehicleInspection::create([
            'vehicle_id' => $this->vehicle->id,
            'inspector_id' => $this->user->id,
            'parent_inspection_id' => $outToday->id,
            'inspection_type' => VehicleInspection::TYPE_CHECK_IN,
            'checked_at' => now()->startOfDay()->addHours(12),
            'driver_name' => 'Driver Hari Ini',
            'trip_purpose' => 'Dinas Hari Ini',
            'created_by' => 'Gate Security',
            'odometer' => 50050,
            'trip_distance' => 50,
            'fuel_percentage' => 75,
            'checklist_results' => [],
            'severity' => VehicleInspection::SEVERITY_NONE,
        ]);

        // Create completed trip on Day 2 (3 days ago - within current week/month)
        $out3DaysAgo = VehicleInspection::create([
            'vehicle_id' => $this->vehicle->id,
            'inspector_id' => $this->user->id,
            'inspection_type' => VehicleInspection::TYPE_CHECK_OUT,
            'checked_at' => now()->subDays(3)->startOfDay()->addHours(9),
            'driver_name' => 'Driver 3 Hari Lalu',
            'trip_purpose' => 'Kunjungan Lapangan',
            'created_by' => 'Gate Security',
            'odometer' => 49900,
            'fuel_percentage' => 90,
            'checklist_results' => [],
            'severity' => VehicleInspection::SEVERITY_NONE,
        ]);

        VehicleInspection::create([
            'vehicle_id' => $this->vehicle->id,
            'inspector_id' => $this->user->id,
            'parent_inspection_id' => $out3DaysAgo->id,
            'inspection_type' => VehicleInspection::TYPE_CHECK_IN,
            'checked_at' => now()->subDays(3)->startOfDay()->addHours(15),
            'driver_name' => 'Driver 3 Hari Lalu',
            'trip_purpose' => 'Kunjungan Lapangan',
            'created_by' => 'Gate Security',
            'odometer' => 50000,
            'trip_distance' => 100,
            'fuel_percentage' => 80,
            'checklist_results' => [],
            'severity' => VehicleInspection::SEVERITY_MINOR,
            'defect_notes' => 'Ban cadangan kempes',
        ]);

        // Create workshop service 2 days ago
        ServiceRecord::create([
            'vehicle_id' => $this->vehicle->id,
            'service_date' => now()->subDays(2)->toDateString(),
            'workshop' => 'Bengkel Resmi Toyota',
            'odometer' => 49950,
            'total_cost' => 1500000,
            'notes' => 'Ganti Oli dan Filter',
            'created_by' => $this->user->id,
        ]);

        // 1. Initial scope is 'day' (Today) -> header is 'Operasional Harian'
        $component = Livewire::actingAs($this->user)
            ->test(VehiclesOperations::class);

        $this->assertEquals('day', $component->get('scope'));
        $this->assertEquals('Operasional Harian', $component->get('headerTitle'));
        $component->assertSee(__('fleet.operations.scope_day'))
            ->assertSee(__('fleet.operations.scope_week'))
            ->assertSee(__('fleet.operations.scope_month'))
            ->assertSee(__('fleet.operations.scope_custom'))
            ->assertSee(__('fleet.operations.fetching_period_data'))
            ->assertSee('Operasional Harian')
            ->assertSee('Driver Hari Ini')
            ->assertDontSee('Driver 3 Hari Lalu'); // Day 3 is outside single-day Today view

        // 2. Switch scope to 'week' -> header remains stable 'Operasional Harian'
        $component->call('setScope', 'week');
        $this->assertEquals('Operasional Harian', $component->get('headerTitle'));
        $component->assertSee('Operasional Harian');

        // 3. Switch scope to 'month' -> header remains stable 'Operasional Harian'
        $component->call('setScope', 'month');
        $this->assertEquals('Operasional Harian', $component->get('headerTitle'));
        $component->assertSee('Operasional Harian');

        // 4. Switch scope to 'custom' spanning the last 5 days -> header remains stable 'Operasional Harian'
        $component->call('setScope', 'custom')
            ->set('startDate', now()->subDays(5)->toDateString())
            ->set('endDate', now()->toDateString());

        $this->assertEquals('custom', $component->get('scope'));
        $this->assertEquals('Operasional Harian', $component->get('headerTitle'));
        $component->assertSee('Operasional Harian');
        $periodLog = $component->get('periodLog');
        $this->assertEquals(2, $periodLog->total_trips);
        $this->assertEquals(150, $periodLog->total_distance); // 50 + 100 km
        $this->assertEquals(1, $periodLog->total_defects); // 1 defect
        $this->assertEquals(1, $periodLog->total_services); // 1 service

        // Multi-day grouped timeline contains both trips
        $component->assertSee('Driver Hari Ini')
            ->assertSee('Driver 3 Hari Lalu')
            ->assertSee('Ban cadangan kempes')
            ->assertSee('Bengkel Resmi Toyota')
            ->assertSee('Rp 1.500.000');

        // 3. Test custom presets
        $component->call('setCustomPreset', 'last_7_days');
        $this->assertEquals(now()->subDays(6)->toDateString(), $component->get('startDate'));
        $this->assertEquals(now()->toDateString(), $component->get('endDate'));

        // 4. Test month scope navigation
        $component->call('setScope', 'month');
        $this->assertEquals('month', $component->get('scope'));
        $this->assertEquals(now()->format('Y-m'), $component->get('selectedMonth'));
        $component->call('previousMonth');
        $this->assertEquals(now()->subMonth()->format('Y-m'), $component->get('selectedMonth'));
        $component->call('goToThisMonth');
        $this->assertEquals(now()->format('Y-m'), $component->get('selectedMonth'));

        // 5. Test activity filters in multi-day scope & clear filter mechanisms
        $component->call('setScope', 'custom')
            ->set('startDate', now()->subDays(5)->toDateString())
            ->set('endDate', now()->toDateString())
            ->call('setActivityFilter', 'defects');

        $this->assertEquals('defects', $component->get('activityFilter'));
        $component->assertSee('Driver 3 Hari Lalu')
            ->assertDontSee('Driver Hari Ini')
            ->assertDontSee('Bengkel Resmi Toyota')
            ->assertSee(__('fleet.operations.filter_active_defects'))
            ->assertSee(__('fleet.operations.clear_filter'));

        // Toggle defect filter off by clicking it again
        $component->call('setActivityFilter', 'defects');
        $this->assertEquals('all', $component->get('activityFilter'));
        $component->assertSee('Driver Hari Ini')
            ->assertSee('Driver 3 Hari Lalu');

        // Filter services
        $component->call('setActivityFilter', 'services');
        $this->assertEquals('services', $component->get('activityFilter'));
        $component->assertSee('Bengkel Resmi Toyota')
            ->assertDontSee('Driver 3 Hari Lalu')
            ->assertDontSee('Driver Hari Ini')
            ->assertSee(__('fleet.operations.filter_active_services'));

        // Clear filter using setActivityFilter('all')
        $component->call('setActivityFilter', 'all');
        $this->assertEquals('all', $component->get('activityFilter'));
        $component->assertSee('Driver Hari Ini')
            ->assertSee('Driver 3 Hari Lalu')
            ->assertSee('Bengkel Resmi Toyota');

        // Test resetFilters clears activityFilter back to all
        $component->call('setActivityFilter', 'defects');
        $this->assertEquals('defects', $component->get('activityFilter'));
        $component->call('resetFilters');
        $this->assertEquals('all', $component->get('activityFilter'));
    }

    public function test_vehicle_show_inspection_highlight_deep_link_and_pagination_jump(): void
    {
        // 1. Create a paired inspection journey
        $checkOut = VehicleInspection::create([
            'vehicle_id' => $this->vehicle->id,
            'inspection_type' => 'check_out',
            'driver_name' => 'Target Driver Highlight',
            'trip_purpose' => 'Pengantaran Klien VVIP',
            'odometer' => 12000,
            'fuel_percentage' => 85,
            'checklist_results' => [],
            'severity' => 'none',
            'inspector_id' => $this->user->id,
            'checked_at' => now()->subHours(5),
        ]);

        $checkIn = VehicleInspection::create([
            'vehicle_id' => $this->vehicle->id,
            'parent_inspection_id' => $checkOut->id,
            'inspection_type' => 'check_in',
            'driver_name' => 'Target Driver Highlight',
            'trip_purpose' => 'Pengantaran Klien VVIP',
            'odometer' => 12050,
            'fuel_percentage' => 80,
            'checklist_results' => [],
            'severity' => 'none',
            'inspector_id' => $this->user->id,
            'checked_at' => now()->subHours(2),
        ]);

        // 2. Access VehicleShow passing highlight={checkIn->id}
        $component = Livewire::actingAs($this->user)
            ->test(VehicleShow::class, [
                'vehicle' => $this->vehicle,
                'highlight' => (string) $checkIn->id,
            ]);

        $component->assertSet('tab', 'inspections')
            ->assertSet('highlight', (string) $checkIn->id)
            ->assertSeeHtml('id="inspection-' . $checkIn->id . '"')
            ->assertSeeHtml('data-checkout-id="inspection-' . $checkOut->id . '"')
            ->assertSeeHtml('data-inspection-id="' . $checkIn->id . '"')
            ->assertSeeHtml('data-parent-id="' . $checkOut->id . '"')
            ->assertSeeHtml('scrollInspectionTargetIntoView')
            ->assertSeeHtml('@click="toggleAll()"')
            ->assertSeeHtml('ring-2 ring-indigo-500')
            ->assertSee(__('fleet.show.target_selected'))
            ->assertSee(__('fleet.show.highlight_active_banner', ['id' => $checkIn->id]))
            ->assertSeeHtml('x-data="{ open: true }"');

        // Dismissing highlight clears the banner and indicator
        $component->call('$set', 'highlight', null)
            ->assertDontSee(__('fleet.show.highlight_active_banner', ['id' => $checkIn->id]))
            ->assertDontSee(__('fleet.show.target_selected'));

        // 3. Highlighting using parent checkout id also highlights the journey
        $checkoutHighlightComponent = Livewire::actingAs($this->user)
            ->test(VehicleShow::class, [
                'vehicle' => $this->vehicle,
                'highlight' => (string) $checkOut->id,
            ]);

        $checkoutHighlightComponent->assertSet('tab', 'inspections')
            ->assertSeeHtml('id="inspection-' . $checkIn->id . '"')
            ->assertSeeHtml('ring-2 ring-indigo-500')
            ->assertSee(__('fleet.show.target_selected'));

        // 4. Test auto-pagination jumping when target record is on page 2
        // Create 16 newer inspections so the target inspection is pushed to Page 2 (since perPage is 15)
        for ($i = 1; $i <= 16; $i++) {
            VehicleInspection::create([
                'vehicle_id' => $this->vehicle->id,
                'inspection_type' => 'check_in',
                'driver_name' => 'Newer Driver ' . $i,
                'trip_purpose' => 'Trip ' . $i,
                'odometer' => 13000 + $i,
                'fuel_percentage' => 70,
                'checklist_results' => [],
                'severity' => 'none',
                'inspector_id' => $this->user->id,
                'checked_at' => now()->subMinutes(16 - $i),
            ]);
        }

        $pageJumpComponent = Livewire::actingAs($this->user)
            ->test(VehicleShow::class, [
                'vehicle' => $this->vehicle,
                'highlight' => (string) $checkIn->id,
            ]);

        // Livewire should have auto-navigated to page 2 and rendered the target inspection
        $this->assertEquals(2, $pageJumpComponent->get('paginators')['page']);
        $pageJumpComponent->assertSeeHtml('id="inspection-' . $checkIn->id . '"')
            ->assertSee('Target Driver Highlight');

        // 5. Verify Operations timeline generates links with highlight param
        $operationsComponent = Livewire::actingAs($this->user)
            ->test(VehiclesOperations::class);

        $operationsComponent->assertSeeHtml('highlight=' . $checkIn->id);
    }

    public function test_daily_operations_seven_days_selector_defect_dot_indicator(): void
    {
        $this->user->forceFill(['is_super_admin' => true])->save();

        $startOfWeek = now()->startOfWeek(CarbonInterface::MONDAY);
        $tuesday = $startOfWeek->copy()->addDay(); // Tuesday of this week

        // 1. Initial weekDays array has no defects
        $component = Livewire::actingAs($this->user)
            ->test(VehiclesOperations::class);

        $weekDays = $component->get('weekDays');
        $this->assertCount(7, $weekDays);
        foreach ($weekDays as $day) {
            $this->assertFalse($day['has_defect']);
        }

        // 2. Create an inspection with defect on Tuesday of this week
        VehicleInspection::create([
            'vehicle_id' => $this->vehicle->id,
            'inspection_type' => 'check_in',
            'driver_name' => 'Driver Ada Defek',
            'trip_purpose' => 'Kunjungan Luar Kota',
            'odometer' => 15000,
            'fuel_percentage' => 80,
            'checklist_results' => [],
            'severity' => 'minor',
            'defect_notes' => 'Lampu depan kanan redup',
            'inspector_id' => $this->user->id,
            'checked_at' => $tuesday->copy()->setTime(14, 0),
        ]);

        // 3. Re-evaluate weekDays: Tuesday (index 1) must have has_defect => true, others false
        $component = Livewire::actingAs($this->user)
            ->test(VehiclesOperations::class);

        $updatedDays = $component->get('weekDays');
        $this->assertTrue($updatedDays[1]['has_defect']);
        $this->assertFalse($updatedDays[0]['has_defect']); // Monday has no defect
        $this->assertEquals($tuesday->toDateString(), $updatedDays[1]['date']);

        // Check that HTML renders the small red dot (bg-rose-500)
        $component->assertSeeHtml('bg-rose-500');

        // 4. Filtering by category 'pickup' hides this passenger vehicle's defect
        $component->call('setCategory', 'pickup');
        $pickupDays = $component->get('weekDays');
        $this->assertFalse($pickupDays[1]['has_defect']);

        // Reset category to 'all' brings back the defect dot
        $component->call('setCategory', 'all');
        $allDays = $component->get('weekDays');
        $this->assertTrue($allDays[1]['has_defect']);
    }

    public function test_newly_added_vehicle_badge_lifecycle_seven_days_or_first_trip(): void
    {
        $this->user->forceFill(['is_super_admin' => true])->save();

        // 1. Newly created vehicle (2 days ago, no P2H trips yet) -> is_newly_added is true
        $newVehicle = Vehicle::create([
            'plate_number' => 'B 9999 NEW',
            'brand' => 'Honda',
            'model' => 'HR-V',
            'category' => 'passenger',
            'fuel_type' => 'petrol',
            'odometer' => 50,
            'status' => VehicleStatus::ACTIVE,
        ]);
        $newVehicle->created_at = now()->subDays(2);
        $newVehicle->save();

        $this->assertTrue($newVehicle->is_newly_added);

        // 2. Index view (grid and table) shows the "Baru" badge
        Livewire::actingAs($this->user)
            ->test(VehiclesIndex::class)
            ->assertSeeHtml(__('fleet.index.badge_new'))
            ->assertSeeHtml('bg-sky-50 text-sky-700')
            ->assertSee('B 9999 NEW');

        // 3. Cockpit show view displays the "Baru" badge
        Livewire::actingAs($this->user)
            ->test(VehicleShow::class, ['vehicle' => $newVehicle])
            ->assertSeeHtml(__('fleet.index.badge_new'))
            ->assertSeeHtml('bg-sky-50');

        // 4. Once the vehicle completes its 1st P2H trip (check_in), is_newly_added becomes false
        VehicleInspection::create([
            'vehicle_id' => $newVehicle->id,
            'inspection_type' => 'check_in',
            'driver_name' => 'Driver Maiden Trip',
            'trip_purpose' => 'Uji Coba Armada Baru',
            'odometer' => 120,
            'fuel_percentage' => 90,
            'checklist_results' => [],
            'severity' => 'none',
            'inspector_id' => $this->user->id,
            'checked_at' => now(),
        ]);

        $this->assertFalse($newVehicle->fresh()->is_newly_added);

        // Cockpit show view no longer displays the "Baru" badge
        Livewire::actingAs($this->user)
            ->test(VehicleShow::class, ['vehicle' => $newVehicle->fresh()])
            ->assertDontSeeHtml('title="' . __('fleet.index.badge_new_title') . '"');

        // 5. Test 7 days MAX cap: created 8 days ago without any trips -> is_newly_added is false
        $agedVehicle = Vehicle::create([
            'plate_number' => 'B 8888 AGED',
            'brand' => 'Toyota',
            'model' => 'Innova',
            'category' => 'passenger',
            'fuel_type' => 'diesel',
            'odometer' => 100,
            'status' => VehicleStatus::ACTIVE,
        ]);
        $agedVehicle->created_at = now()->subDays(8);
        $agedVehicle->save();

        $this->assertFalse($agedVehicle->fresh()->is_newly_added);

        // 6. Test sold or retired vehicle does not show "Baru" badge even if created 1 day ago
        $soldVehicle = Vehicle::create([
            'plate_number' => 'B 7777 SOLD',
            'brand' => 'Suzuki',
            'model' => 'Carry',
            'category' => 'pickup',
            'fuel_type' => 'petrol',
            'odometer' => 200,
            'status' => VehicleStatus::ACTIVE,
            'sold_at' => now(),
        ]);
        $soldVehicle->created_at = now()->subDay();
        $soldVehicle->save();

        $this->assertFalse($soldVehicle->fresh()->is_newly_added);
    }

    public function test_vehicle_show_inspection_history_timeline_feed_and_kpi_summary(): void
    {
        $vehicle = Vehicle::create([
            'plate_number' => 'B 5555 TLN',
            'brand' => 'Toyota',
            'model' => 'Innova Zenix',
            'category' => 'passenger',
            'fuel_type' => 'petrol',
            'odometer' => 10120,
            'status' => VehicleStatus::ACTIVE,
        ]);

        // Trip 1: October 2026 - Clean trip (+120 km)
        $octCheckOut = VehicleInspection::create([
            'vehicle_id' => $vehicle->id,
            'inspection_type' => 'check_out',
            'driver_name' => 'Driver Oktober',
            'trip_purpose' => 'Antar Tamu Pabrik Cikarang',
            'odometer' => 10000,
            'fuel_percentage' => 85,
            'checklist_results' => [],
            'severity' => 'none',
            'inspector_id' => $this->user->id,
            'checked_at' => Carbon::parse('2026-10-15 08:00:00'),
        ]);

        $octCheckIn = VehicleInspection::create([
            'vehicle_id' => $vehicle->id,
            'parent_inspection_id' => $octCheckOut->id,
            'inspection_type' => 'check_in',
            'driver_name' => 'Driver Oktober',
            'trip_purpose' => 'Antar Tamu Pabrik Cikarang',
            'odometer' => 10120,
            'fuel_percentage' => 70,
            'checklist_results' => [],
            'severity' => 'none',
            'inspector_id' => $this->user->id,
            'checked_at' => Carbon::parse('2026-10-15 11:30:00'),
        ]);

        // Trip 2: September 2026 - Defect trip (+100 km)
        $sepCheckOut = VehicleInspection::create([
            'vehicle_id' => $vehicle->id,
            'inspection_type' => 'check_out',
            'driver_name' => 'Driver September',
            'trip_purpose' => 'Kunjungan Vendor Karawang',
            'odometer' => 9800,
            'fuel_percentage' => 90,
            'checklist_results' => [],
            'severity' => 'none',
            'inspector_id' => $this->user->id,
            'checked_at' => Carbon::parse('2026-09-10 09:00:00'),
        ]);

        $sepCheckIn = VehicleInspection::create([
            'vehicle_id' => $vehicle->id,
            'parent_inspection_id' => $sepCheckOut->id,
            'inspection_type' => 'check_in',
            'driver_name' => 'Driver September',
            'trip_purpose' => 'Kunjungan Vendor Karawang',
            'odometer' => 9900,
            'fuel_percentage' => 75,
            'checklist_results' => [],
            'severity' => 'minor',
            'defect_notes' => 'Lampu sein kiri depan berkedip cepat',
            'inspector_id' => $this->user->id,
            'checked_at' => Carbon::parse('2026-09-10 14:00:00'),
        ]);

        $component = Livewire::actingAs($this->user)
            ->test(VehicleShow::class, ['vehicle' => $vehicle, 'tab' => 'inspections']);

        // 1. KPI Summary checks
        $component->assertSee(__('fleet.show.kpi_total_trips'))
            ->assertSee(__('fleet.show.kpi_pass_rate'))
            ->assertSee(__('fleet.show.kpi_p2h_distance'))
            ->assertSee(__('fleet.show.kpi_last_inspected'))
            ->assertSeeHtml('2') // Total trips
            ->assertSeeHtml('50%') // 1 clean out of 2 trips
            ->assertSeeHtml('+220'); // 120 + 100 km

        // 2. Timeline cards render both trips
        $component->assertSee('Driver Oktober')
            ->assertSee('Antar Tamu Pabrik Cikarang')
            ->assertSee('+120 km')
            ->assertSee('Driver September')
            ->assertSee('Kunjungan Vendor Karawang')
            ->assertSee('+100 km')
            ->assertSee('Lampu sein kiri depan berkedip cepat');

        // 3. Month filtering: isolate October 2026
        $component->set('p2hMonth', '2026-10')
            ->assertSee('Driver Oktober')
            ->assertDontSee('Driver September');

        // 4. Month filtering: isolate September 2026
        $component->set('p2hMonth', '2026-09')
            ->assertDontSee('Driver Oktober')
            ->assertSee('Driver September');

        // 5. Reset filter restores both
        $component->call('resetP2hFilters')
            ->assertSee('Driver Oktober')
            ->assertSee('Driver September');
    }

    public function test_unclosed_trip_with_subsequent_completed_trips_is_not_treated_as_active_trip(): void
    {
        $vehicle = Vehicle::create([
            'plate_number' => 'B 7777 UNC',
            'driver_name' => 'Driver Uji',
            'brand' => 'Toyota',
            'model' => 'Avanza',
            'category' => 'passenger',
            'fuel_type' => 'petrol',
            'requires_kir' => false,
            'odometer' => 10000,
            'status' => VehicleStatus::ACTIVE,
        ]);

        // Trip 1: Historical unclosed checkout (never checked in)
        $unclosedTrip = VehicleInspection::create([
            'vehicle_id' => $vehicle->id,
            'inspection_type' => VehicleInspection::TYPE_CHECK_OUT,
            'driver_name' => 'Driver Unclosed',
            'trip_purpose' => 'Pengiriman Sampel Historis',
            'odometer' => 10000,
            'fuel_percentage' => 85,
            'checklist_results' => [],
            'severity' => VehicleInspection::SEVERITY_NONE,
            'inspector_id' => $this->user->id,
            'checked_at' => Carbon::parse('2026-10-01 08:00:00'),
        ]);

        // Trip 2: Subsequent completed trip (happened AFTER Trip 1)
        $completedCheckOut = VehicleInspection::create([
            'vehicle_id' => $vehicle->id,
            'inspection_type' => VehicleInspection::TYPE_CHECK_OUT,
            'driver_name' => 'Driver Lengkap',
            'trip_purpose' => 'Kunjungan Dinas Sukses',
            'odometer' => 10050,
            'fuel_percentage' => 80,
            'checklist_results' => [],
            'severity' => VehicleInspection::SEVERITY_NONE,
            'inspector_id' => $this->user->id,
            'checked_at' => Carbon::parse('2026-10-02 09:00:00'),
        ]);

        $completedCheckIn = VehicleInspection::create([
            'vehicle_id' => $vehicle->id,
            'parent_inspection_id' => $completedCheckOut->id,
            'inspection_type' => VehicleInspection::TYPE_CHECK_IN,
            'driver_name' => 'Driver Lengkap',
            'trip_purpose' => 'Kunjungan Dinas Sukses',
            'odometer' => 10150,
            'fuel_percentage' => 65,
            'checklist_results' => [],
            'severity' => VehicleInspection::SEVERITY_NONE,
            'inspector_id' => $this->user->id,
            'checked_at' => Carbon::parse('2026-10-02 17:00:00'),
        ]);

        // 1. Vehicle model state verification:
        // Even though Trip 1 has no check-in, Trip 2 happened after it and completed.
        // Therefore, the vehicle is NOT out on a trip, and activeCheckOut is null.
        $vehicle->refresh();
        $this->assertFalse($vehicle->is_out_on_trip);
        $this->assertNull($vehicle->activeCheckOut);

        // 2. Timeline view verification:
        // Trip 1 must be flagged as unclosed trip, NOT active trip in progress.
        $component = Livewire::actingAs($this->user)
            ->test(VehicleShow::class, ['vehicle' => $vehicle, 'tab' => 'inspections']);

        $component->assertSee(__('fleet.show.unclosed_trip'))
            ->assertSee(__('fleet.show.unclosed_no_checkin'))
            ->assertSee(__('fleet.show.unclosed_trip_notice_title'))
            ->assertSee(__('fleet.show.unclosed_trip_notice_desc'))
            ->assertDontSee(__('fleet.show.active_trip_in_progress'));

        // 3. Now trigger a real active checkout (Trip 3, with no subsequent trips)
        $activeCheckOut = VehicleInspection::create([
            'vehicle_id' => $vehicle->id,
            'inspection_type' => VehicleInspection::TYPE_CHECK_OUT,
            'driver_name' => 'Driver Terkini',
            'trip_purpose' => 'Perjalanan Yang Sedang Aktif',
            'odometer' => 10160,
            'fuel_percentage' => 60,
            'checklist_results' => [],
            'severity' => VehicleInspection::SEVERITY_NONE,
            'inspector_id' => $this->user->id,
            'checked_at' => Carbon::parse('2026-10-03 08:30:00'),
        ]);

        $vehicle->refresh();
        $this->assertTrue($vehicle->is_out_on_trip);
        $this->assertNotNull($vehicle->activeCheckOut);
        $this->assertEquals($activeCheckOut->id, $vehicle->activeCheckOut->id);

        // 4. In timeline, Trip 3 is active, while Trip 1 remains unclosed
        $componentActive = Livewire::actingAs($this->user)
            ->test(VehicleShow::class, ['vehicle' => $vehicle, 'tab' => 'inspections']);

        $componentActive->assertSee(__('fleet.show.active_trip_in_progress'))
            ->assertSee(__('fleet.show.unclosed_trip'))
            ->assertSee(__('fleet.show.unclosed_trip_notice_title'));

        // 5. Critical Edge Case: Backdated/retroactive inspection entered later (higher ID, earlier checked_at)
        // Must NOT dislodge or corrupt Trip 3 as the active checkout.
        $backdatedRecord = VehicleInspection::create([
            'vehicle_id' => $vehicle->id,
            'inspection_type' => VehicleInspection::TYPE_CHECK_IN,
            'driver_name' => 'Driver Terlambat Catat',
            'trip_purpose' => 'Kunjungan Masa Lalu',
            'odometer' => 10020,
            'fuel_percentage' => 82,
            'checklist_results' => [],
            'severity' => VehicleInspection::SEVERITY_NONE,
            'inspector_id' => $this->user->id,
            'checked_at' => Carbon::parse('2026-10-01 12:00:00'), // Older than Trip 3
        ]);

        $vehicle->refresh();
        $this->assertTrue($vehicle->is_out_on_trip);
        $this->assertNotNull($vehicle->activeCheckOut);
        $this->assertEquals($activeCheckOut->id, $vehicle->activeCheckOut->id);

        // 6. Highlight dismissal directly from the card
        $highlightComponent = Livewire::actingAs($this->user)
            ->test(VehicleShow::class, [
                'vehicle' => $vehicle,
                'tab' => 'inspections',
                'highlight' => (string) $activeCheckOut->id,
            ]);

        $highlightComponent->assertSee(__('fleet.show.target_selected'))
            ->assertSeeHtml('wire:click="$set(\'highlight\', null)"')
            ->call('$set', 'highlight', null)
            ->assertDontSee(__('fleet.show.target_selected'));
    }

    public function test_p2h_submission_logs_activity_with_vehicle_uuid()
    {
        Livewire::test(InspectionForm::class, ['vehicle' => $this->vehicle, 'type' => 'check_out'])
            ->set('driver_name', 'Ahmad Supir')
            ->set('created_by', 'Petugas GA')
            ->set('odometer', 50150)
            ->set('fuel_percentage', 90)
            ->set('trip_purpose', 'Kirim dokumen ke kantor pusat')
            ->set('severity', 'none')
            ->call('save')
            ->assertRedirect(route('vehicles.index'));

        $this->vehicle->refresh();
        $inspection = $this->vehicle->activeCheckOut;
        $this->assertNotNull($inspection);

        $this->assertDatabaseHas(config('activitylog.table_name', 'activity_log'), [
            'subject_type' => Vehicle::class,
            'subject_id' => (string) $this->vehicle->id,
            'event' => 'updated',
        ]);

        $this->assertDatabaseHas(config('activitylog.table_name', 'activity_log'), [
            'subject_type' => VehicleInspection::class,
            'subject_id' => (string) $inspection->id,
            'event' => 'created',
        ]);
    }
}
