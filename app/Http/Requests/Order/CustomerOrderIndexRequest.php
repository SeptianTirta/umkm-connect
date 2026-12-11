<?php

namespace App\Http\Requests\Order;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CustomerOrderIndexRequest extends FormRequest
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
        return [
            'group' => ['nullable', 'string', 'max:40'],
            'status' => [
                'nullable',
                Rule::in(['pending_payment', 'paid', 'processing', 'ready', 'completed', 'cancelled']),
            ],
        ];
    }
}
