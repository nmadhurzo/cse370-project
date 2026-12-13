<?php

namespace App\Http\Controllers;

use App\Actions\CompleteSimulatedPayment;
use App\Http\Requests\CompleteSimulatedPaymentRequest;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * A stand-in for the bKash/Nagad payment screens. No real payment is made.
 */
class SimulatedPaymentController extends Controller
{
    public function show(Order $order): View|RedirectResponse
    {
        Gate::authorize('view', $order);

        $order->load('latestPayment');

        if (! $order->awaitsOnlinePayment()) {
            return redirect()->route('orders.show', $order);
        }

        return view('payments.simulate', [
            'order' => $order,
            'payment' => $order->latestPayment,
        ]);
    }

    public function store(CompleteSimulatedPaymentRequest $request, Order $order, CompleteSimulatedPayment $completePayment): RedirectResponse
    {
        $approved = $request->validated('decision') === 'confirm';
        $payment = $completePayment->handle($order, $request->validated('payer_phone'), $approved);

        return redirect()->route('orders.show', $order)
            ->with('order_placed', true)
            ->with('status_tone', $approved ? 'success' : 'warning')
            ->with('status', $approved
                ? 'Payment of ৳'.number_format((float) $payment->amount)." received via {$payment->method->label()}. Transaction ID {$payment->transaction_id}."
                : "{$payment->method->label()} payment was cancelled. You can try again or pay cash on delivery.");
    }
}
