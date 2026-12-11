<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VerifyBusinessRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->role === 'admin';
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'verification_status' => ['required', 'string', Rule::in(['approved', 'revision_required', 'rejected'])],
            'verification_note' => [
                'nullable',
                'string',
                'max:1000',
                Rule::requiredIf(fn () => in_array($this->input('verification_status'), ['revision_required', 'rejected'], true)),
            ],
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
            'verification_status.required' => 'Status verifikasi wajib dipilih.',
            'verification_status.in' => 'Status verifikasi tidak valid.',
            'verification_note.required' => 'Catatan verifikasi wajib diisi jika usaha diminta revisi atau ditolak.',
            'verification_note.max' => 'Catatan verifikasi maksimal 1000 karakter.',
        ];
    }
}
