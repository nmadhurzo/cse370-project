@php
    $payment = $order->latestPayment;
    $nextStatuses = $order->status->nextStatuses();
    $forwardStatuses = array_values(array_filter($nextStatuses, fn ($status) => $status !== App\Enums\OrderStatus::Cancelled));
    $canCancel = in_array(App\Enums\OrderStatus::Cancelled, $nextStatuses, true);
@endphp

<x-layouts.admin :title="'Order '.$order->order_number" :heading="$order->order_number">
    <x-slot:actions>
        <a href="{{ route('orders.invoice', $order) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-brand"><i class="bi bi-file-earmark-pdf me-1"></i>Invoice</a>
    </x-slot:actions>

    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
        <a href="{{ route('admin.orders.index') }}" class="text-decoration-none small"><i class="bi bi-arrow-left"></i> All orders</a>
        <span class="text-body-secondary small">&middot; Placed {{ $order->placed_at->format('j M Y, g:i a') }}</span>
        <x-status-badge :status="$order->status" class="ms-auto fs-6" />
    </div>

    <div class="row g-3">
        <div class="col-xl-8">
            @if ($forwardStatuses !== [] || $canCancel)
                <section class="admin-card mb-3">
                    <h2 class="admin-card-title">Update status</h2>
                    @if ($order->awaitsOnlinePayment())
                        <p class="small text-warning-emphasis mb-3"><i class="bi bi-hourglass-split me-1"></i>Waiting for the customer's {{ $payment->method->label() }} payment.</p>
                    @endif
                    <form method="POST" action="{{ route('admin.orders.status.store', $order) }}">
                        @csrf
                        <label for="note" class="form-label small text-body-secondary">Note (optional; required when cancelling)</label>
                        <input id="note" name="note" value="{{ old('note') }}" maxlength="255" class="form-control mb-3 @error('note') is-invalid @enderror" placeholder="e.g. Handed to courier, tracking 12345">
                        @error('note') <div class="invalid-feedback mt-n2 mb-3">{{ $message }}</div> @enderror
                        <div class="d-flex flex-wrap gap-2">
                            @foreach ($forwardStatuses as $status)
                                <button type="submit" name="status" value="{{ $status->value }}" class="btn btn-brand">
                                    <i class="bi bi-arrow-right-circle me-1"></i>{{ $status->actionLabel() }}
                                </button>
                            @endforeach
                            @if ($canCancel)
                                <button type="submit" name="status" value="cancelled" class="btn btn-outline-danger ms-auto"
                                        onclick="return confirm('Cancel order {{ $order->order_number }}? Stock goes back on sale and any paid amount is marked refunded.')">
                                    <i class="bi bi-x-circle me-1"></i>Cancel order
                                </button>
                            @endif
                        </div>
                    </form>
                </section>
            @endif

            <section class="admin-card mb-3">
                <h2 class="admin-card-title">Items</h2>
                <div class="table-responsive">
                    <table class="table admin-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Product</th>
                                <th scope="col" class="text-end">Price</th>
                                <th scope="col" class="text-end">Qty</th>
                                <th scope="col" class="text-end">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($order->items as $item)
                                <tr>
                                    <td>
                                        <span class="fw-semibold">{{ $item->product_name }}</span>
                                        <small class="d-block text-body-secondary">{{ $item->unit }}@if ($item->product) &middot; SKU {{ $item->product->sku }}@else &middot; product removed @endif @if ((float) $item->vat_rate > 0) &middot; VAT {{ rtrim(rtrim($item->vat_rate, '0'), '.') }}% (<x-money :amount="$item->vat_amount" />)@endif</small>
                                    </td>
                                    <td class="text-end"><x-money :amount="$item->unit_price" /></td>
                                    <td class="text-end">{{ $item->quantity }}</td>
                                    <td class="text-end fw-semibold"><x-money :amount="$item->lineTotal()" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr><td colspan="3" class="text-end text-body-secondary">Subtotal</td><td class="text-end"><x-money :amount="$order->subtotal" /></td></tr>
                            <tr><td colspan="3" class="text-end text-body-secondary">VAT</td><td class="text-end"><x-money :amount="$order->vat_amount" /></td></tr>
                            <tr><td colspan="3" class="text-end text-body-secondary">Delivery</td><td class="text-end"><x-money :amount="$order->delivery_charge" /></td></tr>
                            <tr><td colspan="3" class="text-end fw-bold">Total</td><td class="text-end fw-bold fs-5"><x-money :amount="$order->total" /></td></tr>
                        </tfoot>
                    </table>
                </div>
            </section>

            <section class="admin-card">
                <h2 class="admin-card-title">History</h2>
                <ol class="timeline list-unstyled mb-0">
                    @foreach ($order->statusHistories as $history)
                        <li @class(['is-latest' => $loop->last])>
                            <span class="timeline-dot"></span>
                            <div>
                                <strong>{{ $history->status->label() }}</strong>
                                @if ($history->note) <span class="text-body-secondary">&middot; {{ $history->note }}</span> @endif
                                <small class="d-block text-body-secondary">
                                    {{ $history->created_at->format('j M Y, g:i a') }}
                                    @if ($history->changedBy) &middot; by {{ $history->changedBy->name }}{{ $history->changedBy->isAdmin() ? ' (admin)' : '' }} @endif
                                </small>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </section>
        </div>

        <div class="col-xl-4">
            <section class="admin-card mb-3">
                <h2 class="admin-card-title">Customer</h2>
                <p class="mb-1 fw-semibold"><a href="{{ route('admin.customers.show', $order->user) }}" class="text-decoration-none">{{ $order->user->name }}</a></p>
                <p class="mb-1 small">{{ $order->user->email }}</p>
                <p class="mb-0 small text-body-secondary">{{ $order->user->orders_count }} {{ Str::plural('order', $order->user->orders_count) }} &middot; customer since {{ $order->user->created_at->format('M Y') }}</p>
            </section>

            <section class="admin-card mb-3">
                <h2 class="admin-card-title">Delivery</h2>
                <address class="mb-0 small">
                    <strong>{{ $order->shipping_name }}</strong><br>
                    <a href="tel:{{ $order->shipping_phone }}">{{ $order->shipping_phone }}</a><br>
                    {{ $order->shipping_address }}<br>
                    {{ $order->shipping_area }}, {{ $order->shipping_district }}
                </address>
                @if ($order->notes)
                    <p class="small border-top mt-3 pt-3 mb-0"><i class="bi bi-chat-left-text me-1 text-brand"></i>{{ $order->notes }}</p>
                @endif
            </section>

            <section class="admin-card">
                <h2 class="admin-card-title">Payments</h2>
                @foreach ($order->payments as $attempt)
                    <div @class(['d-flex align-items-start gap-2', 'border-top pt-2 mt-2' => ! $loop->first])>
                        <x-payment-icon :method="$attempt->method" class="pay-icon-sm mt-1" />
                        <div class="flex-grow-1 small">
                            <span class="fw-semibold">{{ $attempt->method->label() }}</span>
                            <x-status-badge :status="$attempt->status" class="ms-1" />
                            @if ($attempt->transaction_id)
                                <span class="d-block text-body-secondary">Txn {{ $attempt->transaction_id }} &middot; {{ $attempt->payer_phone }}</span>
                            @endif
                            <span class="d-block text-body-secondary">{{ $attempt->paid_at ? 'Paid '.$attempt->paid_at->format('j M Y, g:i a') : 'Started '.$attempt->created_at->format('j M Y, g:i a') }}</span>
                        </div>
                        <x-money :amount="$attempt->amount" class="small fw-semibold" />
                    </div>
                @endforeach
                @if ($order->invoice)
                    <p class="small text-body-secondary border-top mt-3 pt-2 mb-0">Invoice {{ $order->invoice->invoice_number }} issued {{ $order->invoice->issued_at->format('j M Y') }}</p>
                @endif
            </section>
        </div>
    </div>
</x-layouts.admin>
