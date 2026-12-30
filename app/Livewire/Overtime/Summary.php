<?php

declare(strict_types=1);

namespace App\Livewire\Overtime;

use App\Domain\Overtime\Services\OvertimeSummaryService;
use App\Enums\Branch;
use App\Infrastructure\Persistence\Eloquent\Models\Department;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('new.layouts.app')]
class Summary extends Component
{
    use WithPagination;

    #[Url(as: 'start_date')]
    public ?string $startDate = null;

    #[Url(as: 'end_date')]
    public ?string $endDate = null;

    #[Url(as: 'preset')]
    public string $preset = 'this_month';

    #[Url(as: 'dept_id')]
    public ?int $deptId = null;

    #[Url(as: 'branch')]
    public ?string $branch = null;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'flagged')]
    public bool $onlyFlagged = false;

    #[Url(as: 'threshold')]
    public ?string $thresholdOverride = null;

    #[Url(as: 'sort')]
    public string $sortBy = 'total_ot';

    #[Url(as: 'dir')]
    public string $sortDir = 'desc';

    #[Url(as: 'per_page')]
    public int $perPage = 25;

    public ?string $selectedEmployeeKey = null;

    public ?array $selectedEmployee = null;

    public array $departments = [];

    public array $branches = [];

    public function mount(): void
    {
        $this->departments = Department::query()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn ($d) => ['id' => $d->id, 'name' => $d->name])
            ->toArray();

        $this->branches = Branch::values();

        if (! $this->startDate || ! $this->endDate) {
            $this->applyPreset($this->preset !== 'custom' ? $this->preset : 'this_month');
        }
    }

    public function applyPreset(string $preset): void
    {
        $this->preset = $preset;
        $now = Carbon::now();

        if ($preset === 'this_month') {
            $this->startDate = $now->copy()->startOfMonth()->toDateString();
            $this->endDate = $now->copy()->endOfMonth()->toDateString();
        } elseif ($preset === 'last_month') {
            $last = $now->copy()->subMonthNoOverflow();
            $this->startDate = $last->copy()->startOfMonth()->toDateString();
            $this->endDate = $last->copy()->endOfMonth()->toDateString();
        }

        $this->resetPage();
        $this->closeDetail();
    }

    public function updatedStartDate(): void
    {
        $this->preset = 'custom';
        $this->resetPage();
        $this->closeDetail();
    }

    public function updatedEndDate(): void
    {
        $this->preset = 'custom';
        $this->resetPage();
        $this->closeDetail();
    }

    public function updatedDeptId(): void
    {
        $this->resetPage();
    }

    public function updatedBranch(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedThresholdOverride(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->perPage = in_array($this->perPage, [25, 50, 100], true) ? $this->perPage : 25;
        $this->resetPage();
    }

    public function toggleFlaggedFilter(): void
    {
        $this->onlyFlagged = ! $this->onlyFlagged;
        $this->resetPage();
    }

    public function sortByColumn(string $column): void
    {
        $allowed = ['NIK', 'name', 'start_date', 'end_date', 'total_ot', 'actual_ot', 'sessions_count'];
        if (! in_array($column, $allowed, true)) {
            return;
        }

        if ($this->sortBy === $column) {
            $this->sortDir = $this->sortDir === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $column;
            $this->sortDir = in_array($column, ['NIK', 'name'], true) ? 'asc' : 'desc';
        }

        $this->resetPage();
    }

    public function clearFilter(string $filter): void
    {
        match ($filter) {
            'dept_id' => $this->deptId = null,
            'branch' => $this->branch = null,
            'search' => $this->search = '',
            'flagged' => $this->onlyFlagged = false,
            'threshold' => $this->thresholdOverride = null,
            default => null,
        };

        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->deptId = null;
        $this->branch = null;
        $this->search = '';
        $this->onlyFlagged = false;
        $this->thresholdOverride = null;
        $this->sortBy = 'total_ot';
        $this->sortDir = 'desc';
        $this->applyPreset('this_month');
    }

    public function openDetail(string $nik, string $name = ''): void
    {
        $service = app(OvertimeSummaryService::class);
        $summary = $this->fetchSummary($service, false);

        $employee = $summary->first(function (array $row) use ($nik, $name) {
            if ($nik !== '') {
                return $row['NIK'] === $nik;
            }

            return $row['NIK'] === '' && $row['name'] === $name;
        });

        if ($employee) {
            $this->selectedEmployeeKey = $nik !== '' ? "nik:{$nik}" : "name:{$name}";
            $this->selectedEmployee = $employee;
        }
    }

    public function closeDetail(): void
    {
        $this->selectedEmployeeKey = null;
        $this->selectedEmployee = null;
    }

    private function activeThreshold(OvertimeSummaryService $service): float
    {
        if ($this->thresholdOverride !== null && $this->thresholdOverride !== '' && is_numeric($this->thresholdOverride) && (float) $this->thresholdOverride > 0) {
            return (float) $this->thresholdOverride;
        }

        if ($this->startDate && $this->endDate && $this->endDate >= $this->startDate) {
            return $service->calculateDefaultThreshold($this->startDate, $this->endDate);
        }

        return 18.0;
    }

    private function buildFilters(OvertimeSummaryService $service, bool $respectFlagged = true): array
    {
        return [
            'dept_id' => $this->deptId ?: null,
            'branch' => $this->branch ?: null,
            'search' => trim($this->search) !== '' ? trim($this->search) : null,
            'only_flagged' => $respectFlagged && $this->onlyFlagged,
            'threshold_hours' => $this->activeThreshold($service),
            'sort_by' => $this->sortBy,
            'sort_dir' => $this->sortDir,
        ];
    }

    private function fetchSummary(OvertimeSummaryService $service, bool $respectFlagged = true): Collection
    {
        if (! $this->startDate || ! $this->endDate || $this->endDate < $this->startDate) {
            return collect();
        }

        return $service->generateSummary(
            $this->startDate,
            $this->endDate,
            $this->buildFilters($service, $respectFlagged)
        );
    }

    public function getExportUrlProperty(): string
    {
        $params = array_filter([
            'start_date' => $this->startDate,
            'end_date' => $this->endDate,
            'dept_id' => $this->deptId,
            'branch' => $this->branch,
            'q' => trim($this->search) !== '' ? trim($this->search) : null,
            'flagged' => $this->onlyFlagged ? 1 : null,
            'threshold' => ($this->thresholdOverride !== null && $this->thresholdOverride !== '') ? $this->thresholdOverride : null,
            'sort' => $this->sortBy,
            'dir' => $this->sortDir,
        ], fn ($v) => $v !== null && $v !== '');

        return route('overtime.summary.export', $params);
    }

    public function render()
    {
        $service = app(OvertimeSummaryService::class);
        $hasValidRange = $this->startDate && $this->endDate && $this->endDate >= $this->startDate;
        $thresholdHours = $this->activeThreshold($service);

        // Full filtered dataset for KPI cards and department chart (ignoring only_flagged toggle so KPI counts stay accurate)
        $allSummary = $hasValidRange ? $this->fetchSummary($service, false) : collect();

        $totalEmployees = $allSummary->count();
        $totalPlannedHours = round((float) $allSummary->sum('total_ot'), 2);
        $totalActualHours = round((float) $allSummary->sum('actual_ot'), 2);
        $hasAnyActual = $allSummary->contains('has_actual', true);
        $avgHours = $totalEmployees > 0 ? round($totalPlannedHours / $totalEmployees, 2) : 0.0;
        $flaggedCount = $allSummary->where('is_flagged', true)->count();

        $departmentBreakdown = $service->buildDepartmentBreakdown($allSummary)->take(6);

        $tableCollection = $this->onlyFlagged
            ? $allSummary->where('is_flagged', true)->values()
            : $allSummary;

        $page = $this->getPage();
        $perPage = in_array($this->perPage, [25, 50, 100], true) ? $this->perPage : 25;

        $rows = new LengthAwarePaginator(
            $tableCollection->forPage($page, $perPage)->values(),
            $tableCollection->count(),
            $perPage,
            $page,
            ['path' => request()->url(), 'pageName' => 'page']
        );

        $activeDeptName = $this->deptId
            ? collect($this->departments)->firstWhere('id', $this->deptId)['name'] ?? null
            : null;

        return view('livewire.overtime.summary', [
            'rows' => $rows,
            'hasValidRange' => $hasValidRange,
            'thresholdHours' => $thresholdHours,
            'defaultThresholdHours' => $hasValidRange ? $service->calculateDefaultThreshold($this->startDate, $this->endDate) : 18.0,
            'totalEmployees' => $totalEmployees,
            'totalPlannedHours' => $totalPlannedHours,
            'totalActualHours' => $totalActualHours,
            'hasAnyActual' => $hasAnyActual,
            'avgHours' => $avgHours,
            'flaggedCount' => $flaggedCount,
            'departmentBreakdown' => $departmentBreakdown,
            'activeDeptName' => $activeDeptName,
            'exportUrl' => $this->exportUrl,
        ]);
    }
}
