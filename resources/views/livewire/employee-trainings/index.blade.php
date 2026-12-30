@section('title', 'Employee Trainings')
@section('page-title', 'Employee Trainings')
@section('page-subtitle', 'Manage and monitor employee training records and 3-month evaluations.')

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-5">
    {{-- Header --}}
    <x-console.page-header
        title="Employee Trainings"
        subtitle="Manage and monitor employee training records and 3-month evaluation status."
    >
        <x-slot:actions>
            @can('training.manage')
                <a href="{{ route('employee_trainings.create') }}"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-3.5 py-2 text-xs font-semibold text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-1 transition">
                    <i class="bi bi-plus-lg"></i>
                    Add Training
                </a>
            @endcan
        </x-slot:actions>
    </x-console.page-header>

    {{-- Flash Message --}}
    @if (session('success'))
        <div class="flex items-center justify-between gap-3 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-xs font-medium text-emerald-800">
            <div class="flex items-center gap-2">
                <i class="bi bi-check-circle-fill text-emerald-600"></i>
                <span>{{ session('success') }}</span>
            </div>
        </div>
    @endif

    {{-- KPI Strip --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <x-console.kpi
            label="Total Trainings"
            :value="number_format($kpis['total'])"
            meta="All recorded trainings"
            icon="bi-journal-text"
            tone="neutral"
        />
        <x-console.kpi
            label="Pending Evaluation"
            :value="number_format($kpis['pending'])"
            meta="Not yet evaluated"
            icon="bi-hourglass-split"
            tone="warning"
        />
        <x-console.kpi
            label="Due (>= 75 Days)"
            :value="number_format($kpis['due'])"
            meta="Requires evaluation follow-up"
            icon="bi-exclamation-triangle"
            :tone="$kpis['due'] > 0 ? 'danger' : 'neutral'"
        />
        <x-console.kpi
            label="Evaluated"
            :value="number_format($kpis['evaluated'])"
            meta="Completed evaluation"
            icon="bi-check2-circle"
            tone="success"
        />
    </div>

    {{-- Filter Bar --}}
    <x-console.card>
        <div class="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 flex-1">
                <div>
                    <label for="training_search" class="block text-xs font-medium text-slate-700">Search</label>
                    <input
                        id="training_search"
                        type="text"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Name, NIK, or description..."
                        class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/40"
                    >
                </div>

                <div>
                    <label for="training_department" class="block text-xs font-medium text-slate-700">Department</label>
                    <select
                        id="training_department"
                        wire:model.live="department"
                        class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/40"
                    >
                        <option value="">All Departments</option>
                        @foreach ($departments as $dept)
                            <option value="{{ $dept->dept_no }}">
                                {{ $dept->name }} ({{ $dept->dept_no }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="training_status" class="block text-xs font-medium text-slate-700">Status</label>
                    <select
                        id="training_status"
                        wire:model.live="status"
                        class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/40"
                    >
                        <option value="all">All Statuses</option>
                        <option value="pending">Pending Evaluation</option>
                        <option value="due">Due (&gt;= 75 Days)</option>
                        <option value="evaluated">Evaluated</option>
                    </select>
                </div>
            </div>

            <div class="flex items-center gap-3 shrink-0">
                <div>
                    <label for="training_per_page" class="block text-xs font-medium text-slate-700">Rows</label>
                    <select
                        id="training_per_page"
                        wire:model.live="perPage"
                        class="mt-1 block rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/40"
                    >
                        <option value="10">10</option>
                        <option value="15">15</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                    </select>
                </div>

                @if ($search !== '' || $department !== '' || $status !== 'all')
                    <button
                        type="button"
                        wire:click="resetFilters"
                        class="mt-5 text-xs font-medium text-rose-600 hover:text-rose-700 transition"
                    >
                        Reset
                    </button>
                @endif
            </div>
        </div>
    </x-console.card>

    {{-- Table Card --}}
    <x-console.card title="Training Records" :subtitle="'Showing ' . $trainings->count() . ' of ' . $trainings->total() . ' records'" :padded="false">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-slate-600">
                    <tr>
                        @php
                            $columns = [
                                ['key' => 'employee_name', 'label' => 'Employee', 'align' => 'text-left'],
                                ['key' => 'employee_nik', 'label' => 'NIK', 'align' => 'text-left'],
                                ['key' => 'employee_dept', 'label' => 'Department', 'align' => 'text-left'],
                                ['key' => 'description', 'label' => 'Description', 'align' => 'text-left'],
                                ['key' => 'last_training_at', 'label' => 'Last Training', 'align' => 'text-left'],
                                ['key' => 'evaluated', 'label' => 'Status', 'align' => 'text-left'],
                            ];
                        @endphp
                        @foreach ($columns as $col)
                            <th scope="col" class="px-4 py-2.5 font-semibold {{ $col['align'] }} whitespace-nowrap">
                                <button
                                    type="button"
                                    wire:click="sortBy('{{ $col['key'] }}')"
                                    class="inline-flex items-center gap-1 hover:text-slate-900 transition"
                                >
                                    <span>{{ $col['label'] }}</span>
                                    @if ($sortField === $col['key'])
                                        <i class="bi {{ $sortDirection === 'asc' ? 'bi-caret-up-fill' : 'bi-caret-down-fill' }} text-[10px] text-indigo-600"></i>
                                    @else
                                        <i class="bi bi-arrow-down-up text-[10px] text-slate-400"></i>
                                    @endif
                                </button>
                            </th>
                        @endforeach
                        <th scope="col" class="px-4 py-2.5 font-semibold text-right whitespace-nowrap">
                            Actions
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($trainings as $training)
                        <tr wire:key="training-row-{{ $training->id }}" class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-4 py-2.5 font-medium text-slate-900 whitespace-nowrap">
                                {{ $training->employee_name }}
                            </td>
                            <td class="px-4 py-2.5 text-slate-600 tabular-nums whitespace-nowrap">
                                {{ $training->employee_nik }}
                            </td>
                            <td class="px-4 py-2.5 text-slate-600 whitespace-nowrap">
                                {{ $training->employee?->department?->name ?? $training->employee_dept ?? '—' }}
                            </td>
                            <td class="px-4 py-2.5 text-slate-700 max-w-xs truncate" title="{{ $training->description }}">
                                {{ $training->description }}
                            </td>
                            <td class="px-4 py-2.5 text-slate-600 tabular-nums whitespace-nowrap">
                                {{ optional($training->last_training_at)->format('d-m-Y') }}
                            </td>
                            <td class="px-4 py-2.5 whitespace-nowrap">
                                @if ($training->evaluated)
                                    <x-console.status-badge tone="success">Evaluated</x-console.status-badge>
                                @elseif ($training->is_due)
                                    <x-console.status-badge tone="danger">Due Evaluation</x-console.status-badge>
                                @else
                                    <x-console.status-badge tone="warning">Pending</x-console.status-badge>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('employee_trainings.show', $training->id) }}"
                                        class="inline-flex items-center rounded-md border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-medium text-slate-700 hover:bg-slate-50 transition">
                                        Show
                                    </a>

                                    @can('training.manage')
                                        <a href="{{ route('employee_trainings.edit', $training->id) }}"
                                            class="inline-flex items-center rounded-md border border-amber-300 bg-amber-50 px-2.5 py-1 text-[11px] font-medium text-amber-800 hover:bg-amber-100 transition">
                                            Edit
                                        </a>

                                        @if (! $training->evaluated)
                                            <button
                                                type="button"
                                                wire:click="evaluate({{ $training->id }})"
                                                wire:confirm="Mark this training record as evaluated?"
                                                class="inline-flex items-center rounded-md border border-emerald-300 bg-emerald-50 px-2.5 py-1 text-[11px] font-medium text-emerald-800 hover:bg-emerald-100 transition"
                                            >
                                                Evaluate
                                            </button>
                                        @endif

                                        <button
                                            type="button"
                                            wire:click="delete({{ $training->id }})"
                                            wire:confirm="Are you sure you want to delete this training record?"
                                            class="inline-flex items-center rounded-md border border-rose-300 bg-rose-50 px-2.5 py-1 text-[11px] font-medium text-rose-700 hover:bg-rose-100 transition"
                                        >
                                            Delete
                                        </button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-slate-500">
                                <div class="flex flex-col items-center gap-1.5">
                                    <i class="bi bi-inbox text-2xl text-slate-300"></i>
                                    <p class="text-xs font-medium text-slate-600">No training records found.</p>
                                    @if ($search !== '' || $department !== '' || $status !== 'all')
                                        <button type="button" wire:click="resetFilters" class="text-xs font-medium text-indigo-600 hover:text-indigo-700">
                                            Clear filters
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($trainings->hasPages())
            <div class="px-4 py-3 border-t border-slate-200 bg-slate-50/60">
                {{ $trainings->links() }}
            </div>
        @endif
    </x-console.card>
</div>
