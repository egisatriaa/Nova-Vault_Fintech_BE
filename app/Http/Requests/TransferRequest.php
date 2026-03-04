<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
class TransferRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return [
            "to_account_number" => "required|string|size:10|exists:users,account_number",
            "amount" => "required|integer|min:10000",
            "idempotency_key" => "required|uuid",
            "description" => "nullable|string|max:255"
        ];
    }

    public function messages(): array
    {
        return [
            'to_account_number.required' => 'Nomor rekening tujuan wajib diisi.',
            'to_account_number.size' => 'Nomor rekening tujuan harus terdiri dari 10 karakter.',
            'to_account_number.exists' => 'Nomor rekening tujuan tidak valid.',
            'amount.required' => 'Nominal transfer wajib diisi.',
            'amount.integer' => 'Nominal transfer harus berupa angka.',
            'amount.min' => 'Minimum transfer adalah Rp 10.000.',
            'idempotency_key.required' => 'Terjadi kesalahan sistem (ID key required).',
            'idempotency_key.uuid' => 'Terjadi kesalahan sistem (ID key invalid).',
        ];
    }

    public function attributes(): array
    {
        return [
            'to_account_number' => 'nomor rekening tujuan',
            'amount' => 'nominal',
        ];
    }
}
