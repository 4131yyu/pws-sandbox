<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFeedbackRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('manage-feedbacks') ?? false;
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
                'rating' => ['required', 'integer', 'between:1,5'],
                'comment' => ['present', 'nullable', 'string'],
            ];
        }

        return [
            'loan_id' => ['sometimes', 'required', 'integer', $loanExists],
            'rating' => ['sometimes', 'required', 'integer', 'between:1,5'],
            'comment' => ['sometimes', 'nullable', 'string'],
        ];
    }
}
