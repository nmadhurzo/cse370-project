<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\NormalizesBangladeshiPhone;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAddressRequest extends FormRequest
{
    use NormalizesBangladeshiPhone;

    /**
     * Named error bag so address errors show under the address form only.
     *
     * @var string
     */
    protected $errorBag = 'address';

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'label' => ['nullable', 'string', Rule::in(['Home', 'Office', 'Other'])],
            'recipient_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'regex:'.self::PHONE_PATTERN],
            'address_line' => ['required', 'string', 'max:255'],
            'area' => ['required', 'string', 'max:100'],
            'district_id' => ['required', 'integer', Rule::exists('districts', 'id')],
            'is_default' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'Enter a valid Bangladeshi mobile number, e.g. 01712345678.',
            'district_id.required' => 'Choose a district.',
            'district_id.exists' => 'Choose a district from the list.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'recipient_name' => 'recipient name',
            'address_line' => 'house and road',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['phone' => $this->normalizedPhone($this->input('phone'))]);
    }
}
