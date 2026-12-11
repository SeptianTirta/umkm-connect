<?php

namespace App\Http\Requests\Business;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && in_array($user->role, ['umkm_owner', 'creative_partner'], true)
            && $user->currentBusiness() !== null;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $businessType = $this->user()?->currentBusiness()?->business_type;
        $physical = $businessType === 'product';

        return [
            'name' => ['required', 'string', 'max:150'],
            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')->where('type', $businessType),
            ],
            'sku' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'unit' => ['required', 'string', 'max:30'],
            'is_active' => ['sometimes', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'initial_stock' => [$physical ? 'required' : 'exclude', 'integer', 'min:0'],
            'min_stock' => [$physical ? 'required' : 'exclude', 'integer', 'min:0'],
            'lead_time_days' => [$physical ? 'required' : 'exclude', 'integer', 'min:0'],
        ];
    }
}
