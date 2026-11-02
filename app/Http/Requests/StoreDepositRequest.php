<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDepositRequest extends FormRequest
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
            'method' => ['required', 'string', 'in:crypto,bank_transfer,e_wallet'],
            // Crypto deposits: user picks one of the admin-managed wallet
            // addresses (payment_methods.id) — the credited asset is derived
            // server-side from that record, never trusted directly from
            // client input.
            'network' => [
                'required_if:method,crypto', 'nullable', 'integer',
                Rule::exists('payment_methods', 'id')->where('type', 'crypto')->where('is_active', true),
            ],
            // Fiat deposits (bank transfer / e-wallet): user picks a currency
            // instead, and the amount is converted to USDT server-side.
            'currency' => ['required_unless:method,crypto', 'nullable', 'string', Rule::in(array_keys(config('currency.rates')))],
            // Which bank/e-wallet the money was actually sent FROM — always
            // required for fiat methods (never optional, even though the
            // destination account itself is only relayed over chat) since
            // it's what admin cross-checks against the proof screenshot.
            'sender_provider' => ['required_unless:method,crypto', 'nullable', 'string', 'max:100'],
            'amount' => ['required', 'numeric', 'regex:/^\d{1,15}(\.\d{1,8})?$/', 'gt:0'],
            'proof_image' => ['required', 'image', 'max:4096'],
        ];
    }
}
