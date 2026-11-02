<?php

namespace App\Http\Requests;

use App\Services\Withdrawal\WithdrawalService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWithdrawalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * `network` doubles as the receiving rail label: blockchain network for
     * crypto, bank name for bank transfers, provider name for e-wallets.
     * `account_name` is the holder of the bank account / e-wallet.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $method = $this->input('method');

        return [
            'asset' => ['required', 'string', 'max:20'],
            'method' => ['required', 'string', 'in:crypto,bank_transfer,e_wallet'],

            'network' => $method === 'crypto'
                ? ['required', 'string', 'max:50', Rule::in(WithdrawalService::cryptoNetworks())]
                : ['nullable', 'string', 'max:50'],

            'account_name' => in_array($method, ['bank_transfer', 'e_wallet'], true)
                ? ['required', 'string', 'max:255']
                : ['nullable', 'string', 'max:255'],

            'amount' => ['required', 'numeric', 'regex:/^\d{1,12}(\.\d{1,8})?$/', 'gt:0'],
            'destination' => ['required', 'string', 'max:255'],
            'withdrawal_password' => ['required', 'digits:6'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'network.required' => 'Pilih jaringan untuk penarikan kripto.',
            'network.in' => 'Jaringan yang dipilih tidak valid.',
            'account_name.required' => 'Nama pemilik rekening / e-wallet wajib diisi.',
        ];
    }
}
