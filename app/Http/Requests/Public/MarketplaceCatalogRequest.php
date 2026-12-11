<?php

namespace App\Http\Requests\Public;

use Illuminate\Foundation\Http\FormRequest;

class MarketplaceCatalogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:150'],
            'type' => ['nullable', 'in:physical,creative_service'],
            'category' => ['nullable', 'string', 'max:120'],
            'city' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', 'in:latest,price_asc,price_desc'],
        ];
    }
}
