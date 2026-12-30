<?php

use App\Domain\Overtime\Services\OvertimeSummaryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(Tests\TestCase::class, RefreshDatabase::class);

beforeEach(function () {
    $this->service = new OvertimeSummaryService;
});

describe('OvertimeSummaryService', function () {
    it('generates summary for date range', function () {
        // Create records directly in database
        DB::table('detail_form_overtime')->insert([
            [
                'header_id' => 1,
                'NIK' => 'EMP001',
                'name' => 'John Doe',
                'start_date' => '2026-01-15',
                'start_time' => '18:00:00',
                'end_date' => '2026-01-15',
                'end_time' => '22:00:00',
                'break' => 0,
                'status' => 'Approved',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'header_id' => 1,
                'NIK' => 'EMP001',
                'name' => 'John Doe',
                'start_date' => '2026-01-16',
                'start_time' => '18:00:00',
                'end_date' => '2026-01-16',
                'end_time' => '21:00:00',
                'break' => 0,
                'status' => 'Approved',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $summary = $this->service->generateSummary('2026-01-15', '2026-01-16');

        expect($summary)->toHaveCount(1);
        expect($summary->first()['nik'])->toBe('EMP001');
        expect($summary->first()['name'])->toBe('John Doe');
        expect($summary->first()['total_ot'])->toBe(7.0); // 4 + 3 hours
    });

    it('handles break time correctly', function () {
        DB::table('detail_form_overtime')->insert([
            'header_id' => 1,
            'NIK' => 'EMP002',
            'name' => 'Jane Smith',
            'start_date' => '2026-01-15',
            'start_time' => '18:00:00',
            'end_date' => '2026-01-15',
            'end_time' => '22:00:00',
            'break' => 30, // 30 minutes break
            'status' => 'Approved',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $summary = $this->service->generateSummary('2026-01-15', '2026-01-15');

        expect($summary->first()['total_ot'])->toBe(3.5); // 4 hours - 0.5 hour break
    });

    it('handles overnight overtime', function () {
        DB::table('detail_form_overtime')->insert([
            'header_id' => 1,
            'NIK' => 'EMP003',
            'name' => 'Night Worker',
            'start_date' => '2026-01-15',
            'start_time' => '22:00:00',
            'end_date' => '2026-01-16',
            'end_time' => '02:00:00',
            'break' => 0,
            'status' => 'Approved',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $summary = $this->service->generateSummary('2026-01-15', '2026-01-16');

        expect($summary->first()['total_ot'])->toBe(4.0);
    });

    it('groups multiple records by same employee', function () {
        DB::table('detail_form_overtime')->insert([
            [
                'header_id' => 1,
                'NIK' => 'EMP001',
                'name' => 'John Doe',
                'start_date' => '2026-01-15',
                'start_time' => '18:00:00',
                'end_date' => '2026-01-15',
                'end_time' => '20:00:00',
                'break' => 0,
                'status' => 'Approved',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'header_id' => 1,
                'NIK' => 'EMP001',
                'name' => 'John Doe',
                'start_date' => '2026-01-16',
                'start_time' => '18:00:00',
                'end_date' => '2026-01-16',
                'end_time' => '21:00:00',
                'break' => 0,
                'status' => 'Approved',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'header_id' => 1,
                'NIK' => 'EMP002',
                'name' => 'Jane Smith',
                'start_date' => '2026-01-15',
                'start_time' => '18:00:00',
                'end_date' => '2026-01-15',
                'end_time' => '20:00:00',
                'break' => 0,
                'status' => 'Approved',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $summary = $this->service->generateSummary('2026-01-15', '2026-01-16');

        expect($summary)->toHaveCount(2);

        $emp001 = $summary->firstWhere('nik', 'EMP001');
        expect($emp001['total_ot'])->toBe(5.0); // 2 + 3 hours
    });

    it('excludes rejected overtime records', function () {
        DB::table('detail_form_overtime')->insert([
            'header_id' => 1,
            'NIK' => 'EMP001',
            'name' => 'John Doe',
            'start_date' => '2026-01-15',
            'start_time' => '18:00:00',
            'end_date' => '2026-01-15',
            'end_time' => '22:00:00',
            'break' => 0,
            'status' => 'Rejected',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $summary = $this->service->generateSummary('2026-01-15', '2026-01-15');

        expect($summary)->toHaveCount(0);
    });

    it('calculates total hours for specific employee', function () {
        DB::table('detail_form_overtime')->insert([
            [
                'header_id' => 1,
                'NIK' => 'EMP001',
                'name' => 'John Doe',
                'start_date' => '2026-01-15',
                'start_time' => '18:00:00',
                'end_date' => '2026-01-15',
                'end_time' => '22:00:00',
                'break' => 0,
                'status' => 'Approved',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'header_id' => 1,
                'NIK' => 'EMP001',
                'name' => 'John Doe',
                'start_date' => '2026-01-16',
                'start_time' => '18:00:00',
                'end_date' => '2026-01-16',
                'end_time' => '21:00:00',
                'break' => 0,
                'status' => 'Approved',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $total = $this->service->calculateTotalHours('EMP001', '2026-01-15', '2026-01-16');

        expect($total)->toBe(7.0);
    });

    it('keeps employees with identical names and different NIKs separate', function () {
        DB::table('detail_form_overtime')->insert([
            [
                'header_id' => 1,
                'NIK' => 'EMP001',
                'name' => 'Budi Santoso',
                'start_date' => '2026-01-15',
                'start_time' => '18:00:00',
                'end_date' => '2026-01-15',
                'end_time' => '20:00:00',
                'break' => 0,
                'status' => 'Approved',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'header_id' => 1,
                'NIK' => 'EMP002',
                'name' => 'Budi Santoso',
                'start_date' => '2026-01-15',
                'start_time' => '18:00:00',
                'end_date' => '2026-01-15',
                'end_time' => '21:00:00',
                'break' => 0,
                'status' => 'Approved',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $summary = $this->service->generateSummary('2026-01-15', '2026-01-15');

        expect($summary)->toHaveCount(2);
        expect($summary->firstWhere('nik', 'EMP001')['total_ot'])->toBe(2.0);
        expect($summary->firstWhere('nik', 'EMP002')['total_ot'])->toBe(3.0);
    });

    it('groups records with the same trimmed NIK despite name typo', function () {
        DB::table('detail_form_overtime')->insert([
            [
                'header_id' => 1,
                'NIK' => ' EMP010 ',
                'name' => 'Siti Aminah',
                'start_date' => '2026-01-15',
                'start_time' => '18:00:00',
                'end_date' => '2026-01-15',
                'end_time' => '20:00:00',
                'break' => 0,
                'status' => 'Approved',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'header_id' => 1,
                'NIK' => 'EMP010',
                'name' => 'Siti Aminh',
                'start_date' => '2026-01-16',
                'start_time' => '18:00:00',
                'end_date' => '2026-01-16',
                'end_time' => '21:00:00',
                'break' => 0,
                'status' => 'Approved',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $summary = $this->service->generateSummary('2026-01-15', '2026-01-16');

        expect($summary)->toHaveCount(1);
        expect($summary->first()['nik'])->toBe('EMP010');
        expect($summary->first()['name'])->toBe('Siti Aminah');
        expect($summary->first()['total_ot'])->toBe(5.0);
    });

    it('clamps duration to zero when break exceeds elapsed minutes', function () {
        DB::table('detail_form_overtime')->insert([
            'header_id' => 1,
            'NIK' => 'EMP020',
            'name' => 'Short Shift',
            'start_date' => '2026-01-15',
            'start_time' => '18:00:00',
            'end_date' => '2026-01-15',
            'end_time' => '18:30:00',
            'break' => 60,
            'status' => 'Approved',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $summary = $this->service->generateSummary('2026-01-15', '2026-01-15');

        expect($summary->first()['total_ot'])->toBe(0.0);
    });

    it('falls back to name when NIK is blank', function () {
        DB::table('detail_form_overtime')->insert([
            [
                'header_id' => 1,
                'NIK' => '   ',
                'name' => 'No NIK User',
                'start_date' => '2026-01-15',
                'start_time' => '18:00:00',
                'end_date' => '2026-01-15',
                'end_time' => '20:00:00',
                'break' => 0,
                'status' => 'Approved',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'header_id' => 1,
                'NIK' => '',
                'name' => 'No NIK User',
                'start_date' => '2026-01-16',
                'start_time' => '18:00:00',
                'end_date' => '2026-01-16',
                'end_time' => '19:00:00',
                'break' => 0,
                'status' => 'Approved',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $summary = $this->service->generateSummary('2026-01-15', '2026-01-16');

        expect($summary)->toHaveCount(1);
        expect($summary->first()['nik'])->toBe('');
        expect($summary->first()['name'])->toBe('No NIK User');
        expect($summary->first()['total_ot'])->toBe(3.0);
    });
});
