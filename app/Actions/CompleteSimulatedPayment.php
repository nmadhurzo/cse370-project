<?php

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Settles the pending bKash/Nagad attempt of an order. This is a simulation:
 * no money moves and no external service is called.
 */
class CompleteSimulatedPayment
{
    public function handle(Order $order, ?string $payerPhone, bool $approved): Payment
    {
        return DB::transaction(function () use ($order, $payerPhone, $approved): Payment {
            // Same lock as cancelling (by customer, shop or the unpaid-order
            // clean-up), so an order is never both paid and cancelled.
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            /** @var Payment $payment */
            $payment = $order->payments()->latest('id')->lockForUpdate()->firstOrFail();

            // A second click or tab may arrive after the first one settled it.
            if ($payment->status !== PaymentStatus::Pending) {
                return $payment;
            }

            if (! $approved) {
                $payment->update(['status' => PaymentStatus::Failed]);

                return $payment;
            }

            $payment->update([
                'status' => PaymentStatus::Paid,
                'transaction_id' => $this->newTransactionId(),
                'payer_phone' => $payerPhone,
                'paid_at' => now(),
            ]);

            if ($order->status === OrderStatus::Pending) {
                $order->update(['status' => OrderStatus::Confirmed]);
                $order->statusHistories()->create([
                    'status' => OrderStatus::Confirmed,
                    'note' => "Payment received via {$payment->method->label()} (simulated)",
                ]);
            }

            return $payment;
        });
    }

    private function newTransactionId(): string
    {
        do {
            $transactionId = Str::upper(Str::random(10));
        } while (Payment::query()->where('transaction_id', $transactionId)->exists());

        return $transactionId;
    }
}
