@php
    $tabLabels = ['all' => 'All', 'active' => 'Active', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled'];
    $emojiFor = fn (string $name): string => collect(config('store.product_emoji'))
        ->first(fn (string $emoji, string $keyword): bool => str_contains(mb_strtolower($name), $keyword), config('store.default_style.emoji'));
@endphp

<x-layouts.app title="My orders">
    <div class="container py-4">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item"><a href="{{ route('home') }}"><i class="bi bi-house-door"></i> Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">My orders</li>
            </ol>
        </nav>

        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
            <div>
                <h1 class="display-title cart-title mb-1">My orders</h1>
                <p class="text-body-secondary mb-0">Track deliveries, payments and past purchases.</p>
            </div>
        </div>

        <nav class="order-tabs mb-4" aria-label="Filter orders">
            @foreach ($tabLabels as $key => $label)
                <a href="{{ route('orders.index', $key === 'all' ? [] : ['tab' => $key]) }}" @class(['order-tab', 'is-active' => $tab === $key]) @if ($tab === $key) aria-current="page" @endif>
                    {{ $label }} <span class="order-tab-count">{{ $tabCounts[$key] }}</span>
                </a>
            @endforeach
        </nav>

        @forelse ($orders as $order)
            @php
                $itemCount = $order->items->sum('quantity');
                $names = $order->items->pluck('product_name');
                $payment = $order->latestPayment;
            @endphp
            <article class="order-card">
                <div class="order-card-head">
                    <div>
                        <a href="{{ route('orders.show', $order) }}" class="order-card-number stretched-link">{{ $order->order_number }}</a>
                        <small class="d-block text-body-secondary">Placed {{ $order->placed_at->format('j M Y, g:i a') }}</small>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <a href="{{ route('orders.invoice', [$order, 'download' => 1]) }}" class="order-card-invoice" aria-label="Download invoice for {{ $order->order_number }}" title="Download invoice">
                            <i class="bi bi-file-earmark-arrow-down"></i>
                        </a>
                        <x-status-badge :status="$order->status" />
                    </div>
                </div>
                <div class="order-card-body">
                    <div class="order-card-emojis" aria-hidden="true">
                        @foreach ($order->items->take(3) as $item)
                            @if ($item->product?->image_path)
                                <span><img src="{{ Storage::url($item->product->image_path) }}" alt="" loading="lazy"></span>
                            @else
                                <span>{{ $emojiFor($item->product_name) }}</span>
                            @endif
                        @endforeach
                    </div>
                    <div class="flex-grow-1 min-w-0">
                        <p class="mb-1 fw-semibold text-truncate">
                            {{ $names->take(2)->implode(', ') }}@if ($names->count() > 2) and {{ $names->count() - 2 }} more @endif
                        </p>
                        <small class="text-body-secondary">
                            {{ $itemCount }} {{ Str::plural('item', $itemCount) }}
                            &middot; {{ $order->shipping_area }}, {{ $order->shipping_district }}
                            @if ($payment)
                                &middot; {{ $payment->method->label() }} ({{ Str::lower($payment->status->label()) }})
                            @endif
                        </small>
                    </div>
                    <div class="text-end">
                        <x-money :amount="$order->total" class="fw-bold fs-5" />
                        <small class="d-block text-brand fw-semibold">Details <i class="bi bi-chevron-right"></i></small>
                    </div>
                </div>
            </article>
        @empty
            <div class="empty-state text-center py-5">
                <div class="fs-1 mb-2">🧺</div>
                @if ($tab === 'all')
                    <h2 class="h4">No orders yet</h2>
                    <p class="text-body-secondary">When you place an order, you can follow it here.</p>
                    <a href="{{ route('products.index') }}" class="btn btn-brand">Start shopping</a>
                @else
                    <h2 class="h4">No {{ Str::lower($tabLabels[$tab]) }} orders</h2>
                    <a href="{{ route('orders.index') }}" class="btn btn-outline-brand">See all orders</a>
                @endif
            </div>
        @endforelse

        <div class="mt-4">{{ $orders->links() }}</div>
    </div>
</x-layouts.app>
