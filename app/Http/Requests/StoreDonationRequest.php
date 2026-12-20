<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDonationRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return ['donor_name' => ['required', 'string', 'max:255'], 'email' => ['required', 'email:rfc', 'max:255'], 'phone' => ['nullable', 'string', 'max:30'], 'amount' => ['required', 'numeric', 'gt:0', 'max:999999999.99'], 'payment_method' => ['required', 'string', 'max:100'], 'transaction_id' => ['nullable', 'string', 'max:255'], 'message' => ['nullable', 'string', 'max:5000']];
    }
}
