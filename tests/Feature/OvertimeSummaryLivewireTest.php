<?php

use App\Domain\Overtime\Models\OvertimeForm;
use App\Domain\Overtime\Models\OvertimeFormDetail;
use App\Enums\Branch;
use App\Infrastructure\Persistence\Eloquent\Models\Department;
use App\Infrastructure\Persistence\Eloquent\Models\User;
use App\Livewire\Overtime\Summary;
use App\Models\ActualOvertimeDetail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->deptA = Department::create(['name' => 'Production']);
    $this->deptB = Department::create(['name' => 'Warehouse']);

    $this->headerA = OvertimeForm::create([
        'user_id' => $this->user->id,
        'dept_id' => $this->deptA->id,
        'branch' => Branch::JAKARTA->value,
        'is_design' => 0,
        'is_export' => 0,
    ]);

    $this->headerB = OvertimeForm::create([
        'user_id' => $this->user->id,
        'dept_id' => $this->deptB->id,
        'branch' => Branch::KARAWANG->value,
        'is_design' => 0,
        'is_export' => 0,
    ]);

    $this->detail1 = OvertimeFormDetail::create([
        'header_id' => $this->headerA->id,
        'NIK' => 'EMP001',
        'name' => 'Budi Santoso',
        'overtime_date' => '2026-01-10',
        'start_date' => '2026-01-10',
        'start_time' => '18:00:00',
        'end_date' => '2026-01-10',
        'end_time' => '22:00:00',
        'break' => 0,
        'job_desc' => 'Assembly overtime',
        'status' => 'Approved',
    ]);

    ActualOvertimeDetail::create([
        'key' => $this->detail1->id,
        'voucher' => 'VCH-001',
        'in_date' => '2026-01-10',
        'in_time' => '18:00:00',
        'out_date' => '2026-01-10',
        'out_time' => '21:30:00',
        'nett_overtime' => 3.5,
    ]);

    OvertimeFormDetail::create([
        'header_id' => $this->headerA->id,
        'NIK' => 'EMP001',
        'name' => 'Budi Santoso',
        'overtime_date' => '2026-01-11',
        'start_date' => '2026-01-11',
        'start_time' => '08:00:00',
        'end_date' => '2026-01-11',
        'end_time' => '16:00:00',
        'break' => 60,
        'job_desc' => 'Weekend overtime',
        'status' => 'Approved',
    ]);

    OvertimeFormDetail::create([
        'header_id' => $this->headerB->id,
        'NIK' => 'EMP002',
        'name' => 'Siti Aminah',
        'overtime_date' => '2026-01-10',
        'start_date' => '2026-01-10',
        'start_time' => '18:00:00',
        'end_date' => '2026-01-10',
        'end_time' => '20:00:00',
        'break' => 0,
        'job_desc' => 'Inventory check',
        'status' => 'Approved',
    ]);
});

it('renders summary with KPI cards and employee rows using uppercase NIK', function () {
    Livewire::actingAs($this->user)
        ->withQueryParams(['start_date' => '2026-01-01', 'end_date' => '2026-01-31'])
        ->test(Summary::class)
        ->assertSee('EMP001')
        ->assertSee('Budi Santoso')
        ->assertSee('EMP002')
        ->assertSee('Siti Aminah')
        ->assertSee('11.00')
        ->assertSee('3.50');
});

it('filters by department, branch, and search', function () {
    Livewire::actingAs($this->user)
        ->withQueryParams(['start_date' => '2026-01-01', 'end_date' => '2026-01-31'])
        ->test(Summary::class)
        ->set('deptId', $this->deptB->id)
        ->assertSee('Siti Aminah')
        ->assertDontSee('Budi Santoso')
        ->set('deptId', null)
        ->set('branch', Branch::JAKARTA->value)
        ->assertSee('Budi Santoso')
        ->assertDontSee('Siti Aminah')
        ->set('branch', null)
        ->set('search', 'EMP002')
        ->assertSee('Siti Aminah')
        ->assertDontSee('Budi Santoso');
});

it('toggles flagged filter using threshold override', function () {
    Livewire::actingAs($this->user)
        ->withQueryParams(['start_date' => '2026-01-01', 'end_date' => '2026-01-31'])
        ->test(Summary::class)
        ->set('thresholdOverride', '8')
        ->call('toggleFlaggedFilter')
        ->assertSee('Budi Santoso')
        ->assertDontSee('Siti Aminah')
        ->assertSee('Melebihi Batas');
});

it('opens and closes session detail slide-over drawer', function () {
    Livewire::actingAs($this->user)
        ->withQueryParams(['start_date' => '2026-01-01', 'end_date' => '2026-01-31'])
        ->test(Summary::class)
        ->call('openDetail', 'EMP001', 'Budi Santoso')
        ->assertSee('Assembly overtime')
        ->assertSee('VCH-001')
        ->call('closeDetail')
        ->assertDontSee('Assembly overtime');
});

it('includes active filters in export URL', function () {
    $component = Livewire::actingAs($this->user)
        ->withQueryParams(['start_date' => '2026-01-01', 'end_date' => '2026-01-31'])
        ->test(Summary::class)
        ->set('deptId', $this->deptA->id)
        ->set('branch', Branch::JAKARTA->value)
        ->set('search', 'EMP001')
        ->set('onlyFlagged', true);

    $exportUrl = $component->instance()->exportUrl;

    expect($exportUrl)->toContain('dept_id=' . $this->deptA->id)
        ->toContain('branch=JAKARTA')
        ->toContain('q=EMP001')
        ->toContain('flagged=1');
});
