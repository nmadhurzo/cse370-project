<?php

namespace App\Actions;

use App\Enums\StockMovementType;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Changes a product's stock by hand (a delivery from a farm, a count
 * correction, spoiled goods) and records who did it and why.
 */
class AdjustStock
{
    /**
     * @throws ValidationException when the change would take stock below zero
     */
    public function handle(Product $product, StockMovementType $type, int $quantityChange, User $by, ?string $note = null): StockMovement
    {
        return DB::transaction(function () use ($product, $type, $quantityChange, $by, $note): StockMovement {
            $inventory = Inventory::query()->where('product_id', $product->id)->lockForUpdate()->first()
                ?? $product->inventory()->create(['quantity' => 0]);

            if ($inventory->quantity + $quantityChange < 0) {
                throw ValidationException::withMessages([
                    'quantity_change' => "Only {$inventory->quantity} in stock, so you can remove at most {$inventory->quantity}.",
                ]);
            }

            $inventory->increment('quantity', $quantityChange);

            return $product->stockMovements()->create([
                'user_id' => $by->id,
                'type' => $type,
                'quantity_change' => $quantityChange,
                'quantity_after' => $inventory->quantity,
                'note' => $note,
            ]);
        });
    }
}
