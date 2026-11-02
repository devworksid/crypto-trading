<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentMethodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', 'string', Rule::in(['crypto', 'bank', 'e_wallet'])],
            'label' => ['required', 'string', 'max:255'],
            'asset' => ['required_if:type,crypto', 'nullable', 'string', 'max:20'],
            'chain' => ['nullable', 'string', 'max:100'],
            'address' => ['required_if:type,crypto', 'nullable', 'string', 'max:255'],
            'qr_image' => ['nullable', 'image', 'max:4096'],
            'bank_name' => ['required_if:type,bank,e_wallet', 'nullable', 'string', 'max:255'],
            'account_number' => ['required_if:type,bank,e_wallet', 'nullable', 'string', 'max:100'],
            'account_holder' => ['required_if:type,bank,e_wallet', 'nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
