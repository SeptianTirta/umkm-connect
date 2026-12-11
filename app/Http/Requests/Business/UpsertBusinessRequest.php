<?php

namespace App\Http\Requests\Business;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpsertBusinessRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && in_array($user->role, ['umkm_owner', 'creative_partner'], true);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $expectedType = $this->user()?->role === 'creative_partner' ? 'creative' : 'product';

        return [
            'name' => ['required', 'string', 'max:150'],
            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')->where('type', $expectedType),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
            'address' => ['required', 'string', 'max:1000'],
            'district' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'bank_name' => ['nullable', 'string', 'max:50'],
            'bank_account_number' => ['nullable', 'string', 'max:50'],
            'bank_account_holder' => ['nullable', 'string', 'max:100'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * Get custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama usaha wajib diisi.',
            'name.max' => 'Nama usaha maksimal 150 karakter.',
            'category_id.required' => 'Kategori usaha wajib dipilih.',
            'category_id.exists' => 'Kategori yang dipilih tidak valid atau tidak sesuai dengan peran usaha Anda.',
            'address.required' => 'Alamat lengkap usaha wajib diisi.',
            'district.required' => 'Kecamatan wajib diisi.',
            'city.required' => 'Kota atau Kabupaten wajib diisi.',
            'logo.image' => 'Logo usaha harus berupa file gambar.',
            'logo.mimes' => 'Format logo hanya mendukung JPG, JPEG, PNG, atau WEBP.',
            'logo.max' => 'Ukuran logo maksimal 2MB.',
        ];
    }
}
