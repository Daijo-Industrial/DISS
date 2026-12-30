<?php

declare(strict_types=1);

namespace App\Domain\Overtime\Services;

use App\Domain\Overtime\Models\OvertimeFormDetail;
use Carbon\Carbon;
use Illuminate\Support\Collection;

final class OvertimeSummaryService
{
    /**
     * Generate overtime summary for a date range with optional filters and sorting.
     */
    public function generateSummary(string $startDate, string $endDate, array $filters = []): Collection
    {
        $query = OvertimeFormDetail::query()
            ->with(['header.department:id,name', 'actualOvertimeDetail:id,key,voucher,nett_overtime'])
            ->whereBetween('start_date', [$startDate, $endDate])
            ->whereNull('deleted_at')
            ->where('status', 'Approved');

        if (! empty($filters['dept_id'])) {
            $deptId = (int) $filters['dept_id'];
            $query->whereHas('header', fn ($q) => $q->where('dept_id', $deptId));
        }

        if (! empty($filters['branch'])) {
            $branch = (string) $filters['branch'];
            $query->whereHas('header', fn ($q) => $q->where('branch', $branch));
        }

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('NIK', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        $thresholdHours = isset($filters['threshold_hours']) && is_numeric($filters['threshold_hours']) && (float) $filters['threshold_hours'] > 0
            ? (float) $filters['threshold_hours']
            : $this->calculateDefaultThreshold($startDate, $endDate);

        $summary = $this->groupAndCalculateSummary($query->get(), $thresholdHours);

        if (! empty($filters['only_flagged'])) {
            $summary = $summary->where('is_flagged', true)->values();
        }

        $allowedSorts = ['NIK', 'name', 'start_date', 'end_date', 'total_ot', 'actual_ot', 'sessions_count'];
        $sortBy = in_array($filters['sort_by'] ?? '', $allowedSorts, true) ? $filters['sort_by'] : 'total_ot';
        $sortDir = strtolower((string) ($filters['sort_dir'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';

        return $sortDir === 'asc'
            ? $summary->sortBy($sortBy)->values()
            : $summary->sortByDesc($sortBy)->values();
    }

    /**
     * Calculate default PP 35/2021 scaled threshold (18 hours/week).
     */
    public function calculateDefaultThreshold(string $startDate, string $endDate): float
    {
        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->startOfDay();
        $days = max(1, (int) $start->diffInDays($end) + 1);

        return round(($days / 7) * 18, 2);
    }

    /**
     * Build department-level breakdown for visual distribution bars.
     */
    public function buildDepartmentBreakdown(Collection $summary): Collection
    {
        $grandTotal = (float) $summary->sum('total_ot');

        return $summary
            ->groupBy(fn ($row) => $row['dept_name'] !== '' ? $row['dept_name'] : 'Tanpa Departemen')
            ->map(function (Collection $rows, string $deptName) use ($grandTotal) {
                $totalOt = round((float) $rows->sum('total_ot'), 2);
                $actualOt = round((float) $rows->sum('actual_ot'), 2);

                return [
                    'dept_name' => $deptName,
                    'total_ot' => $totalOt,
                    'actual_ot' => $actualOt,
                    'employees_count' => $rows->count(),
                    'percentage' => $grandTotal > 0 ? round(($totalOt / $grandTotal) * 100, 1) : 0.0,
                ];
            })
            ->sortByDesc('total_ot')
            ->values();
    }

    /**
     * Group overtime data by employee and calculate totals.
     */
    private function groupAndCalculateSummary(Collection $data, float $thresholdHours): Collection
    {
        $grouped = [];

        foreach ($data as $item) {
            $totalHours = $this->calculateDurationHours($item);
            $actualRecord = $item->actualOvertimeDetail;
            $actualHours = $actualRecord && is_numeric($actualRecord->nett_overtime)
                ? (float) $actualRecord->nett_overtime
                : null;

            $nik = trim((string) ($item->NIK ?? ''));
            $name = trim((string) ($item->name ?? ''));
            $key = $nik !== '' ? "nik:{$nik}" : "name:{$name}";

            $deptId = $item->header?->dept_id;
            $deptName = (string) ($item->header?->department?->name ?? '');
            $branch = $item->header?->branch?->value ?? (is_string($item->header?->branch) ? $item->header->branch : null);

            $session = [
                'id' => $item->id,
                'header_id' => $item->header_id,
                'date' => $item->overtime_date ?? $item->start_date,
                'start_date' => $item->start_date,
                'start_time' => $item->start_time,
                'end_date' => $item->end_date,
                'end_time' => $item->end_time,
                'break' => (int) $item->break,
                'job_desc' => (string) ($item->job_desc ?? ''),
                'remarks' => (string) ($item->remarks ?? ''),
                'planned_hours' => round($totalHours, 2),
                'actual_hours' => $actualHours !== null ? round($actualHours, 2) : null,
                'voucher' => $actualRecord?->voucher,
            ];

            if (! isset($grouped[$key])) {
                $grouped[$key] = [
                    'NIK' => $nik,
                    'name' => $name,
                    'dept_id' => $deptId,
                    'dept_name' => $deptName,
                    'branch' => $branch,
                    'start_date' => $item->start_date,
                    'end_date' => $item->end_date,
                    'total_ot' => $totalHours,
                    'total_break' => (int) $item->break,
                    'actual_ot' => $actualHours ?? 0.0,
                    'has_actual' => $actualHours !== null,
                    'sessions_count' => 1,
                    'threshold_hours' => $thresholdHours,
                    'is_flagged' => false,
                    'sessions' => [$session],
                ];
            } else {
                $grouped[$key]['total_ot'] += $totalHours;
                $grouped[$key]['total_break'] += (int) $item->break;
                $grouped[$key]['sessions_count']++;
                $grouped[$key]['sessions'][] = $session;

                if ($actualHours !== null) {
                    $grouped[$key]['actual_ot'] += $actualHours;
                    $grouped[$key]['has_actual'] = true;
                }

                if ($grouped[$key]['name'] === '' && $name !== '') {
                    $grouped[$key]['name'] = $name;
                }

                if ($grouped[$key]['dept_name'] === '' && $deptName !== '') {
                    $grouped[$key]['dept_id'] = $deptId;
                    $grouped[$key]['dept_name'] = $deptName;
                }

                if ($grouped[$key]['branch'] === null && $branch !== null) {
                    $grouped[$key]['branch'] = $branch;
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

        return collect(array_values($grouped))->map(function (array $row) use ($thresholdHours) {
            $row['total_ot'] = round((float) $row['total_ot'], 2);
            $row['actual_ot'] = round((float) $row['actual_ot'], 2);
            $row['is_flagged'] = $row['total_ot'] > $thresholdHours;

            return $row;
        });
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
