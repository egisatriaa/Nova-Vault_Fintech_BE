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
}
