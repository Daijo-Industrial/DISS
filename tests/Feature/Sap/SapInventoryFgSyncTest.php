<?php

declare(strict_types=1);

namespace Tests\Feature\Sap;

use App\Services\Sap\SapSyncService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class SapInventoryFgSyncTest extends TestCase
{
    use DatabaseTransactions;

    protected SapSyncService $service;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.sap.base_url' => 'http://sap.test/api',
            'services.sap.auth_url' => 'http://sap.test/auth/token',
            'services.sap.company_db' => 'TEST_DB',
            'services.sap.username' => 'test_user',
            'services.sap.password' => 'test_pass',
            'services.sap.inventory_fg_item_groups' => null,
        ]);
        $this->service = app(SapSyncService::class);
    }

    public function test_sync_inventory_fg_unions_all_four_endpoints_and_preserves_existing_rows(): void
    {
        DB::table('sap_inventory_fg')->updateOrInsert(
            ['item_code' => 'LEGACY-KEEP-001'],
            ['item_name' => 'Preserved Existing Item', 'stock' => 42]
        );
        DB::table('sap_inventory_fg')->updateOrInsert(
            ['item_code' => 'FG-TEST-001'],
            ['item_name' => 'Old Name', 'stock' => 1]
        );

        Http::fake([
            '*auth/token*' => Http::response(['token' => 'fake-jwt-token'], 200),
            '*/sap_inventory_fg/list*' => Http::response([
                'data' => [
                    [
                        'ItemCode' => 'FG-TEST-001',
                        'ItemName' => 'Updated FG Item',
                        'ItmsGrpCod' => 102,
                        'U_DAYSETPPS' => 2,
                        'U_STPTIME' => 45,
                        'StandardTime' => '12.345678',
                        'U_KVT' => 2,
                        'U_SAFETYSTOCK' => '10.0',
                        'U_DAILYLIMIT' => '100.0',
                        'OnHand' => '55.0',
                        'ONORDER' => '20.0',
                        'U_PROD_MIN_QTY' => 50,
                        'SALPACKUN' => 20,
                        'U_PAIR' => 'LH',
                        'ManPower' => 1,
                        'TOWH' => 'WH-FG',
                        'ProcessOwner' => 'INJ',
                        'OwnerCode' => 1,
                        'U_Special_Code' => 0,
                        'U_FG_CODE_1' => 'FG-1',
                        'U_FG_CODE_2' => 'FG-2',
                        'U_WIP_CODE_1' => 'WIP-1',
                        'U_MATERIAL_PERCENT' => 100,
                        'U_CONTINUE_PROD' => 1,
                        'U_FAMILY' => 'FAM-A',
                        'U_MATGROUPING' => 'GRP-1',
                        'U_old_mould' => 'OLD-M1',
                        'U_carton' => 'CTN-A',
                        'BOM_LEVEL' => 0,
                    ],
                ],
            ], 200),
            '*/sap_inventory_fg_semi/list*' => Http::response([
                'data' => [
                    [
                        'Code' => 'SEMI-TEST-002',
                        'ItemName' => 'Semi Item',
                        'ItemGroup' => 166,
                        'StandardTime' => 3.5,
                        'OnHand' => 12,
                        'OnOrder' => 4,
                        'ToWH' => 'WH-SEMI',
                        'U_Carton' => 'CTN-B',
                        'BOMLevel' => 1,
                    ],
                ],
            ], 200),
            '*/sap_inventory_fg_semi_wip/list*' => Http::response(['data' => []], 200),
            '*/sap_inventory_fg_semi_semi_wip/list*' => Http::response(['data' => []], 200),
        ]);

        $res = $this->service->syncInventoryFg('2026-12-01');

        $this->assertTrue($res['success']);

        // Existing row not returned by SAP must remain intact (upsert-only)
        $legacy = DB::table('sap_inventory_fg')->where('item_code', 'LEGACY-KEEP-001')->first();
        $this->assertNotNull($legacy);
        $this->assertSame('Preserved Existing Item', $legacy->item_name);
        $this->assertSame(42, (int) $legacy->stock);

        // Updated FG item
        $fg = DB::table('sap_inventory_fg')->where('item_code', 'FG-TEST-001')->first();
        $this->assertNotNull($fg);
        $this->assertSame('Updated FG Item', $fg->item_name);
        $this->assertSame(102, (int) $fg->item_group);
        $this->assertEquals(12.34568, (float) $fg->cycle_time);
        $this->assertSame(55, (int) $fg->stock);
        $this->assertSame(20, (int) $fg->total_spk);
        $this->assertSame(50, (int) $fg->production_min_qty);
        $this->assertSame(20, (int) $fg->standar_packing);
        $this->assertSame('WH-FG', $fg->warehouse);
        $this->assertSame('OLD-M1', $fg->old_mould);
        $this->assertSame('CTN-A', $fg->packaging);
        $this->assertSame(0, (int) $fg->bom_level);

        // Normalized alternate keys from semi endpoint
        $semi = DB::table('sap_inventory_fg')->where('item_code', 'SEMI-TEST-002')->first();
        $this->assertNotNull($semi);
        $this->assertSame(166, (int) $semi->item_group);
        $this->assertSame(4, (int) $semi->total_spk);
        $this->assertSame('WH-SEMI', $semi->warehouse);
        $this->assertSame('CTN-B', $semi->packaging);
        $this->assertSame(1, (int) $semi->bom_level);
    }

    public function test_sync_inventory_fg_sends_item_group_codes_only_when_provided(): void
    {
        config(['services.sap.inventory_fg_item_groups' => null]);

        Http::fake([
            '*auth/token*' => Http::response(['token' => 'fake-jwt-token'], 200),
            '*' => Http::response(['data' => []], 200),
        ]);

        $this->service->syncInventoryFg('2026-12-01');

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'sap_inventory_fg/list')
                && str_contains($request->url(), 'startDate=2026-12-01')
                && ! str_contains($request->url(), 'itemGroupCodes=');
        });

        $this->service->syncInventoryFg('2026-12-01', '102,166');

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'sap_inventory_fg/list')
                && str_contains($request->url(), 'itemGroupCodes=102%2C166');
        });
    }

    public function test_sync_inventory_fg_aborts_without_modifying_table_when_endpoint_fails(): void
    {
        DB::table('sap_inventory_fg')->updateOrInsert(
            ['item_code' => 'SAFE-ITEM-001'],
            ['item_name' => 'Must Remain', 'stock' => 77]
        );

        Http::fake([
            '*auth/token*' => Http::response(['token' => 'fake-jwt-token'], 200),
            '*/sap_inventory_fg/list*' => Http::response([
                'data' => [
                    ['ItemCode' => 'SHOULD-NOT-INSERT', 'ItemName' => 'New Item'],
                ],
            ], 200),
            '*/sap_inventory_fg_semi/list*' => Http::response(['error' => 'Server Error'], 500),
        ]);

        $res = $this->service->syncInventoryFg('2026-12-01');

        $this->assertFalse($res['success']);
        $this->assertNull(DB::table('sap_inventory_fg')->where('item_code', 'SHOULD-NOT-INSERT')->first());
        $this->assertNotNull(DB::table('sap_inventory_fg')->where('item_code', 'SAFE-ITEM-001')->first());
    }

    public function test_artisan_command_runs_with_options(): void
    {
        Http::fake([
            '*auth/token*' => Http::response(['token' => 'fake-jwt-token'], 200),
            '*' => Http::response(['data' => []], 200),
        ]);

        $this->artisan('sap:sync-inventory-fg', [
            '--start-date' => '2026-12-01',
            '--item-group-codes' => '103,168',
        ])->assertExitCode(0);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'sap_inventory_fg/list')
                && str_contains($request->url(), 'startDate=2026-12-01')
                && str_contains($request->url(), 'itemGroupCodes=103%2C168');
        });
    }
}
