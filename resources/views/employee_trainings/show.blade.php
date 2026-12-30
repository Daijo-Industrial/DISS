@extends('new.layouts.app')

@section('title', 'Employee Training Detail')
@section('page-title', 'Employee Training Detail')

@section('content')
    <div class="max-w-4xl px-4 py-6 mx-auto space-y-5">
        {{-- Breadcrumb --}}
        <nav aria-label="Breadcrumb" class="text-xs">
            <ol class="flex flex-wrap gap-1 text-slate-500">
                <li>
                    <a href="{{ route('employee_trainings.index') }}" class="hover:text-slate-700">
                        Employee Trainings
                    </a>
                </li>
                <li aria-hidden="true" class="text-slate-400">/</li>
                <li class="font-medium text-slate-700">Detail</li>
            </ol>
        </nav>

        {{-- Header --}}
        <x-console.page-header
            title="Employee Training Details"
            subtitle="Detailed information and audit history for this training record."
        >
            <x-slot:actions>
                <a href="{{ route('employee_trainings.index') }}"
                    class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-medium text-slate-700 shadow-sm hover:bg-slate-50 transition">
                    Back to List
                </a>
            </x-slot:actions>
        </x-console.page-header>

        {{-- Details card --}}
        <x-console.card title="Record Summary" :padded="false">
            <div class="p-5 grid gap-5 md:grid-cols-2">
                {{-- Employee details --}}
                <section class="space-y-2">
                    <h2 class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">
                        Employee Details
                    </h2>
                    <div class="p-4 space-y-1.5 border rounded-lg border-slate-200 bg-slate-50/60 text-xs">
                        <p>
                            <span class="font-medium text-slate-600">Name:</span>
                            <span class="ml-1 text-slate-900">{{ $training->employee?->name ?? '—' }}</span>
                        </p>
                        <p>
                            <span class="font-medium text-slate-600">NIK:</span>
                            <span class="ml-1 text-slate-900 tabular-nums">{{ $training->employee?->nik ?? '—' }}</span>
                        </p>
                        <p>
                            <span class="font-medium text-slate-600">Department:</span>
                            <span class="ml-1 text-slate-900">
                                {{ $training->employee?->department?->name ?? $training->employee?->dept_code ?? '—' }}
                            </span>
                        </p>
                    </div>
                </section>

                {{-- Training details --}}
                <section class="space-y-2">
                    <h2 class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">
                        Training Details
                    </h2>
                    <div class="p-4 space-y-1.5 border rounded-lg border-slate-200 bg-slate-50/60 text-xs">
                        <p>
                            <span class="font-medium text-slate-600">Description:</span>
                            <span class="ml-1 text-slate-900">{{ $training->description }}</span>
                        </p>
                        <p>
                            <span class="font-medium text-slate-600">Last Training Date:</span>
                            <span class="ml-1 text-slate-900 tabular-nums">
                                {{ optional($training->last_training_at)->format('d-m-Y') }}
                            </span>
                        </p>
                        <p class="flex items-center gap-2">
                            <span class="font-medium text-slate-600">Status:</span>
                            @if ($training->evaluated)
                                <x-console.status-badge tone="success">Evaluated</x-console.status-badge>
                            @elseif ($training->is_due)
                                <x-console.status-badge tone="danger">Due Evaluation</x-console.status-badge>
                            @else
                                <x-console.status-badge tone="warning">Pending</x-console.status-badge>
                            @endif
                        </p>
                    </div>
                </section>
            </div>

            {{-- Footer actions --}}
            @can('training.manage')
                <div class="flex flex-wrap items-center justify-end gap-2 px-5 py-3 bg-slate-50 border-t border-slate-200">
                    @if (! $training->evaluated)
                        <form action="{{ route('employee_trainings.evaluate', $training->id) }}" method="POST"
                            onsubmit="return confirm('Mark this training as evaluated?');">
                            @csrf
                            @method('PATCH')
                            <button type="submit"
                                class="inline-flex items-center rounded-lg border border-emerald-300 bg-emerald-50 px-3.5 py-1.5 text-xs font-medium text-emerald-800 hover:bg-emerald-100 transition">
                                Evaluate
                            </button>
                        </form>
                    @endif

                    <a href="{{ route('employee_trainings.edit', $training->id) }}"
                        class="inline-flex items-center rounded-lg border border-amber-300 bg-amber-50 px-3.5 py-1.5 text-xs font-medium text-amber-800 hover:bg-amber-100 transition">
                        Edit
                    </a>

                    <form action="{{ route('employee_trainings.destroy', $training->id) }}" method="POST"
                        onsubmit="return confirm('Are you sure you want to delete this training record?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                            class="inline-flex items-center rounded-lg border border-rose-300 bg-rose-50 px-3.5 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-100 transition">
                            Delete
                        </button>
                    </form>
                </div>
            @endcan
        </x-console.card>

        {{-- Activity History --}}
        <x-console.card title="Activity History" subtitle="Audit trail recorded for this training entry" :padded="false">
            <ul class="divide-y divide-slate-100 text-xs">
                @forelse ($training->activities->sortByDesc('created_at') as $activity)
                    <li class="px-4 py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                        <div class="space-y-0.5">
                            <p class="font-medium text-slate-900">
                                {{ ucfirst($activity->event ?? $activity->description) }}
                                @if ($activity->causer)
                                    <span class="font-normal text-slate-500">by {{ $activity->causer->name }}</span>
                                @endif
                            </p>
                            @php
                                $changes = $activity->properties['attributes'] ?? [];
                                $old = $activity->properties['old'] ?? [];
                            @endphp
                            @if (! empty($changes))
                                <div class="text-[11px] text-slate-500 space-x-2">
                                    @foreach ($changes as $field => $value)
                                        @if (! in_array($field, ['updated_at', 'created_at'], true))
                                            <span>
                                                <span class="font-medium text-slate-600">{{ $field }}:</span>
                                                @if (array_key_exists($field, $old))
                                                    <span class="line-through text-slate-400">{{ is_bool($old[$field]) ? ($old[$field] ? 'Yes' : 'No') : $old[$field] }}</span>
                                                    &rarr;
                                                @endif
                                                <span class="text-slate-700">{{ is_bool($value) ? ($value ? 'Yes' : 'No') : $value }}</span>
                                            </span>
                                        @endif
                                    @endforeach
                                </div>
                            @endif
                        </div>
                        <span class="text-[11px] text-slate-400 tabular-nums shrink-0">
                            {{ $activity->created_at?->format('d-m-Y H:i') }}
                        </span>
                    </li>
                @empty
                    <li class="px-4 py-6 text-center text-slate-500">
                        No activity recorded yet.
                    </li>
                @endforelse
            </ul>
        </x-console.card>
    </div>
@endsection
