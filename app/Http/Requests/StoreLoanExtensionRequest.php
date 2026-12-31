<?php

namespace App\Http\Requests;

use App\Models\Loan;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreLoanExtensionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create-loan-extensions') ?? false;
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
            'requested_due_date' => ['required', 'date'],
            'reason' => ['required', 'string'],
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
                if ($validator->errors()->hasAny(['loan_id', 'requested_due_date'])) {
                    return;
                }

                $loan = Loan::find($this->integer('loan_id'));

                if ($loan === null) {
                    return;
                }

                if (Carbon::parse($this->input('requested_due_date'))->lte($loan->due_date)) {
                    $validator->errors()->add(
                        'requested_due_date',
                        'Tanggal perpanjangan harus setelah tanggal jatuh tempo saat ini.',
                    );
                }
            },
        ];
    }
}
