<?php

namespace App\Http\Requests;

use App\Models\Department;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDepartmentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('manage-departments') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $department = $this->route('department');
        $departmentId = $department instanceof Department ? $department->getKey() : $department;

        $uniqueName = Rule::unique('departments', 'name')->ignore($departmentId);
        $uniqueCode = Rule::unique('departments', 'code')->ignore($departmentId);

        if ($this->isMethod('put')) {
            return [
                'name' => ['required', 'string', 'max:255', $uniqueName],
                'code' => ['required', 'string', 'max:50', $uniqueCode],
                'description' => ['present', 'nullable', 'string'],
            ];
        }

        return [
            'name' => ['sometimes', 'required', 'string', 'max:255', $uniqueName],
            'code' => ['sometimes', 'required', 'string', 'max:50', $uniqueCode],
            'description' => ['sometimes', 'nullable', 'string'],
        ];
    }
}
