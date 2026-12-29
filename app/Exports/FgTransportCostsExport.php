<?php

declare(strict_types=1);

namespace App\Exports;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

final class FgTransportCostsExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping
{
    public function __construct(
        private readonly string $search = '',
        private readonly string $itemGroup = '',
        private readonly string $status = 'all',
    ) {}

    public function query(): Builder
    {
        $query = DB::table('sap_inventory_fg as fg')
            ->leftJoin('fg_transport_costs as tc', function ($join) {
                $join->on('tc.item_code', '=', 'fg.item_code')
                    ->where('tc.is_active', '=', true);
            })
            ->select([
                'fg.item_code',
                'fg.item_name',
                'fg.item_group',
                'fg.warehouse',
                'fg.standar_packing',
                'tc.currency',
                'tc.cost_basis',
                'tc.amount',
                'tc.effective_from',
                'tc.notes',
            ])
            ->orderBy('fg.item_code');

        if ($this->search !== '') {
            $like = '%' . $this->search . '%';
            $query->where(function ($sub) use ($like) {
                $sub->where('fg.item_code', 'like', $like)
                    ->orWhere('fg.item_name', 'like', $like);
            });
        }

        if ($this->itemGroup !== '') {
            $query->where('fg.item_group', (int) $this->itemGroup);
        }

        if ($this->status === 'configured') {
            $query->whereNotNull('tc.id');
        } elseif ($this->status === 'missing') {
            $query->whereNull('tc.id');
        }

        return $query;
    }

    public function headings(): array
    {
        return [
            'item_code',
            'item_name',
            'item_group',
            'warehouse',
            'standar_packing',
            'currency',
            'cost_basis',
            'amount',
            'effective_from',
            'notes',
        ];
    }

    /**
     * @param  object  $row
     */
    public function map($row): array
    {
        return [
            $row->item_code,
            $row->item_name,
            $row->item_group,
            $row->warehouse,
            $row->standar_packing,
            $row->currency ?? 'IDR',
            $row->cost_basis ?? 'per_pcs',
            $row->amount !== null ? (float) $row->amount : '',
            $row->effective_from ?? '',
            $row->notes ?? '',
        ];
    }
}
