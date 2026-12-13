@php
    use App\Enums\OrderStatus;
    use App\Enums\PaymentStatus;

    // DejaVu Sans (dompdf's Unicode font) has no ৳ glyph, so the PDF uses "Tk".
    $tk = fn ($amount): string => 'Tk '.number_format((float) $amount, 2);
    $payment = $order->latestPayment;
    $isCancelled = $order->status === OrderStatus::Cancelled;
    $isPaid = $payment?->status === PaymentStatus::Paid;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $invoice->invoice_number }}</title>
    <style>
        @page { margin: 0; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 10px;
            color: #1f2a22;
            line-height: 1.45;
        }
        .band { background: #2e5e3a; color: #fff; padding: 28px 40px 24px; }
        .band table { width: 100%; border-collapse: collapse; }
        .brand { font-family: 'DejaVu Serif', serif; font-size: 22px; font-weight: bold; }
        .tagline { font-size: 8px; letter-spacing: 1.5px; text-transform: uppercase; color: #cfe3c8; margin-top: 2px; }
        .doc-title { text-align: right; font-size: 24px; font-weight: bold; letter-spacing: 3px; }
        .doc-number { text-align: right; color: #cfe3c8; font-size: 10px; }
        .content { padding: 26px 40px 0; }
        .meta { width: 100%; border-collapse: collapse; margin-bottom: 22px; }
        .meta td { vertical-align: top; width: 33.33%; padding-right: 16px; }
        .label { font-size: 7.5px; letter-spacing: 1.2px; text-transform: uppercase; color: #7a8a7e; margin-bottom: 4px; font-weight: bold; }
        .strong { font-weight: bold; font-size: 11px; }
        .muted { color: #6b776e; }
        .items { width: 100%; border-collapse: collapse; }
        .items th {
            background: #eef4ea; color: #2e5e3a; font-size: 8px; letter-spacing: 1px;
            text-transform: uppercase; text-align: left; padding: 8px 10px;
        }
        .items td { padding: 9px 10px; border-bottom: 1px solid #e6e3d8; }
        .items .num { text-align: right; white-space: nowrap; }
        .items .idx { color: #9aa59c; width: 18px; }
        .totals { width: 46%; margin-left: 54%; border-collapse: collapse; margin-top: 12px; }
        .totals td { padding: 5px 10px; }
        .totals .num { text-align: right; }
        .totals .grand td { border-top: 2px solid #2e5e3a; font-size: 13px; font-weight: bold; color: #2e5e3a; padding-top: 9px; }
        .pill { display: inline-block; padding: 2px 8px; border-radius: 9px; font-size: 8px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.8px; }
        .pill-paid { background: #e3efdc; color: #2e5e3a; }
        .pill-due { background: #fdf0d2; color: #8a5a00; }
        .pill-void { background: #f9e1dc; color: #9a3b3b; }
        .boxes { width: 100%; border-collapse: separate; border-spacing: 0; margin-top: 24px; }
        .box { border: 1px solid #e6e3d8; border-radius: 8px; padding: 12px 14px; vertical-align: top; width: 50%; }
        .gap { width: 14px; }
        .note { margin-top: 18px; padding: 10px 14px; background: #faf8f1; border-left: 3px solid #e0b64a; color: #5b5a54; }
        .footer {
            position: fixed; bottom: 0; left: 0; right: 0;
            padding: 14px 40px; border-top: 1px solid #e6e3d8;
            font-size: 8px; color: #8a948c; text-align: center;
        }
        .stamp {
            position: fixed; top: 330px; left: 120px;
            transform: rotate(-24deg);
            font-size: 76px; font-weight: bold; letter-spacing: 8px;
            color: #c0392b; opacity: 0.16;
        }
    </style>
</head>
<body>
    @if ($isCancelled)
        <div class="stamp">CANCELLED</div>
    @endif

    <div class="band">
        <table>
            <tr>
                <td>
                    <div class="brand">{{ config('app.name') }}</div>
                    <div class="tagline">{{ config('store.tagline') }}</div>
                </td>
                <td>
                    <div class="doc-title">INVOICE</div>
                    <div class="doc-number">{{ $invoice->invoice_number }}</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="content">
        <table class="meta">
            <tr>
                <td>
                    <div class="label">Billed to</div>
                    <div class="strong">{{ $order->shipping_name }}</div>
                    <div>{{ $order->shipping_phone }}</div>
                    <div class="muted">{{ $order->user->email }}</div>
                </td>
                <td>
                    <div class="label">Deliver to</div>
                    <div>{{ $order->shipping_address }}</div>
                    <div>{{ $order->shipping_area }}, {{ $order->shipping_district }}</div>
                    <div>Bangladesh</div>
                </td>
                <td>
                    <div class="label">Details</div>
                    <div><span class="muted">Invoice date:</span> {{ $invoice->issued_at->format('j M Y') }}</div>
                    <div><span class="muted">Order:</span> {{ $order->order_number }}</div>
                    <div><span class="muted">Order date:</span> {{ $order->placed_at->format('j M Y') }}</div>
                    <div><span class="muted">Status:</span> {{ $order->status->label() }}</div>
                </td>
            </tr>
        </table>

        <table class="items">
            <thead>
                <tr>
                    <th class="idx">#</th>
                    <th>Item</th>
                    <th>Unit</th>
                    <th class="num">Price</th>
                    <th class="num">Qty</th>
                    <th class="num">Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->items as $item)
                    <tr>
                        <td class="idx">{{ $loop->iteration }}</td>
                        <td><strong>{{ $item->product_name }}</strong>@if ((float) $item->vat_rate > 0)<br><span class="muted">VAT {{ rtrim(rtrim($item->vat_rate, '0'), '.') }}%: {{ $tk($item->vat_amount) }}</span>@endif</td>
                        <td class="muted">{{ $item->unit }}</td>
                        <td class="num">{{ $tk($item->unit_price) }}</td>
                        <td class="num">{{ $item->quantity }}</td>
                        <td class="num">{{ $tk($item->lineTotal()) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <table class="totals">
            <tr><td class="muted">Subtotal</td><td class="num">{{ $tk($order->subtotal) }}</td></tr>
            <tr><td class="muted">VAT</td><td class="num">{{ $tk($order->vat_amount) }}</td></tr>
            <tr><td class="muted">Delivery ({{ $order->shipping_district }})</td><td class="num">{{ $tk($order->delivery_charge) }}</td></tr>
            <tr class="grand"><td>Total</td><td class="num">{{ $tk($order->total) }}</td></tr>
        </table>

        <table class="boxes">
            <tr>
                <td class="box">
                    <div class="label">Payment</div>
                    @if ($payment)
                        <div class="strong">
                            {{ $payment->method->label() }}{{ $payment->method->isMobileBanking() ? ' (simulated)' : '' }}
                            &nbsp;
                            @if ($payment->status === PaymentStatus::Paid)
                                <span class="pill pill-paid">Paid</span>
                            @elseif ($payment->status === PaymentStatus::Refunded)
                                <span class="pill pill-void">Refunded</span>
                            @elseif ($isCancelled)
                                <span class="pill pill-void">Not charged</span>
                            @else
                                <span class="pill pill-due">Due</span>
                            @endif
                        </div>
                        @if ($payment->transaction_id)
                            <div><span class="muted">Transaction ID:</span> {{ $payment->transaction_id }}</div>
                            <div><span class="muted">Paid on:</span> {{ $payment->paid_at->format('j M Y, g:i a') }}</div>
                        @endif
                    @endif
                </td>
                <td class="gap"></td>
                <td class="box">
                    <div class="label">Amount {{ $isPaid ? 'paid' : 'due' }}</div>
                    @if ($isCancelled)
                        <div class="strong">{{ $tk(0) }}</div>
                        <div class="muted">This order was cancelled.</div>
                    @elseif ($isPaid)
                        <div class="strong">{{ $tk($payment->amount) }}</div>
                        <div class="muted">Nothing to pay on delivery.</div>
                    @else
                        <div class="strong">{{ $tk($order->total) }}</div>
                        <div class="muted">{{ $payment?->method->isMobileBanking() ? 'Awaiting online payment.' : 'Please pay in cash on delivery.' }}</div>
                    @endif
                </td>
            </tr>
        </table>

        @if ($order->notes)
            <div class="note"><strong>Delivery note:</strong> {{ $order->notes }}</div>
        @endif
    </div>

    <div class="footer">
        Thank you for shopping with {{ config('app.name') }}. This is a computer-generated invoice and needs no signature.
        bKash and Nagad payments in this demo are simulated.
    </div>
</body>
</html>
