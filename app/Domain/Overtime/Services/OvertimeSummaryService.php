<?php

declare(strict_types=1);

namespace App\Domain\Overtime\Services;

use App\Domain\Overtime\Models\OvertimeFormDetail;
use Carbon\Carbon;
use Illuminate\Support\Collection;

final class OvertimeSummaryService
{
    /**
     * Generate overtime summary for a date range.
     */
    public function generateSummary(string $startDate, string $endDate): Collection
    {
        $data = OvertimeFormDetail::query()
            ->whereBetween('start_date', [$startDate, $endDate])
            ->whereNull('deleted_at')
            ->where('status', 'Approved')
            ->get();

        return $this->groupAndCalculateSummary($data);
    }

    /**
     * Group overtime data by employee and calculate totals.
     */
    private function groupAndCalculateSummary(Collection $data): Collection
    {
        $grouped = [];

        foreach ($data as $item) {
            $totalHours = $this->calculateDurationHours($item);

            $nik = trim((string) ($item->NIK ?? ''));
            $name = trim((string) ($item->name ?? ''));
            $key = $nik !== '' ? "nik:{$nik}" : "name:{$name}";

            if (! isset($grouped[$key])) {
                $grouped[$key] = [
                    'NIK' => $nik,
                    'name' => $name,
                    'start_date' => $item->start_date,
                    'end_date' => $item->end_date,
                    'total_ot' => $totalHours,
                ];
            } else {
                $grouped[$key]['total_ot'] += $totalHours;

                if ($grouped[$key]['name'] === '' && $name !== '') {
                    $grouped[$key]['name'] = $name;
                }

                // Update date range
                if ($item->start_date < $grouped[$key]['start_date']) {
                    $grouped[$key]['start_date'] = $item->start_date;
                }
                if ($item->end_date > $grouped[$key]['end_date']) {
                    $grouped[$key]['end_date'] = $item->end_date;
                }
            }
        }

        return collect(array_values($grouped));
    }

    /**
     * Calculate total overtime hours for an employee in a period.
     */
    public function calculateTotalHours(string $nik, string $startDate, string $endDate): float
    {
        $data = OvertimeFormDetail::query()
            ->where('NIK', $nik)
            ->whereBetween('start_date', [$startDate, $endDate])
            ->whereNull('deleted_at')
            ->where('status', 'Approved')
            ->get();

        $totalHours = 0.0;

        foreach ($data as $item) {
            $totalHours += $this->calculateDurationHours($item);
        }

        return $totalHours;
    }

    /**
     * Calculate duration in hours for a single overtime detail row.
     */
    private function calculateDurationHours(OvertimeFormDetail $item): float
    {
        $start = Carbon::parse("{$item->start_date} {$item->start_time}");
        $end = Carbon::parse("{$item->end_date} {$item->end_time}");

        // Handle overnight overtime
        if ($end->lessThan($start)) {
            $end->addDay();
        }

        $totalMinutes = max(0, $start->diffInMinutes($end) - (int) $item->break);

        return $totalMinutes / 60;
    }
}
