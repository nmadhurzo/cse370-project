<?php

namespace App\Models;

use Database\Factories\CartFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

#[Fillable(['user_id'])]
class Cart extends Model
{
    /** @use HasFactory<CartFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<CartItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    /**
     * Add a quantity of a product, capped at its stock and the per-item limit.
     * Returns the cart item with the quantity actually in the cart afterwards.
     */
    public function addProduct(Product $product, int $quantity): CartItem
    {
        return DB::transaction(function () use ($product, $quantity): CartItem {
            $item = $this->items()->where('product_id', $product->id)->lockForUpdate()->first()
                ?? $this->items()->make(['product_id' => $product->id, 'quantity' => 0]);

            $item->quantity = min($item->quantity + $quantity, $product->stockQuantity(), CartItem::MAX_QUANTITY);
            $item->save();

            return $item->setRelation('product', $product);
        });
    }

    /**
     * Total number of units across all items.
     */
    public function itemCount(): int
    {
        return (int) $this->items->sum('quantity');
    }

    /**
     * Whether every item can be bought as it stands. Expects items.product.category and inventory loaded.
     */
    public function isReadyForCheckout(): bool
    {
        return $this->items->isNotEmpty() && $this->items->every(fn (CartItem $item): bool => $item->isAvailable());
    }

    /**
     * Sum of the current product prices for every item. Expects items.product to be loaded.
     */
    public function subtotal(): float
    {
        return round($this->items->sum(fn (CartItem $item): float => $item->lineTotal()), 2);
    }

    /**
     * VAT for every item at its category's rate. Expects items.product.category to be loaded.
     */
    public function vatTotal(): float
    {
        return round($this->items->sum(fn (CartItem $item): float => $item->vatAmount()), 2);
    }
}
