<?php

namespace App\Http\Requests\Business;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStockAdjustmentRequest extends FormRequest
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
            'product_id' => [
                'required',
                'integer',
                Rule::exists('products', 'id')
                    ->where('business_id', $businessId)
                    ->where('item_type', 'physical'),
            ],
            'direction' => ['required', Rule::in(['in', 'out'])],
            'qty' => ['required', 'integer', 'min:1'],
            'notes' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'product_id.exists' => 'Pilih produk fisik milik usaha Anda.',
            'direction.in' => 'Pilih arah stok masuk atau stok keluar.',
            'qty.required' => 'Jumlah stok wajib diisi.',
            'qty.integer' => 'Jumlah stok harus berupa bilangan bulat.',
            'qty.min' => 'Jumlah stok minimal 1.',
            'notes.required' => 'Alasan penyesuaian stok wajib diisi.',
            'notes.max' => 'Alasan penyesuaian maksimal 255 karakter.',
        ];
    }
}
