<?php

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Moves an order one step along Pending → Confirmed → Processing → Shipped →
 * Delivered, or cancels it. Every change is written to the status history.
 */
class UpdateOrderStatus
{
    public function __construct(private CancelOrder $cancelOrder) {}

    /**
     * @throws ValidationException when the move is not allowed
     */
    public function handle(Order $order, OrderStatus $status, User $changedBy, ?string $note = null): Order
    {
        if ($status === OrderStatus::Cancelled) {
            return $this->cancelOrder->handle($order, $changedBy, $note);
        }

        return DB::transaction(function () use ($order, $status, $changedBy, $note): Order {
            $order = Order::query()->with('latestPayment')->lockForUpdate()->findOrFail($order->id);
            $payment = $order->latestPayment;

            if (! in_array($status, $order->status->nextStatuses(), true)) {
                throw ValidationException::withMessages([
                    'order' => "A {$order->status->label()} order cannot be moved to {$status->label()}.",
                ]);
            }

            if ($status === OrderStatus::Confirmed && $order->awaitsOnlinePayment()) {
                throw ValidationException::withMessages([
                    'order' => "Waiting for the customer's {$payment->method->label()} payment. Confirm it once it is paid.",
                ]);
            }

            if ($status === OrderStatus::Confirmed && $payment?->status === PaymentStatus::Failed) {
                throw ValidationException::withMessages([
                    'order' => 'The last payment attempt failed. Wait for the customer to pay or choose Cash on Delivery.',
                ]);
            }

            $order->update(['status' => $status]);

            $cashCollected = $status === OrderStatus::Delivered
                && $payment?->method === PaymentMethod::CashOnDelivery
                && $payment->status === PaymentStatus::Pending;

            if ($cashCollected) {
                $payment->update(['status' => PaymentStatus::Paid, 'paid_at' => now()]);
            }

            $order->statusHistories()->create([
                'status' => $status,
                'changed_by' => $changedBy->id,
                'note' => collect([$note, $cashCollected ? 'Cash collected on delivery' : null])->filter()->implode(' · ') ?: null,
            ]);

            return $order;
        });
    }
}
