<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFineRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('manage-fines') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $loanExists = Rule::exists('loans', 'id');

        if ($this->isMethod('put')) {
            return [
                'loan_id' => ['required', 'integer', $loanExists],
                'amount' => ['required', 'integer', 'min:1'],
                'reason' => ['required', 'string'],
            ];
        }

        return [
            'loan_id' => ['sometimes', 'required', 'integer', $loanExists],
            'amount' => ['sometimes', 'required', 'integer', 'min:1'],
            'reason' => ['sometimes', 'required', 'string'],
        ];
    }
}
