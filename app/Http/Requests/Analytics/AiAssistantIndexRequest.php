<?php

namespace App\Http\Requests\Analytics;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AiAssistantIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->currentBusiness() !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'type' => ['nullable', Rule::in([
                'restock',
                'pricing_alert',
                'promotion_creative',
                'sales_forecast',
            ])],
        ];
    }
}
