<?php

namespace App\Http\Requests\Order;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BusinessOrderIndexRequest extends FormRequest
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
            'status' => [
                'nullable',
                Rule::in(['pending_payment', 'paid', 'processing', 'ready', 'completed', 'cancelled']),
            ],
            'payment_status' => [
                'nullable',
                Rule::in(['unpaid', 'proof_submitted', 'verified', 'rejected']),
            ],
            'q' => ['nullable', 'string', 'max:80'],
        ];
    }
}
