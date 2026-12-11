<?php

namespace App\Http\Requests\Business;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InventoryIndexRequest extends FormRequest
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
        $businessId = $this->user()?->currentBusiness()?->id;

        return [
            'low_stock' => ['sometimes', 'boolean'],
            'q' => ['nullable', 'string', 'max:100'],
            'product_id' => [
                'nullable',
                'integer',
                Rule::exists('products', 'id')
                    ->where('business_id', $businessId)
                    ->where('item_type', 'physical'),
            ],
            'type' => [
                'nullable',
                Rule::in(['initial', 'purchase_in', 'sale_out', 'return_in', 'adjustment']),
            ],
        ];
    }
}
