<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Http\Requests\ChoosePaymentMethodRequest;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class OrderPaymentController extends Controller
{
    /**
     * Start a new payment attempt with the chosen method, e.g. retry bKash
     * after a failure or switch to Cash on Delivery.
     */
    public function store(ChoosePaymentMethodRequest $request, Order $order): RedirectResponse
    {
        $method = $request->enum('payment_method', PaymentMethod::class);

        DB::transaction(function () use ($order, $method): void {
            $order->payments()->where('status', PaymentStatus::Pending)->update(['status' => PaymentStatus::Cancelled]);
            $order->payments()->create([
                'method' => $method,
                'status' => PaymentStatus::Pending,
                'amount' => $order->total,
            ]);
        });

        if ($method->isMobileBanking()) {
            return redirect()->route('payments.simulate', $order);
        }

        return redirect()->route('orders.show', $order)
            ->with('status', 'Payment changed to Cash on Delivery. Pay when your order arrives.');
    }
}
