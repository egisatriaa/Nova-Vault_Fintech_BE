<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
class TransferPhoneRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return [
            "to_phone" => "required|string|size:12|exists:users,phone",
            "amount" => "required|integer|min:1",
            "idempotency_key" => "required|uuid",
            "description" => "nullable|string|max:255"
        ];
    }

    public function messages(): array
    {
        return [
            "to_phone.required" => "Nomor telepon tujuan wajib diisi.",
            "to_phone.size" => "Nomor telepon tujuan harus terdiri dari 12 karakter.",
            "to_phone.exists" => "Nomor telepon tujuan tidak terdaftar.",
            "amount.required" => "Nominal transfer wajib diisi.",
            "amount.integer" => "Nominal transfer harus berupa angka.",
            "amount.min" => "Nominal transfer minimal Rp 1.",
            "idempotency_key.required" => "Terjadi kesalahan sistem (ID key required).",
            "idempotency_key.uuid" => "Terjadi kesalahan sistem (ID key invalid).",
        ];
    }

    public function attributes(): array
    {
        return [
            "to_phone" => "nomor telepon tujuan",
            "amount" => "nominal",
        ];
    }
}
