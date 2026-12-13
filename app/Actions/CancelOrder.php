<?php

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\StockMovementType;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Cancels an order: puts its stock back, closes its payments and records
 * who cancelled it and why. Runs in one transaction with the order locked,
 * so an order can never be cancelled (and restocked) twice.
 */
class CancelOrder
{
    /**
     * @param  User|null  $cancelledBy  null when the system cancels it (e.g. unpaid in time)
     *
     * @throws ValidationException when the order can no longer be cancelled
     */
    public function handle(Order $order, ?User $cancelledBy, ?string $reason = null): Order
    {
        return DB::transaction(function () use ($order, $cancelledBy, $reason): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (! $order->status->isCancellable()) {
                throw ValidationException::withMessages([
                    'order' => "Order {$order->order_number} is {$order->status->label()} and can no longer be cancelled.",
                ]);
            }

            $items = $order->items()->whereNotNull('product_id')->get();
            $inventories = Inventory::query()
                ->whereIn('product_id', $items->pluck('product_id'))
                ->lockForUpdate()
                ->get()
                ->keyBy('product_id');

            foreach ($items as $item) {
                $inventory = $inventories->get($item->product_id);

                if ($inventory === null) {
                    continue;
                }

                $inventory->increment('quantity', $item->quantity);

                $order->stockMovements()->create([
                    'product_id' => $item->product_id,
                    'user_id' => $cancelledBy?->id,
                    'type' => StockMovementType::Cancellation,
                    'quantity_change' => $item->quantity,
                    'quantity_after' => $inventory->quantity,
                    'note' => "Order {$order->order_number} cancelled",
                ]);
            }

            $order->payments()->where('status', PaymentStatus::Pending)->update(['status' => PaymentStatus::Cancelled]);
            $refunded = $order->payments()->where('status', PaymentStatus::Paid)->update(['status' => PaymentStatus::Refunded]);

            $order->update(['status' => OrderStatus::Cancelled]);

            $who = match (true) {
                $cancelledBy === null => 'Cancelled automatically',
                $cancelledBy->is($order->user) => 'Cancelled by customer',
                default => 'Cancelled by shop',
            };
            $order->statusHistories()->create([
                'status' => OrderStatus::Cancelled,
                'changed_by' => $cancelledBy?->id,
                'note' => collect([
                    $who,
                    $reason,
                    $refunded > 0 ? 'payment refunded (simulated)' : null,
                ])->filter()->implode(' · '),
            ]);

            return $order;
        });
    }
}
