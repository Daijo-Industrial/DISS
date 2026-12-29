<?php

namespace App\Livewire\Admin;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Activitylog\Models\Activity;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditLogPage extends Component
{
    use WithPagination;

    public string $search = '';
    public string $logNameFilter = '';
    public string $eventFilter = '';
    public string $subjectFilter = '';
    public string $dateFilter = '';
    public string $startDate = '';
    public string $endDate = '';
    public int $perPage = 25;
    public ?int $selectedActivityId = null;

    protected $queryString = [
        'search' => ['except' => ''],
        'logNameFilter' => ['except' => ''],
        'eventFilter' => ['except' => ''],
        'subjectFilter' => ['except' => ''],
        'dateFilter' => ['except' => ''],
        'perPage' => ['except' => 25],
    ];

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('system.admin'), 403);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingLogNameFilter(): void
    {
        $this->resetPage();
    }

    public function updatingEventFilter(): void
    {
        $this->resetPage();
    }

    public function updatingSubjectFilter(): void
    {
        $this->resetPage();
    }

    public function updatingDateFilter(): void
    {
        $this->resetPage();
    }

    public function updatingStartDate(): void
    {
        $this->resetPage();
    }

    public function updatingEndDate(): void
    {
        $this->resetPage();
    }

    public function updatingPerPage(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'logNameFilter', 'eventFilter', 'subjectFilter', 'dateFilter', 'startDate', 'endDate']);
        $this->perPage = 25;
        $this->resetPage();
    }

    public function applyQuickFilter(string $type): void
    {
        $this->reset(['search', 'logNameFilter', 'eventFilter', 'subjectFilter', 'dateFilter', 'startDate', 'endDate']);

        if ($type === 'today') {
            $this->dateFilter = 'today';
        } elseif ($type === 'deleted') {
            $this->eventFilter = 'deleted';
        }

        $this->resetPage();
    }

    public function inspectActivity(int $id): void
    {
        $this->selectedActivityId = $id;
    }

    public function closeInspection(): void
    {
        $this->selectedActivityId = null;
    }

    public function exportCsv(): StreamedResponse
    {
        abort_unless(auth()->user()?->can('system.admin'), 403);

        $filename = 'audit-logs-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, [
                'ID',
                'Timestamp',
                'Event',
                'Log Name',
                'Actor',
                'Actor Email',
                'Subject Type',
                'Subject ID',
                'Description',
            ]);

            $this->buildFilteredQuery(includeSubject: false)
                ->chunk(500, function ($rows) use ($handle) {
                    foreach ($rows as $activity) {
                        fputcsv($handle, [
                            $activity->id,
                            $activity->created_at?->toDateTimeString() ?? '',
                            $this->sanitizeCsvCell($activity->event ?? ''),
                            $this->sanitizeCsvCell($activity->log_name ?? ''),
                            $this->sanitizeCsvCell($activity->causer?->name ?? 'System'),
                            $this->sanitizeCsvCell($activity->causer?->email ?? ''),
                            $this->sanitizeCsvCell($activity->subject_type ? class_basename($activity->subject_type) : ''),
                            $activity->subject_id ?? '',
                            $this->sanitizeCsvCell($activity->description ?? ''),
                        ]);
                    }
                });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function sanitizeCsvCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }

        return $value;
    }

    private function buildFilteredQuery(bool $includeSubject = true): Builder
    {
        $relations = $includeSubject ? ['causer', 'subject'] : ['causer'];
        $query = Activity::with($relations)->latest('id');

        if ($this->search !== '') {
            $searchTerm = '%' . $this->search . '%';
            $query->where(function ($q) use ($searchTerm) {
                $q->where('description', 'like', $searchTerm)
                    ->orWhere('event', 'like', $searchTerm)
                    ->orWhere('log_name', 'like', $searchTerm)
                    ->orWhere('subject_id', 'like', $searchTerm)
                    ->orWhereHasMorph('causer', '*', function ($causerQuery) use ($searchTerm) {
                        $causerQuery->where('name', 'like', $searchTerm)
                            ->orWhere('email', 'like', $searchTerm);
                    })
                    ->orWhere('subject_type', 'like', $searchTerm);
            });
        }

        if ($this->logNameFilter !== '') {
            $query->where('log_name', $this->logNameFilter);
        }

        if ($this->eventFilter !== '') {
            $query->where('event', $this->eventFilter);
        }

        if ($this->subjectFilter !== '') {
            $query->where('subject_type', $this->subjectFilter);
        }

        if ($this->dateFilter === 'today') {
            $query->where('created_at', '>=', Carbon::today());
        } elseif ($this->dateFilter === '7days') {
            $query->where('created_at', '>=', Carbon::now()->subDays(7));
        } elseif ($this->dateFilter === '30days') {
            $query->where('created_at', '>=', Carbon::now()->subDays(30));
        } elseif ($this->dateFilter === 'custom') {
            if ($this->startDate !== '') {
                $query->where('created_at', '>=', Carbon::parse($this->startDate)->startOfDay());
            }
            if ($this->endDate !== '') {
                $query->where('created_at', '<=', Carbon::parse($this->endDate)->endOfDay());
            }
        }

        return $query;
    }

    public function render()
    {
        $totalLogs = Activity::count();
        $todayLogs = Activity::where('created_at', '>=', Carbon::today())->count();
        $deletedLogs = Activity::where('event', 'deleted')->count();
        $activeCausers = Activity::where('created_at', '>=', Carbon::now()->subHours(24))
            ->whereNotNull('causer_id')
            ->distinct('causer_id')
            ->count('causer_id');

        $availableLogNames = Activity::query()
            ->whereNotNull('log_name')
            ->distinct()
            ->orderBy('log_name')
            ->pluck('log_name')
            ->toArray();

        $availableSubjects = Activity::query()
            ->whereNotNull('subject_type')
            ->distinct()
            ->pluck('subject_type')
            ->mapWithKeys(fn ($type) => [$type => class_basename($type)])
            ->sort()
            ->toArray();

        $activities = $this->buildFilteredQuery()->paginate($this->perPage);

        $selectedActivity = $this->selectedActivityId
            ? Activity::with(['causer', 'subject'])->find($this->selectedActivityId)
            : null;

        $parsedDiff = [];
        if ($selectedActivity && ! empty($selectedActivity->properties)) {
            $props = $selectedActivity->properties;
            $old = $props['old'] ?? [];
            $attributes = $props['attributes'] ?? [];

            if (! empty($attributes) || ! empty($old)) {
                $keys = array_unique(array_merge(array_keys($old), array_keys($attributes)));
                foreach ($keys as $key) {
                    $oldVal = $old[$key] ?? null;
                    $newVal = $attributes[$key] ?? null;

                    $parsedDiff[] = [
                        'field' => $key,
                        'old' => is_array($oldVal) || is_object($oldVal) ? json_encode($oldVal) : (string) $oldVal,
                        'new' => is_array($newVal) || is_object($newVal) ? json_encode($newVal) : (string) $newVal,
                        'changed' => $oldVal !== $newVal,
                    ];
                }
            }
        }

        return view('livewire.admin.audit-log-page', [
            'activities' => $activities,
            'totalLogs' => $totalLogs,
            'todayLogs' => $todayLogs,
            'deletedLogs' => $deletedLogs,
            'activeCausers' => $activeCausers,
            'availableLogNames' => $availableLogNames,
            'availableSubjects' => $availableSubjects,
            'selectedActivity' => $selectedActivity,
            'parsedDiff' => $parsedDiff,
        ])->layout('new.layouts.app');
    }
}
