<?php

namespace App\Http\Controllers;

use App\Actions\PlaceOrder;
use App\Enums\PaymentMethod;
use App\Http\Requests\CheckoutRequest;
use App\Models\District;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $cart = $user->cart()->with(['items' => fn ($query) => $query->oldest('id'), 'items.product.category', 'items.product.inventory'])->first();

        if ($cart === null || $cart->items->isEmpty()) {
            return redirect()->route('cart.index')->with('status', 'Your cart is empty.');
        }

        if (! $cart->isReadyForCheckout()) {
            return redirect()->route('cart.index')
                ->withErrors(['cart' => 'Please fix the highlighted items before checkout.']);
        }

        $addresses = $user->addresses()
            ->with('district.deliveryZone')
            ->orderByDesc('is_default')
            ->latest('id')
            ->get();

        return view('checkout.create', [
            'cart' => $cart,
            'subtotal' => $cart->subtotal(),
            'vatTotal' => $cart->vatTotal(),
            'addresses' => $addresses,
            'selectedAddressId' => (int) old('address_id', session('selected_address_id', $addresses->first()?->id)),
            'selectedPaymentMethod' => PaymentMethod::tryFrom((string) old('payment_method')) ?? PaymentMethod::CashOnDelivery,
            'districtsByDivision' => District::query()->orderBy('division')->orderBy('name')->get()->groupBy('division'),
        ]);
    }

    public function store(CheckoutRequest $request, PlaceOrder $placeOrder): RedirectResponse
    {
        $address = $request->user()->addresses()->findOrFail($request->integer('address_id'));
        $paymentMethod = $request->enum('payment_method', PaymentMethod::class);

        try {
            $order = $placeOrder->handle($request->user(), $address, $paymentMethod, $request->validated('notes'));
        } catch (ValidationException $exception) {
            return redirect()->route('cart.index')->withErrors($exception->errors());
        }

        if ($paymentMethod->isMobileBanking()) {
            return redirect()->route('payments.simulate', $order);
        }

        return redirect()->route('orders.show', $order)
            ->with('order_placed', true)
            ->with('status', "Order {$order->order_number} placed. Pay in cash when it arrives.");
    }
}
