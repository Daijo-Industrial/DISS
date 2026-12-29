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

        DB::table('sap_inventory_fg')->updateOrInsert(
            ['item_code' => 'FG-UI-001'],
            ['item_name' => 'UI Test Finished Good', 'item_group' => 103, 'warehouse' => 'WH-FG']
        );

        $this->actingAs($user)
            ->get(route('fg-transport-costs.index'))
            ->assertOk()
            ->assertSee('FG-UI-001');

        Livewire::actingAs($user)
            ->test(FgTransportCosts::class)
            ->set('search', 'FG-UI-001')
            ->assertSee('UI Test Finished Good')
            ->call('openEditModal', 'FG-UI-001', 'UI Test Finished Good')
            ->set('currency', 'USD')
            ->set('costBasis', 'per_trip')
            ->set('amount', '12.3456')
            ->set('effectiveFrom', '2026-12-28')
            ->set('notes', 'UI Revision')
            ->call('saveCost')
            ->assertHasNoErrors()
            ->call('openHistoryModal', 'FG-UI-001', 'UI Test Finished Good')
            ->assertSet('showHistoryModal', true)
            ->assertCount('historyRows', 1);

        $active = $this->service->getActiveCost('FG-UI-001');
        $this->assertNotNull($active);
        $this->assertSame('USD', $active->currency);
        $this->assertSame('per_trip', $active->cost_basis);
        $this->assertEquals(12.3456, (float) $active->amount);
    }
}
