<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TopupRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            "amount" => "required|integer|min:10000",
            'idempotency_key' => 'required|uuid',
        ];
    }

    public function messages(): array
    {
        return [
            'amount.required' => 'Nominal top-up wajib diisi.',
            'amount.integer' => 'Nominal top-up harus berupa angka.',
            'amount.min' => 'Minimum top-up adalah Rp 10.000.',
            'idempotency_key.required' => 'Terjadi kesalahan sistem (ID key required).',
            'idempotency_key.uuid' => 'Terjadi kesalahan sistem (ID key invalid).',
        ];
    }

    public function attributes(): array
    {
        return [
            'amount' => 'nominal',
        ];
    }
}
