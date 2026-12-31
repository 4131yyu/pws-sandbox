<?php

namespace App\Http\Requests;

use App\Models\Vendor;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVendorRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('manage-vendors') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $vendor = $this->route('vendor');
        $vendorId = $vendor instanceof Vendor ? $vendor->getKey() : $vendor;

        $uniqueName = Rule::unique('vendors', 'name')->ignore($vendorId);

        if ($this->isMethod('put')) {
            return [
                'name' => ['required', 'string', 'max:255', $uniqueName],
                'contact_person' => ['present', 'nullable', 'string', 'max:255'],
                'phone' => ['present', 'nullable', 'string', 'max:50'],
                'email' => ['present', 'nullable', 'email', 'max:255'],
                'address' => ['present', 'nullable', 'string'],
            ];
        }

        return [
            'name' => ['sometimes', 'required', 'string', 'max:255', $uniqueName],
            'contact_person' => ['sometimes', 'nullable', 'string', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:50'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'address' => ['sometimes', 'nullable', 'string'],
        ];
    }
}
