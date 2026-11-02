<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreKycSubmissionRequest extends FormRequest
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
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'nationality' => ['required', 'string', 'max:255'],
            'citizenship_type' => ['required', 'string', 'in:wni,wna'],
            'phone' => ['required', 'string', 'max:20'],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'address' => ['required', 'string', 'max:500'],
            'occupation' => ['required', 'string', 'max:255'],
            'id_number' => ['required', 'string', 'max:100'],
            'id_front' => ['required', 'image', 'max:4096'],
            'id_back' => ['required', 'image', 'max:4096'],
            'selfie' => ['required', 'image', 'max:4096'],
        ];

        if ($this->input('citizenship_type') === 'wna') {
            $rules['country'] = ['required', 'string', 'max:255'];
        }

        return $rules;
    }
}
