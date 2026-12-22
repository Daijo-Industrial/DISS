<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class AssetTemplateExport implements FromArray, WithHeadings, ShouldAutoSize
{
    public function headings(): array
    {
        return [
            'name',
            'category',
            'asset_tag',
            'brand',
            'serial_number',
            'status',
            'location',
            'department',
            'assigned_to_nik',
            'ip_address',
            'username',
            'purpose',
            'os',
            'purchase_date',
            'purchase_cost',
            'warranty_expiry',
            'notes',
        ];
    }

    public function array(): array
    {
        return [
            [
                'ThinkPad X1 Carbon Gen 11',
                'Laptops',
                '',
                'Lenovo',
                'PF3ABC12',
                'in_stock',
                'IT Department',
                'IT',
                '',
                '',
                '',
                'Office Workstation',
                'Windows 11 Pro',
                '2026-01-15',
                '1800.00',
                '2029-01-15',
                'Sample row — leave asset_tag blank to auto-generate',
            ],
            [
                'Intranet App Server',
                'Servers',
                'IT-SRV-2026-001',
                'Dell',
                'DL9XYZ01',
                'assigned',
                'Server Room',
                'IT',
                '',
                '192.168.10.25',
                'sysadmin',
                'Production',
                'Ubuntu 24.04 LTS',
                '2026-02-01',
                '4500.00',
                '2029-02-01',
                'Sample row — delete sample rows before importing',
            ],
        ];
    }
}
