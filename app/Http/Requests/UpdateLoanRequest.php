<?php

namespace App\Http\Requests;

use App\Models\Loan;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

class UpdateLoanRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('manage-loans') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        if ($this->isMethod('put')) {
            return [
                'purpose' => ['required', 'string'],
                'loan_date' => ['required', 'date'],
                'due_date' => ['required', 'date', 'after_or_equal:loan_date'],
            ];
        }

        return [
            'purpose' => ['sometimes', 'required', 'string'],
            'loan_date' => ['sometimes', 'required', 'date'],
            'due_date' => ['sometimes', 'required', 'date'],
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
                if (! $this->isMethod('patch') || $validator->errors()->hasAny(['loan_date', 'due_date'])) {
                    return;
                }

                $loan = $this->route('loan');

                if (! $loan instanceof Loan) {
                    return;
                }

                $loanDate = Carbon::parse($this->input('loan_date', $loan->loan_date->toDateString()));
                $dueDate = Carbon::parse($this->input('due_date', $loan->due_date->toDateString()));

                if ($dueDate->lt($loanDate)) {
                    $validator->errors()->add('due_date', 'Tanggal jatuh tempo harus sama dengan atau setelah tanggal peminjaman.');
                }
            },
        ];
    }
}
