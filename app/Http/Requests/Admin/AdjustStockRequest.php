<?php

namespace App\Http\Requests\Admin;

use App\Enums\StockMovementType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdjustStockRequest extends FormRequest
{
    /**
     * Named error bag so stock errors show next to the stock form.
     *
     * @var string
     */
    protected $errorBag = 'stock';

    /**
     * Send the admin back to the stock panel, where the errors are shown.
     */
    protected function getRedirectUrl(): string
    {
        return route('admin.products.edit', $this->route('product')).'#stock';
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Sales and cancellations are recorded by orders, never by hand.
            'type' => ['required', Rule::in([StockMovementType::Restock->value, StockMovementType::Adjustment->value])],
            'quantity_change' => [
                'required', 'integer', 'not_in:0', 'between:-100000,100000',
                Rule::when($this->input('type') === StockMovementType::Restock->value, ['min:1']),
            ],
            'note' => ['nullable', 'string', 'max:255', 'required_if:type,adjustment'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'quantity_change.not_in' => 'Enter how many units to add or remove.',
            'quantity_change.min' => 'A restock adds stock. Use a correction to remove units.',
            'note.required_if' => 'Say why you are correcting the stock, e.g. "Spoiled in storage".',
        ];
    }
}
