@extends('new.layouts.app')

@section('title', 'Add Employee Training')
@section('page-title', 'Add Employee Training')

@section('content')
    <div class="max-w-3xl px-4 py-6 mx-auto space-y-5">
        {{-- Breadcrumb --}}
        <nav aria-label="Breadcrumb" class="text-xs">
            <ol class="flex flex-wrap gap-1 text-slate-500">
                <li>
                    <a href="{{ route('employee_trainings.index') }}" class="hover:text-slate-700">
                        Employee Trainings
                    </a>
                </li>
                <li aria-hidden="true" class="text-slate-400">/</li>
                <li class="font-medium text-slate-700">Add Training</li>
            </ol>
        </nav>

        {{-- Header --}}
        <x-console.page-header
            title="Add Training"
            subtitle="Create a new training record for an employee."
        />

        {{-- Form card --}}
        <x-console.card>
            <x-employee-training-form :action="route('employee_trainings.store')" :employees="$employees" submit-label="Save" />
        </x-console.card>
    </div>
@endsection
