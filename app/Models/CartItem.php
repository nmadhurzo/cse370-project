<?php

namespace App\Models;

use Database\Factories\CartItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['cart_id', 'product_id', 'quantity'])]
class CartItem extends Model
{
    /** @use HasFactory<CartItemFactory> */
    use HasFactory;

    /**
     * Most units of one product a customer may hold in the cart.
     */
    public const int MAX_QUANTITY = 50;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Cart, $this>
     */
    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Whether the product is still sold and enough stock remains for this quantity.
     */
    public function isAvailable(): bool
    {
        return $this->product->isVisibleInStore() && $this->product->stockQuantity() >= $this->quantity;
    }

    /**
     * Most units the customer can set right now.
     */
    public function maxQuantity(): int
    {
        return min($this->product->stockQuantity(), self::MAX_QUANTITY);
    }

    public function lineTotal(): float
    {
        return round((float) $this->product->price * $this->quantity, 2);
    }

    /**
     * VAT added on top of the line total at the category's rate. Expects product.category loaded.
     */
    public function vatAmount(): float
    {
        return round($this->lineTotal() * (float) $this->product->category->vat_rate / 100, 2);
    }
}
