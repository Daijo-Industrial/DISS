<?php

namespace App\Http\Controllers;

use App\Http\Requests\EmployeeTrainingRequest;
use App\Infrastructure\Persistence\Eloquent\Models\Employee;
use App\Models\EmployeeTraining;

class EmployeeTrainingController extends Controller
{
    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $employees = Employee::orderBy('name')->get(['id', 'name', 'nik', 'dept_code']);

        return view('employee_trainings.create', compact('employees'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(EmployeeTrainingRequest $request)
    {
        EmployeeTraining::create($request->validated());

        return redirect()
            ->route('employee_trainings.index')
            ->with('success', 'Training record added successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $training = EmployeeTraining::with(['employee.department', 'activities.causer'])
            ->findOrFail($id);

        return view('employee_trainings.show', compact('training'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $training = EmployeeTraining::findOrFail($id);
        $employees = Employee::orderBy('name')->get(['id', 'name', 'nik', 'dept_code']);

        return view('employee_trainings.edit', compact('training', 'employees'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(EmployeeTrainingRequest $request, string $id)
    {
        $training = EmployeeTraining::findOrFail($id);
        $training->update($request->validated());

        return redirect()
            ->route('employee_trainings.index')
            ->with('success', 'Training record updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $training = EmployeeTraining::findOrFail($id);
        $training->delete();

        return redirect()
            ->route('employee_trainings.index')
            ->with('success', 'Training record deleted successfully.');
    }

    /**
     * Update the evaluation status of the specified resource.
     */
    public function evaluate(string $id)
    {
        $training = EmployeeTraining::findOrFail($id);
        $training->update(['evaluated' => true]);

        return redirect()
            ->route('employee_trainings.index')
            ->with('success', 'Training record evaluated successfully.');
    }
}
