<?php

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\StockMovementType;
use App\Models\Address;
use App\Models\CartItem;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Turns the customer's cart into an order in one database transaction.
 *
 * Inventory rows are locked while stock is re-checked and deducted, so two
 * customers cannot buy the last unit at the same time. Product details,
 * prices and the delivery address are copied onto the order so it never
 * changes afterwards.
 */
class PlaceOrder
{
    /**
     * @throws ValidationException when the cart is empty or an item can no longer be supplied
     */
    public function handle(User $user, Address $address, PaymentMethod $paymentMethod, ?string $notes = null): Order
    {
        $address->loadMissing('district.deliveryZone');

        return DB::transaction(function () use ($user, $address, $paymentMethod, $notes): Order {
            $cart = $user->cart()->lockForUpdate()->first();
            $items = $cart?->items()->with('product.category')->oldest('id')->get() ?? collect();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages(['cart' => 'Your cart is empty.']);
            }

            $inventories = Inventory::query()
                ->whereIn('product_id', $items->pluck('product_id'))
                ->lockForUpdate()
                ->get()
                ->keyBy('product_id');

            $this->ensureItemsCanBeSupplied($items, $inventories);

            $subtotal = round($items->sum(fn (CartItem $item): float => $item->lineTotal()), 2);
            $vatAmount = round($items->sum(fn (CartItem $item): float => $item->vatAmount()), 2);
            $deliveryCharge = (float) $address->district->deliveryZone->charge;

            $order = $user->orders()->create([
                'order_number' => Order::generateOrderNumber(),
                'status' => OrderStatus::Pending,
                'subtotal' => $subtotal,
                'vat_amount' => $vatAmount,
                'delivery_charge' => $deliveryCharge,
                'total' => round($subtotal + $vatAmount + $deliveryCharge, 2),
                'shipping_name' => $address->recipient_name,
                'shipping_phone' => $address->phone,
                'shipping_address' => $address->address_line,
                'shipping_area' => $address->area,
                'shipping_district' => $address->district->name,
                'notes' => $notes,
                'placed_at' => now(),
            ]);

            foreach ($items as $item) {
                $order->items()->create([
                    'product_id' => $item->product_id,
                    'product_name' => $item->product->name,
                    'unit' => $item->product->unit,
                    'unit_price' => $item->product->price,
                    'quantity' => $item->quantity,
                    'vat_rate' => $item->product->category->vat_rate,
                    'vat_amount' => $item->vatAmount(),
                ]);

                $inventory = $inventories[$item->product_id];
                $inventory->decrement('quantity', $item->quantity);

                $order->stockMovements()->create([
                    'product_id' => $item->product_id,
                    'type' => StockMovementType::Sale,
                    'quantity_change' => -$item->quantity,
                    'quantity_after' => $inventory->quantity,
                    'note' => "Order {$order->order_number}",
                ]);
            }

            $order->statusHistories()->create([
                'status' => OrderStatus::Pending,
                'changed_by' => $user->id,
                'note' => 'Order placed',
            ]);

            $order->payments()->create([
                'method' => $paymentMethod,
                'status' => PaymentStatus::Pending,
                'amount' => $order->total,
            ]);

            $cart->items()->delete();

            return $order;
        });
    }

    /**
     * @param  Collection<int, CartItem>  $items
     * @param  Collection<int, Inventory>  $inventories
     *
     * @throws ValidationException
     */
    private function ensureItemsCanBeSupplied($items, $inventories): void
    {
        $problems = [];

        foreach ($items as $item) {
            $name = $item->product->name;
            $stock = $inventories->get($item->product_id)?->quantity ?? 0;

            if (! $item->product->isVisibleInStore()) {
                $problems[] = "{$name} is no longer sold.";
            } elseif ($stock === 0) {
                $problems[] = "{$name} is out of stock.";
            } elseif ($stock < $item->quantity) {
                $problems[] = "Only {$stock} {$name} left, but your cart has {$item->quantity}.";
            }
        }

        if ($problems !== []) {
            throw ValidationException::withMessages(['cart' => $problems]);
        }
    }
}
