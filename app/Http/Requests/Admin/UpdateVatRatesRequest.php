<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateVatRatesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'rates' => ['required', 'array'],
            'rates.*' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rates.*.required' => 'Enter a rate (use 0 for no VAT).',
            'rates.*.max' => 'A VAT rate cannot be more than 100%.',
            'rates.*.min' => 'A VAT rate cannot be negative.',
            'rates.*.decimal' => 'Use at most two decimal places.',
        ];
    }
}
