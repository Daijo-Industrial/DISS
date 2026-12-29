<?php

declare(strict_types=1);

namespace Tests\Feature\MasterData;

use App\Imports\FgTransportCostsImport;
use App\Livewire\MasterData\FgTransportCosts;
use App\Models\FgTransportCost;
use App\Models\User;
use App\Services\MasterData\FgTransportCostService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

final class FgTransportCostTest extends TestCase
{
    use DatabaseTransactions;

    protected FgTransportCostService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(FgTransportCostService::class);
    }

    public function test_set_cost_creates_active_revision_and_closes_previous(): void
    {
        $user = User::factory()->create();

        $first = $this->service->setCost(
            itemCode: 'FG-TC-001',
            amount: 1250.5,
            currency: 'IDR',
            costBasis: 'per_pcs',
            effectiveFrom: '2026-11-01',
            notes: 'Initial rate',
            userId: $user->id,
        );

        $second = $this->service->setCost(
            itemCode: 'FG-TC-001',
            amount: 1500.2575,
            currency: 'IDR',
            costBasis: 'per_box',
            effectiveFrom: '2026-12-01',
            notes: 'Updated rate',
            userId: $user->id,
        );

        $first->refresh();
        $this->assertFalse($first->is_active);
        $this->assertSame('2026-11-30', $first->effective_to?->toDateString());

        $this->assertTrue($second->is_active);
        $this->assertNull($second->effective_to);
        $this->assertEquals(1500.2575, (float) $second->amount);
        $this->assertSame('per_box', $second->cost_basis);

        $history = $this->service->getHistory('FG-TC-001');
        $this->assertCount(2, $history);
        $this->assertSame($second->id, $history->first()->id);
        $this->assertSame(1, FgTransportCost::active()->forItem('FG-TC-001')->count());
    }

    public function test_import_updates_valid_rows_and_skips_invalid_rows(): void
    {
        $user = User::factory()->create();
        $import = new FgTransportCostsImport($this->service, $user->id);

        $import->collection(new Collection([
            [
                'item_code' => 'FG-IMP-001',
                'amount' => '2500.5',
                'currency' => 'IDR',
                'cost_basis' => 'per_pcs',
                'effective_from' => '2026-12-01',
                'notes' => 'From Excel',
            ],
            [
                'item_code' => 'FG-IMP-SKIP',
                'amount' => '',
            ],
            [
                'item_code' => 'FG-IMP-BAD',
                'amount' => -10,
                'currency' => 'IDR',
                'cost_basis' => 'per_pcs',
            ],
        ]));

        $this->assertSame(1, $import->updated);
        $this->assertSame(2, $import->skipped);
        $this->assertCount(1, $import->errors);

        $active = $this->service->getActiveCost('FG-IMP-001');
        $this->assertNotNull($active);
        $this->assertEquals(2500.5, (float) $active->amount);
    }

    public function test_livewire_page_lists_saves_and_shows_history(): void
    {
        $user = User::factory()->create();
        $viewPerm = \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'fg-transport-cost.view']);
        $managePerm = \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'fg-transport-cost.manage']);
        $user->givePermissionTo([$viewPerm, $managePerm]);

        DB::table('sap_inventory_fg')->updateOrInsert(
            ['item_code' => 'FG-UI-001'],
            [
                'item_name' => 'UI Test Finished Good',
                'item_group' => 103,
                'warehouse' => 'WH-FG',
                'standar_packing' => 20,
            ]
        );

        $this->actingAs($user)
            ->get(route('fg-transport-costs.index'))
            ->assertOk()
            ->assertSee('FG-UI-001')
            ->assertSee('Total FGs')
            ->assertSee('Missing Cost');

        Livewire::actingAs($user)
            ->test(FgTransportCosts::class)
            ->set('search', 'FG-UI-001')
            ->assertSee('UI Test Finished Good')
            ->call('setDensity', 'compact')
            ->assertSet('density', 'compact')
            ->call('openDrawer', 'FG-UI-001', 'UI Test Finished Good', 20, 'revise')
            ->assertSet('showDrawer', true)
            ->assertSet('drawerTab', 'revise')
            ->set('currency', 'USD')
            ->set('costBasis', 'per_box')
            ->set('amount', '20.0000')
            ->assertSee('Derived unit cost')
            ->set('effectiveFrom', '2026-12-28')
            ->call('applyReasonPreset', 'Vendor Rate Change')
            ->assertSet('notes', 'Vendor Rate Change')
            ->call('saveCost')
            ->assertHasNoErrors()
            ->call('openDrawer', 'FG-UI-001', 'UI Test Finished Good', 20, 'history')
            ->assertSet('showDrawer', true)
            ->assertSet('drawerTab', 'history')
            ->assertCount('historyRows', 1)
            ->call('switchDrawerTab', 'revise')
            ->set('effectiveFrom', '2026-12-01')
            ->assertSee('Backdate notice')
            ->set('amount', '25.0000')
            ->assertSee('+5.0000');

        $active = $this->service->getActiveCost('FG-UI-001');
        $this->assertNotNull($active);
        $this->assertSame('USD', $active->currency);
        $this->assertSame('per_box', $active->cost_basis);
        $this->assertEquals(20.0, (float) $active->amount);
        $this->assertSame('Vendor Rate Change', $active->notes);
    }

    public function test_sidebar_shows_fg_transport_costs_only_for_authorized_users(): void
    {
        $unauthorized = User::factory()->create();
        $authorized = User::factory()->create();

        $permission = \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'fg-transport-cost.view']);
        $authorized->givePermissionTo($permission);

        $this->actingAs($authorized);
        $authMenu = \App\Services\NavigationService::getPersonalizedMenu();
        $authLabels = collect($authMenu)
            ->flatMap(fn (array $item) => $item['children'] ?? [$item])
            ->pluck('label')
            ->all();
        $this->assertContains('FG Transport Costs', $authLabels);

        $this->actingAs($unauthorized);
        $unauthMenu = \App\Services\NavigationService::getPersonalizedMenu();
        $unauthLabels = collect($unauthMenu)
            ->flatMap(fn (array $item) => $item['children'] ?? [$item])
            ->pluck('label')
            ->all();
        $this->assertNotContains('FG Transport Costs', $unauthLabels);

        // Route-level enforcement
        $this->actingAs($unauthorized)
            ->get(route('fg-transport-costs.index'))
            ->assertForbidden();
    }
}
