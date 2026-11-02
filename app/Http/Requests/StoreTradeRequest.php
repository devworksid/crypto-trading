<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTradeRequest extends FormRequest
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
            'pair' => ['required', 'string'],
            'side' => ['required', 'string', 'in:buy,sell'],
            'amount' => ['required', 'numeric', 'regex:/^\d{1,12}(\.\d{1,8})?$/', 'gt:0'],
        ];
    }
}
