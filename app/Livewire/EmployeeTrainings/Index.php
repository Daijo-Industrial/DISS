<?php

namespace App\Livewire\EmployeeTrainings;

use App\Infrastructure\Persistence\Eloquent\Models\Department;
use App\Models\EmployeeTraining;
use Carbon\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('new.layouts.app')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'dept')]
    public string $department = '';

    #[Url(as: 'status')]
    public string $status = 'all'; // all | pending | due | evaluated

    #[Url(as: 'sort')]
    public string $sortField = 'last_training_at';

    #[Url(as: 'dir')]
    public string $sortDirection = 'desc';

    public int $perPage = 15;

    private const ALLOWED_SORTS = [
        'employee_name',
        'employee_nik',
        'employee_dept',
        'description',
        'last_training_at',
        'evaluated',
    ];

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('training.view'), 403);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedDepartment(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    public function sortBy(string $field): void
    {
        if (! in_array($field, self::ALLOWED_SORTS, true)) {
            return;
        }

        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }

        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'department', 'status']);
        $this->resetPage();
    }

    public function evaluate(int $id): void
    {
        abort_unless(auth()->user()?->can('training.manage'), 403);

        $training = EmployeeTraining::findOrFail($id);
        $training->update(['evaluated' => true]);

        session()->flash('success', 'Training record marked as evaluated.');
    }

    public function delete(int $id): void
    {
        abort_unless(auth()->user()?->can('training.manage'), 403);

        $training = EmployeeTraining::findOrFail($id);
        $training->delete();

        session()->flash('success', 'Training record deleted successfully.');
    }

    public function render()
    {
        $dueThreshold = Carbon::today()->subDays(EmployeeTraining::EVALUATION_DUE_DAYS);

        $kpis = [
            'total' => EmployeeTraining::count(),
            'pending' => EmployeeTraining::where('evaluated', false)->count(),
            'due' => EmployeeTraining::where('evaluated', false)
                ->whereDate('last_training_at', '<=', $dueThreshold)
                ->count(),
            'evaluated' => EmployeeTraining::where('evaluated', true)->count(),
        ];

        $departments = Department::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['dept_no', 'name', 'code']);

        $query = EmployeeTraining::query()
            ->select([
                'employee_trainings.*',
                'employees.name as employee_name',
                'employees.nik as employee_nik',
                'employees.dept_code as employee_dept',
            ])
            ->join('employees', 'employees.id', '=', 'employee_trainings.employee_id')
            ->with('employee.department');

        $searchTerm = trim($this->search);
        if ($searchTerm !== '') {
            $like = '%' . mb_strtolower($searchTerm) . '%';
            $query->where(function ($q) use ($like) {
                $q->whereRaw('LOWER(employees.name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(employees.nik) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(employee_trainings.description) LIKE ?', [$like]);
            });
        }

        if ($this->department !== '') {
            $query->where('employees.dept_code', $this->department);
        }

        match ($this->status) {
            'pending' => $query->where('employee_trainings.evaluated', false),
            'due' => $query->where('employee_trainings.evaluated', false)
                ->whereDate('employee_trainings.last_training_at', '<=', $dueThreshold),
            'evaluated' => $query->where('employee_trainings.evaluated', true),
            default => null,
        };

        $sortColumn = match ($this->sortField) {
            'employee_name' => 'employees.name',
            'employee_nik' => 'employees.nik',
            'employee_dept' => 'employees.dept_code',
            'description' => 'employee_trainings.description',
            'evaluated' => 'employee_trainings.evaluated',
            default => 'employee_trainings.last_training_at',
        };

        $trainings = $query
            ->orderBy($sortColumn, $this->sortDirection === 'asc' ? 'asc' : 'desc')
            ->paginate($this->perPage);

        return view('livewire.employee-trainings.index', [
            'trainings' => $trainings,
            'kpis' => $kpis,
            'departments' => $departments,
            'dueThreshold' => $dueThreshold,
        ]);
    }
}
