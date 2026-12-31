<?php

namespace App\Http\Requests;

use App\Models\LoanItem;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateLoanItemRequest extends FormRequest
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
        $loanExists = Rule::exists('loans', 'id');
        $assetExists = Rule::exists('assets', 'id')->whereNull('deleted_at');

        if ($this->isMethod('put')) {
            return [
                'loan_id' => ['required', 'integer', $loanExists],
                'asset_id' => ['required', 'integer', $assetExists],
            ];
        }

        return [
            'loan_id' => ['sometimes', 'required', 'integer', $loanExists],
            'asset_id' => ['sometimes', 'required', 'integer', $assetExists],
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

                $loanItem = $this->route('loan_item');

                if (! $loanItem instanceof LoanItem) {
                    return;
                }

                $loanId = $this->has('loan_id') ? $this->integer('loan_id') : $loanItem->loan_id;
                $assetId = $this->has('asset_id') ? $this->integer('asset_id') : $loanItem->asset_id;

                $exists = LoanItem::query()
                    ->where('loan_id', $loanId)
                    ->where('asset_id', $assetId)
                    ->whereKeyNot($loanItem->getKey())
                    ->exists();

                if ($exists) {
                    $validator->errors()->add('asset_id', 'Aset sudah terdaftar pada peminjaman ini.');
                }
            },
        ];
    }
}
