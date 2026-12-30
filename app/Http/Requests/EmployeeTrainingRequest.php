<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EmployeeTrainingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('training.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'employee_id' => ['required', 'exists:employees,id'],
            'description' => ['required', 'string', 'max:255'],
            'last_training_at' => ['required', 'date'],
            'evaluated' => ['nullable', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'evaluated' => $this->boolean('evaluated'),
        ]);
    }
}
