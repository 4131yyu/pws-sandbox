<?php

namespace App\Http\Requests;

use App\Models\Loan;
use App\Models\LoanExtension;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateLoanExtensionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('manage-loan-extensions') ?? false;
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
                'requested_due_date' => ['required', 'date'],
                'reason' => ['required', 'string'],
            ];
        }

        return [
            'loan_id' => ['sometimes', 'required', 'integer', $loanExists],
            'requested_due_date' => ['sometimes', 'required', 'date'],
            'reason' => ['sometimes', 'required', 'string'],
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
                if (! $this->has('loan_id') && ! $this->has('requested_due_date')) {
                    return;
                }

                if ($validator->errors()->hasAny(['loan_id', 'requested_due_date'])) {
                    return;
                }

                $loanExtension = $this->route('loan_extension');

                if (! $loanExtension instanceof LoanExtension) {
                    return;
                }

                $loanId = $this->has('loan_id') ? $this->integer('loan_id') : $loanExtension->loan_id;
                $loan = Loan::find($loanId);

                if ($loan === null) {
                    return;
                }

                $requestedDueDate = $this->has('requested_due_date')
                    ? Carbon::parse($this->input('requested_due_date'))
                    : $loanExtension->requested_due_date;

                if ($requestedDueDate->lte($loan->due_date)) {
                    $validator->errors()->add(
                        'requested_due_date',
                        'Tanggal perpanjangan harus setelah tanggal jatuh tempo saat ini.',
                    );
                }
            },
        ];
    }
}
