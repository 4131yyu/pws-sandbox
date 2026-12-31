<?php

namespace App\Http\Requests;

use App\Models\LoanItem;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreLoanItemRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('manage-loan-items') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'loan_id' => ['required', 'integer', Rule::exists('loans', 'id')],
            'asset_id' => [
                'required',
                'integer',
                Rule::exists('assets', 'id')->whereNull('deleted_at'),
            ],
        ];
    }

    /**
     * Get the validation callbacks that apply to the request.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['loan_id', 'asset_id'])) {
                    return;
                }

                $exists = LoanItem::query()
                    ->where('loan_id', $this->integer('loan_id'))
                    ->where('asset_id', $this->integer('asset_id'))
                    ->exists();

                if ($exists) {
                    $validator->errors()->add('asset_id', 'Aset sudah terdaftar pada peminjaman ini.');
                }
            },
        ];
    }
}
