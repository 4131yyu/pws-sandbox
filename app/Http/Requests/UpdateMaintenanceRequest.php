<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMaintenanceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('manage-maintenances') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $assetExists = Rule::exists('assets', 'id')->whereNull('deleted_at');

        if ($this->isMethod('put')) {
            return [
                'asset_id' => ['required', 'integer', $assetExists],
                'issue_description' => ['required', 'string'],
                'action_taken' => ['present', 'nullable', 'string'],
                'reported_at' => ['sometimes', 'required', 'date'],
            ];
        }

        return [
            'asset_id' => ['sometimes', 'required', 'integer', $assetExists],
            'issue_description' => ['sometimes', 'required', 'string'],
            'action_taken' => ['sometimes', 'nullable', 'string'],
            'reported_at' => ['sometimes', 'required', 'date'],
        ];
    }
}
