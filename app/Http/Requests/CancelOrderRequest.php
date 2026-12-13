<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CancelOrderRequest extends FormRequest
{
    /**
     * Reasons a customer can pick when cancelling.
     *
     * @var list<string>
     */
    public const array REASONS = [
        'Ordered by mistake',
        'Want to change items or address',
        'Delivery takes too long',
        'Found it cheaper elsewhere',
        'Other',
    ];

    public function authorize(): bool
    {
        return $this->user()->can('cancel', $this->route('order'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', Rule::in(self::REASONS)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required' => 'Please tell us why you are cancelling.',
            'reason.in' => 'Choose one of the listed reasons.',
        ];
    }
}
