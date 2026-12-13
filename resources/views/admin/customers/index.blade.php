<x-layouts.admin title="Customers">
    <div class="admin-card mb-3">
        <form method="GET" action="{{ route('admin.customers.index') }}" class="row g-2 align-items-end">
            <div class="col-md-6">
                <label for="q" class="form-label small text-body-secondary">Search</label>
                <input id="q" type="search" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Name, email or phone">
            </div>
            <div class="col-sm-6 col-md-3">
                <label for="sort" class="form-label small text-body-secondary">Sort by</label>
                <select id="sort" name="sort" class="form-select">
                    @foreach ($sorts as $value => $label)
                        <option value="{{ $value }}" @selected($filters['sort'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-6 col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-brand flex-grow-1"><i class="bi bi-search me-1"></i>Search</button>
                @if ($filters['q'] !== '' || $filters['sort'] !== 'newest')
                    <a href="{{ route('admin.customers.index') }}" class="btn btn-light" title="Clear" aria-label="Clear search"><i class="bi bi-x-lg"></i></a>
                @endif
            </div>
        </form>
    </div>

    <div class="admin-card p-0 overflow-hidden">
        <div class="table-responsive">
            <table class="table admin-table align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Customer</th>
                        <th scope="col">Phone</th>
                        <th scope="col">District</th>
                        <th scope="col" class="text-end">Orders</th>
                        <th scope="col" class="text-end">Spent</th>
                        <th scope="col">Last order</th>
                        <th scope="col">Joined</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($customers as $customer)
                        <tr>
                            <td>
                                <a href="{{ route('admin.customers.show', $customer) }}" class="fw-semibold text-decoration-none">{{ $customer->name }}</a>
                                <small class="d-block text-body-secondary">{{ $customer->email }}</small>
                            </td>
                            <td class="text-nowrap">{{ $customer->phone ?? '—' }}</td>
                            <td>{{ $customer->defaultAddress?->district->name ?? '—' }}</td>
                            <td class="text-end">{{ $customer->orders_count }}</td>
                            <td class="text-end fw-semibold text-nowrap"><x-money :amount="(float) $customer->spent" /></td>
                            <td class="text-nowrap">{{ $customer->last_order_at ? Illuminate\Support\Carbon::parse($customer->last_order_at)->format('j M Y') : '—' }}</td>
                            <td class="text-nowrap text-body-secondary">{{ $customer->created_at->format('M Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-body-secondary py-5">No customers found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $customers->links() }}</div>
</x-layouts.admin>
