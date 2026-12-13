<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\NormalizesBangladeshiPhone;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CompleteSimulatedPaymentRequest extends FormRequest
{
    use NormalizesBangladeshiPhone;

    public function authorize(): bool
    {
        $order = $this->route('order');

        return $this->user()->can('pay', $order) && $order->awaitsOnlinePayment();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::in(['confirm', 'cancel'])],
            'payer_phone' => ['exclude_unless:decision,confirm', 'required', 'string', 'regex:'.self::PHONE_PATTERN],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'payer_phone.required' => 'Enter your wallet number.',
            'payer_phone.regex' => 'Enter a valid wallet number, e.g. 01712345678.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['payer_phone' => $this->normalizedPhone($this->input('payer_phone'))]);
    }
}
