@php
    $filterUrl = fn (array $changes): string => route('admin.orders.index', array_filter([
        'status' => $filters['status']?->value,
        'method' => $filters['method']?->value,
        'q' => $filters['q'],
        ...$changes,
    ], fn ($value) => $value !== null && $value !== ''));
@endphp

<x-layouts.admin title="Orders">
    <div class="admin-card mb-3">
        <form method="GET" action="{{ route('admin.orders.index') }}" class="row g-2 align-items-end">
            @if ($filters['status'])
                <input type="hidden" name="status" value="{{ $filters['status']->value }}">
            @endif
            <div class="col-md-6">
                <label for="q" class="form-label small text-body-secondary">Search</label>
                <input id="q" type="search" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Order number, name, phone or email">
            </div>
            <div class="col-sm-6 col-md-3">
                <label for="method" class="form-label small text-body-secondary">Payment</label>
                <select id="method" name="method" class="form-select">
                    <option value="">All methods</option>
                    @foreach (App\Enums\PaymentMethod::cases() as $method)
                        <option value="{{ $method->value }}" @selected($filters['method'] === $method)>{{ $method->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-6 col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-brand flex-grow-1"><i class="bi bi-search me-1"></i>Filter</button>
                @if ($filters['q'] !== '' || $filters['method'] || $filters['status'])
                    <a href="{{ route('admin.orders.index') }}" class="btn btn-light" title="Clear filters" aria-label="Clear filters"><i class="bi bi-x-lg"></i></a>
                @endif
            </div>
        </form>
    </div>

    <nav class="order-tabs mb-3" aria-label="Filter by status">
        <a href="{{ $filterUrl(['status' => null]) }}" @class(['order-tab', 'is-active' => ! $filters['status']])>
            All <span class="order-tab-count">{{ $statusCounts->sum() }}</span>
        </a>
        @foreach (App\Enums\OrderStatus::cases() as $status)
            <a href="{{ $filterUrl(['status' => $status->value]) }}" @class(['order-tab', 'is-active' => $filters['status'] === $status])>
                {{ $status->label() }} <span class="order-tab-count">{{ $statusCounts[$status->value] ?? 0 }}</span>
            </a>
        @endforeach
    </nav>

    <div class="admin-card p-0 overflow-hidden">
        <div class="table-responsive">
            <table class="table admin-table align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Order</th>
                        <th scope="col">Customer</th>
                        <th scope="col">Deliver to</th>
                        <th scope="col" class="text-end">Items</th>
                        <th scope="col" class="text-end">Total</th>
                        <th scope="col">Payment</th>
                        <th scope="col">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td>
                                <a href="{{ route('admin.orders.show', $order) }}" class="fw-semibold text-decoration-none text-nowrap">{{ $order->order_number }}</a>
                                <small class="d-block text-body-secondary text-nowrap">{{ $order->placed_at->format('j M Y, g:i a') }}</small>
                            </td>
                            <td>
                                {{ $order->shipping_name }}
                                <small class="d-block text-body-secondary">{{ $order->shipping_phone }}</small>
                            </td>
                            <td>{{ $order->shipping_area }}, {{ $order->shipping_district }}</td>
                            <td class="text-end">{{ (int) $order->item_count }}</td>
                            <td class="text-end fw-semibold"><x-money :amount="$order->total" /></td>
                            <td>
                                @if ($order->latestPayment)
                                    <span class="text-nowrap">{{ $order->latestPayment->method->label() }}</span>
                                    <x-status-badge :status="$order->latestPayment->status" class="ms-1" />
                                @endif
                            </td>
                            <td><x-status-badge :status="$order->status" /></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-body-secondary py-5">No orders match these filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $orders->links() }}</div>
</x-layouts.admin>
