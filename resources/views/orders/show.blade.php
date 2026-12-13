@php($payment = $order->latestPayment)

<x-layouts.app :title="'Order '.$order->order_number">
    <div class="container py-4">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item"><a href="{{ route('home') }}"><i class="bi bi-house-door"></i> Home</a></li>
                <li class="breadcrumb-item"><a href="{{ route('orders.index') }}">My orders</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ $order->order_number }}</li>
            </ol>
        </nav>

        @if (session('order_placed'))
            <div class="order-hero text-center mb-4">
                <span class="order-hero-icon"><i class="bi bi-bag-check-fill"></i></span>
                <h1 class="display-title mb-1">Thank you! Your order is placed.</h1>
                <p class="bangla text-brand fs-5 mb-1" lang="bn">ধন্যবাদ! আপনার অর্ডারটি গ্রহণ করা হয়েছে।</p>
                <p class="text-body-secondary mb-0">We will deliver to {{ $order->shipping_area }}, {{ $order->shipping_district }}.</p>
            </div>
        @endif

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
                <p class="eyebrow mb-1">Order</p>
                <h2 class="h3 mb-0">{{ $order->order_number }}</h2>
                <small class="text-body-secondary">Placed {{ $order->placed_at->format('j M Y, g:i a') }}</small>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <x-status-badge :status="$order->status" class="fs-6" />
                <a href="{{ route('orders.invoice', $order) }}" class="btn btn-sm btn-outline-brand" target="_blank" rel="noopener">
                    <i class="bi bi-file-earmark-pdf me-1"></i>Invoice
                </a>
                <a href="{{ route('orders.invoice', [$order, 'download' => 1]) }}" class="btn btn-sm btn-outline-brand" aria-label="Download invoice PDF">
                    <i class="bi bi-download"></i>
                </a>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-7">
                <section class="panel p-4 mb-4">
                    <h3 class="h5 mb-3">Items</h3>
                    <ul class="list-unstyled order-lines mb-0">
                        @foreach ($order->items as $item)
                            <li>
                                <span class="flex-grow-1">
                                    <span class="d-block fw-semibold">{{ $item->product_name }}</span>
                                    <small class="text-body-secondary">{{ $item->quantity }} &times; <x-money :amount="$item->unit_price" /> &middot; {{ $item->unit }}</small>
                                </span>
                                <x-money :amount="$item->lineTotal()" class="fw-semibold" />
                            </li>
                        @endforeach
                    </ul>
                    <dl class="summary-lines border-top mt-3 pt-2">
                        <div><dt>Subtotal</dt><dd><x-money :amount="$order->subtotal" /></dd></div>
                        <div><dt>VAT</dt><dd><x-money :amount="$order->vat_amount" /></dd></div>
                        <div><dt>Delivery</dt><dd><x-money :amount="$order->delivery_charge" /></dd></div>
                    </dl>
                    <div class="summary-total mb-0">
                        <span>Total</span>
                        <x-money :amount="$order->total" class="amount" />
                    </div>
                </section>

                <section class="panel p-4">
                    <h3 class="h5 mb-3">Order status</h3>
                    <ol class="timeline list-unstyled mb-0">
                        @foreach ($order->statusHistories as $history)
                            <li @class(['is-latest' => $loop->last])>
                                <span class="timeline-dot"></span>
                                <div>
                                    <strong>{{ $history->status->label() }}</strong>
                                    @if ($history->note) <span class="text-body-secondary">&middot; {{ $history->note }}</span> @endif
                                    <small class="d-block text-body-secondary">{{ $history->created_at->format('j M Y, g:i a') }}</small>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </section>
            </div>

            <div class="col-lg-5">
                <section class="panel p-4 mb-4">
                    <h3 class="h5 mb-3">Payment</h3>
                    @if ($payment)
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <x-payment-icon :method="$payment->method" />
                            <div class="flex-grow-1">
                                <strong class="d-block">{{ $payment->method->label() }}</strong>
                                <x-status-badge :status="$payment->status" />
                            </div>
                            <x-money :amount="$payment->amount" class="fw-semibold" />
                        </div>
                        @if ($payment->transaction_id)
                            <dl class="summary-lines small mb-0">
                                <div><dt>Transaction ID</dt><dd>{{ $payment->transaction_id }}</dd></div>
                                <div><dt>Wallet</dt><dd>{{ $payment->payer_phone }}</dd></div>
                                <div><dt>Paid</dt><dd>{{ $payment->paid_at->format('j M Y, g:i a') }}</dd></div>
                            </dl>
                        @elseif ($payment->method === App\Enums\PaymentMethod::CashOnDelivery && $order->status !== App\Enums\OrderStatus::Cancelled)
                            <p class="small text-body-secondary mb-0">Please keep <x-money :amount="$order->total" /> ready for the delivery person.</p>
                        @endif
                    @endif

                    @can('pay', $order)
                        @if ($deadline = $order->onlinePaymentDeadline())
                            <p class="small text-warning-emphasis bg-warning-subtle rounded px-2 py-1 mt-3 mb-0" data-pay-deadline>
                                <i class="bi bi-clock me-1"></i>Pay by {{ $deadline->format('j M, g:i a') }} or the order is cancelled automatically.
                            </p>
                        @endif
                        @if ($order->awaitsOnlinePayment())
                            <a href="{{ route('payments.simulate', $order) }}" class="btn btn-brand w-100 mt-3">Pay <x-money :amount="$order->total" /> with {{ $payment->method->label() }}</a>
                        @endif

                        @if ($payment?->status === App\Enums\PaymentStatus::Failed || $order->awaitsOnlinePayment())
                            <div class="border-top mt-3 pt-3">
                                <p class="small fw-semibold mb-2">{{ $payment?->status === App\Enums\PaymentStatus::Failed ? 'Payment did not go through. Choose how to pay:' : 'Or pay another way:' }}</p>
                                <form method="POST" action="{{ route('orders.payments.store', $order) }}" class="d-grid gap-2">
                                    @csrf
                                    @foreach (App\Enums\PaymentMethod::cases() as $method)
                                        <button type="submit" name="payment_method" value="{{ $method->value }}" class="btn btn-outline-brand d-flex align-items-center gap-2 justify-content-center">
                                            <x-payment-icon :method="$method" class="pay-icon-sm" />
                                            {{ $method->isMobileBanking() ? 'Pay with '.$method->label() : 'Cash on Delivery instead' }}
                                        </button>
                                    @endforeach
                                </form>
                            </div>
                        @endif
                    @endcan
                </section>

                <section class="panel p-4">
                    <h3 class="h5 mb-3">Delivery address</h3>
                    <address class="mb-0">
                        <strong>{{ $order->shipping_name }}</strong><br>
                        {{ $order->shipping_phone }}<br>
                        {{ $order->shipping_address }}<br>
                        {{ $order->shipping_area }}, {{ $order->shipping_district }}
                    </address>
                    @if ($order->notes)
                        <p class="small text-body-secondary border-top mt-3 pt-3 mb-0"><i class="bi bi-chat-left-text me-1"></i>{{ $order->notes }}</p>
                    @endif
                </section>

                @can('cancel', $order)
                    <section class="panel p-4 mt-4">
                        <h3 class="h6 fw-semibold mb-1" style="font-family: var(--font-body)">Need to cancel?</h3>
                        <p class="small text-body-secondary mb-3">You can cancel until we start packing your order.@if ($payment?->status === App\Enums\PaymentStatus::Paid) Your {{ $payment->method->label() }} payment will be refunded.@endif</p>
                        <button type="button" class="btn btn-outline-danger w-100" data-bs-toggle="modal" data-bs-target="#cancel-order">Cancel order</button>
                    </section>

                    <div class="modal fade" id="cancel-order" tabindex="-1" aria-labelledby="cancel-order-title" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered">
                            <form method="POST" action="{{ route('orders.cancel', $order) }}" class="modal-content border-0 rounded-4">
                                @csrf
                                <div class="modal-header border-0 pb-0">
                                    <h2 class="modal-title h5" id="cancel-order-title">Cancel order {{ $order->order_number }}?</h2>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                    <fieldset>
                                        <legend class="small text-body-secondary mb-2">Why are you cancelling?</legend>
                                        @foreach ($cancelReasons as $reason)
                                            <div class="form-check mb-1">
                                                <input class="form-check-input" type="radio" name="reason" id="reason-{{ $loop->index }}" value="{{ $reason }}" @checked(old('reason') === $reason) required>
                                                <label class="form-check-label" for="reason-{{ $loop->index }}">{{ $reason }}</label>
                                            </div>
                                        @endforeach
                                    </fieldset>
                                    @error('reason') <div class="text-danger small mt-2">{{ $message }}</div> @enderror
                                    <p class="small text-body-secondary mt-3 mb-0">This can't be undone. The items go back on sale.</p>
                                </div>
                                <div class="modal-footer border-0 pt-0">
                                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Keep order</button>
                                    <button type="submit" class="btn btn-danger">Yes, cancel order</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    @error('reason')
                        <script>
                            document.addEventListener('DOMContentLoaded', () => bootstrap.Modal.getOrCreateInstance(document.getElementById('cancel-order')).show());
                        </script>
                    @enderror
                @endcan

                <div class="d-grid gap-2 mt-4">
                    <a href="{{ route('orders.index') }}" class="btn btn-brand">All my orders</a>
                    <a href="{{ route('products.index') }}" class="btn btn-outline-brand">Continue shopping</a>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
