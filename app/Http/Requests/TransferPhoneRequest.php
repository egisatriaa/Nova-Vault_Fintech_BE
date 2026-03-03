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
}
