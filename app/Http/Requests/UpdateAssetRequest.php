<?php

namespace App\Http\Requests;

use App\Enums\AssetStatus;
use App\Models\Asset;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAssetRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('manage-assets') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $asset = $this->route('asset');
        $assetId = $asset instanceof Asset ? $asset->getKey() : $asset;

        $uniqueCode = Rule::unique('assets', 'code')->ignore($assetId);
        $categoryExists = Rule::exists('categories', 'id')->whereNull('deleted_at');
        $locationExists = Rule::exists('locations', 'id')->whereNull('deleted_at');

        if ($this->isMethod('put')) {
            return [
                'category_id' => ['required', 'integer', $categoryExists],
                'location_id' => ['required', 'integer', $locationExists],
                'code' => ['required', 'string', 'max:50', $uniqueCode],
                'name' => ['required', 'string', 'max:255'],
                'description' => ['present', 'nullable', 'string'],
                'status' => ['required', Rule::enum(AssetStatus::class)],
            ];
        }

        return [
            'category_id' => ['sometimes', 'required', 'integer', $categoryExists],
            'location_id' => ['sometimes', 'required', 'integer', $locationExists],
            'code' => ['sometimes', 'required', 'string', 'max:50', $uniqueCode],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'status' => ['sometimes', 'required', Rule::enum(AssetStatus::class)],
        ];
    }
}
