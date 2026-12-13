<?php

namespace App\Http\Requests;

use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class AddToCartRequest extends FormRequest
{
    private ?Product $product = null;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:1', 'max:'.CartItem::MAX_QUANTITY],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $product = Product::with(['category', 'inventory'])->find($this->integer('product_id'));

                if ($product === null || ! $product->isVisibleInStore()) {
                    $validator->errors()->add('product_id', 'This product is no longer available.');

                    return;
                }

                if (! $product->isInStock()) {
                    $validator->errors()->add('product_id', "{$product->name} is out of stock.");

                    return;
                }

                $this->product = $product;
            },
        ];
    }

    /**
     * The validated, purchasable product.
     */
    public function product(): Product
    {
        return $this->product;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['quantity' => $this->input('quantity', 1)]);
    }
}
