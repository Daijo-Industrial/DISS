@extends('new.layouts.app')

@section('title', 'Edit Employee Training')
@section('page-title', 'Edit Employee Training')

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
                <li class="font-medium text-slate-700">Edit Training</li>
            </ol>
        </nav>

        {{-- Header --}}
        <x-console.page-header
            title="Edit Training"
            subtitle="Update the details of this training record."
        />

        {{-- Form card --}}
        <x-console.card>
            <x-employee-training-form
                :action="route('employee_trainings.update', $training->id)"
                method="PUT"
                :employees="$employees"
                :employee-id="$training->employee_id"
                :description="$training->description"
                :last-training-at="$training->last_training_at"
                :evaluated="$training->evaluated"
                submit-label="Update"
            />
        </x-console.card>
    </div>
@endsection
