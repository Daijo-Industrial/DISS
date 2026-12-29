---
name: fg-transport-costs
description: "Use when working on Finished Goods transport costs, effective-dated master-data revisions, or console drawer CRUD screens in DISS."
metadata:
  origin: auto-extracted
---

# FG Transport Costs & Effective-Dated Revisions

**Extracted:** 2026-12-29
**Context:** Applies when extending, importing/exporting, or testing `FgTransportCost` master data, or mirroring its unified console drawer UI pattern.

## Problem
Finished Goods transport costs change over time and require auditable historical pricing without overwriting prior rates or racing concurrent updates on the same `item_code`.

## Solution
1. **Effective-dated atomic revisions**: `App\Services\MasterData\FgTransportCostService::setCost()` wraps updates in `DB::transaction()`, locks existing active rows with `lockForUpdate()`, closes them (`is_active = false`, `effective_to = effective_date - 1 day`), and inserts the new active row rounded to 4 decimals.
2. **Allowed enums & audit**: `FgTransportCost::COST_BASES` (`per_pcs`, `per_box`, `per_trip`), `CURRENCIES` (`IDR`, `USD`, `JPY`), linked to `sapInventoryFg` via `item_code`, with Spatie `LogsActivity`.
3. **Authorization**: Permissions `fg-transport-cost.view` and `fg-transport-cost.manage` in `App\Infrastructure\Common\PermissionRegistry`; route `/fg-transport-costs` guarded by `permission:fg-transport-cost.view|fg-transport-cost.manage` in `routes/master-data.php`.
4. **UI Pattern**: Single Livewire component (`App\Livewire\MasterData\FgTransportCosts`) using `<x-console.drawer>` for create/revise/history with delta previews instead of stacked modals.
5. **Bulk I/O**: `App\Exports\FgTransportCostsExport` and `App\Imports\FgTransportCostsImport`.

## Example
```php
$cost = app(FgTransportCostService::class)->setCost(
    itemCode: 'FG-001',
    amount: 12500.50,
    currency: 'IDR',
    costBasis: 'per_pcs',
    effectiveFrom: '2026-12-29',
    notes: 'Q1 rate update',
    userId: auth()->id(),
);
```

## When to Use
- Modifying FG transport cost calculation, import/export, or Livewire views
- Building new effective-dated master-data revision tables in DISS
- Reusing the unified `<x-console.drawer>` + delta preview pattern
