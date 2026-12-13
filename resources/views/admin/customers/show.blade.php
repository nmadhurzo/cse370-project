<x-layouts.admin :title="$customer->name">
    <a href="{{ route('admin.customers.index') }}" class="text-decoration-none small d-inline-block mb-3"><i class="bi bi-arrow-left"></i> All customers</a>

    <div class="row g-3 mb-3">
        <div class="col-6 col-xl-3"><div class="admin-card stat-tile h-100"><span class="stat-label">Orders</span><span class="stat-value">{{ $stats['orders'] }}</span><span class="stat-meta text-body-secondary">{{ $stats['cancelled'] }} cancelled</span></div></div>
        <div class="col-6 col-xl-3"><div class="admin-card stat-tile h-100"><span class="stat-label">Spent</span><span class="stat-value"><x-money :amount="round($stats['spent'])" /></span><span class="stat-meta text-body-secondary">Excludes cancelled</span></div></div>
        <div class="col-6 col-xl-3"><div class="admin-card stat-tile h-100"><span class="stat-label">Average order</span><span class="stat-value"><x-money :amount="$stats['orders'] ? round($stats['spent'] / $stats['orders']) : 0" /></span></div></div>
        <div class="col-6 col-xl-3"><div class="admin-card stat-tile h-100"><span class="stat-label">Customer since</span><span class="stat-value fs-4">{{ $customer->created_at->format('j M Y') }}</span>
            <span class="stat-meta text-body-secondary">{{ $stats['first_order'] ? 'First order '.Illuminate\Support\Carbon::parse($stats['first_order'])->format('j M Y') : 'No orders yet' }}</span></div></div>
    </div>

    <div class="row g-3">
        <div class="col-xl-4">
            <section class="admin-card mb-3">
                <h2 class="admin-card-title">Contact</h2>
                <p class="mb-1 fw-semibold">{{ $customer->name }}</p>
                <p class="mb-1 small"><a href="mailto:{{ $customer->email }}">{{ $customer->email }}</a></p>
                <p class="mb-0 small">@if ($customer->phone)<a href="tel:{{ $customer->phone }}">{{ $customer->phone }}</a>@else <span class="text-body-secondary">No phone saved</span>@endif</p>
            </section>

            <section class="admin-card">
                <h2 class="admin-card-title">Addresses</h2>
                @forelse ($customer->addresses as $address)
                    <div @class(['small', 'border-top pt-2 mt-2' => ! $loop->first])>
                        <strong>{{ $address->label ?? 'Address' }}</strong>
                        @if ($address->is_default) <span class="category-pill mb-0 ms-1">Default</span> @endif
                        <span class="d-block">{{ $address->recipient_name }} &middot; {{ $address->phone }}</span>
                        <span class="d-block text-body-secondary">{{ $address->address_line }}, {{ $address->area }}, {{ $address->district->name }} &middot; {{ $address->district->deliveryZone->name }}</span>
                    </div>
                @empty
                    <p class="small text-body-secondary mb-0">No saved addresses.</p>
                @endforelse
            </section>
        </div>

        <div class="col-xl-8">
            <section class="admin-card p-0 overflow-hidden">
                <h2 class="admin-card-title px-3 pt-3">Orders</h2>
                <div class="table-responsive">
                    <table class="table admin-table align-middle mb-0">
                        <thead>
                            <tr><th scope="col">Order</th><th scope="col" class="text-end">Items</th><th scope="col" class="text-end">Total</th><th scope="col">Payment</th><th scope="col">Status</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($orders as $order)
                                <tr>
                                    <td>
                                        <a href="{{ route('admin.orders.show', $order) }}" class="fw-semibold text-decoration-none text-nowrap">{{ $order->order_number }}</a>
                                        <small class="d-block text-body-secondary text-nowrap">{{ $order->placed_at->format('j M Y') }}</small>
                                    </td>
                                    <td class="text-end">{{ (int) $order->item_count }}</td>
                                    <td class="text-end fw-semibold text-nowrap"><x-money :amount="$order->total" /></td>
                                    <td class="text-nowrap">{{ $order->latestPayment?->method->label() }}</td>
                                    <td><x-status-badge :status="$order->status" /></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-body-secondary py-4">No orders yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
            <div class="mt-3">{{ $orders->links() }}</div>
        </div>
    </div>
</x-layouts.admin>
