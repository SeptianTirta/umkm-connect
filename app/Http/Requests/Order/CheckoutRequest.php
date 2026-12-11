<?php

namespace App\Http\Requests\Order;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $requiresShippingAddress = $this->cartContainsPhysicalProduct();

        return [
            'shipping_address' => [
                Rule::requiredIf($requiresShippingAddress),
                'nullable',
                'string',
                'max:2000',
            ],
            'customer_notes' => ['nullable', 'string', 'max:1000'],
            'customer_notes_by_business' => ['nullable', 'array'],
            'customer_notes_by_business.*' => ['nullable', 'string', 'max:1000'],
        ];
    }

    private function cartContainsPhysicalProduct(): bool
    {
        $customer = $this->user();
        if (! $customer instanceof User) {
            return false;
        }

        return $customer->cart()
            ->whereHas('items.product', fn ($query) => $query->where('item_type', 'physical'))
            ->exists();
    }
}
