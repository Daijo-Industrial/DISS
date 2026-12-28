<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Sap\SapSyncService;
use Illuminate\Console\Command;

final class SyncSapInventoryFg extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sap:sync-inventory-fg
                            {--start-date= : Custom start date in YYYY-MM-DD format}
                            {--item-group-codes= : Comma-separated SAP item group codes to filter by}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync Finished Goods / WIP inventory from SAP into sap_inventory_fg (upsert-only)';

    /**
     * Execute the console command.
     */
    public function handle(SapSyncService $service): int
    {
        $startDateOpt = $this->option('start-date');
        $startDate = is_string($startDateOpt) && trim($startDateOpt) !== ''
            ? trim($startDateOpt)
            : $service->getStartDate();

        $itemGroupOpt = $this->option('item-group-codes');
        $itemGroupCodes = is_string($itemGroupOpt) && trim($itemGroupOpt) !== ''
            ? trim($itemGroupOpt)
            : null;

        $this->info("SAP Inventory FG sync started (startDate: {$startDate})");

        $result = $service->syncInventoryFg($startDate, $itemGroupCodes);

        if (! $result['success']) {
            $this->error("Failed: {$result['message']}");
            return 1;
        }

        $this->info($result['message']);
        return 0;
    }
}
