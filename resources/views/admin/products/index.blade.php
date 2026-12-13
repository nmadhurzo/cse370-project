<x-layouts.admin title="Products">
    <x-slot:actions>
        <a href="{{ route('admin.products.create') }}" class="btn btn-sm btn-brand"><i class="bi bi-plus-lg me-1"></i>Add product</a>
    </x-slot:actions>

    <div class="admin-card mb-3">
        <form method="GET" action="{{ route('admin.products.index') }}" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label for="q" class="form-label small text-body-secondary">Search</label>
                <input id="q" type="search" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Name or SKU">
            </div>
            <div class="col-sm-6 col-md-3">
                <label for="category" class="form-label small text-body-secondary">Category</label>
                <select id="category" name="category" class="form-select">
                    <option value="">All categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected($filters['category']?->is($category))>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-6 col-md-3">
                <label for="filter" class="form-label small text-body-secondary">Show</label>
                <select id="filter" name="filter" class="form-select">
                    <option value="">All products</option>
                    @foreach ($stockFilters as $value => $label)
                        <option value="{{ $value }}" @selected($filters['filter'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-brand flex-grow-1"><i class="bi bi-search me-1"></i>Filter</button>
                @if ($filters['q'] !== '' || $filters['category'] || $filters['filter'])
                    <a href="{{ route('admin.products.index') }}" class="btn btn-light" title="Clear filters" aria-label="Clear filters"><i class="bi bi-x-lg"></i></a>
                @endif
            </div>
        </form>
    </div>

    <div class="admin-card p-0 overflow-hidden">
        <div class="table-responsive">
            <table class="table admin-table align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Product</th>
                        <th scope="col">Category</th>
                        <th scope="col" class="text-end">Price</th>
                        <th scope="col" class="text-end">Stock</th>
                        <th scope="col" class="text-end">Sold</th>
                        <th scope="col">Store</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $product)
                        @php
                            $stock = $product->stockQuantity();
                            $isLow = $product->inventory?->isLow();
                        @endphp
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <span class="admin-thumb"><x-product-image :product="$product" /></span>
                                    <span class="min-w-0">
                                        <a href="{{ route('admin.products.edit', $product) }}" class="fw-semibold text-decoration-none">{{ $product->name }}</a>
                                        <small class="d-block text-body-secondary text-nowrap">{{ $product->sku }} &middot; {{ $product->unit }}</small>
                                    </span>
                                </div>
                            </td>
                            <td class="text-nowrap">{{ $product->category->name }}</td>
                            <td class="text-end text-nowrap"><x-money :amount="$product->price" /></td>
                            <td class="text-end">
                                @if ($stock === 0)
                                    <span class="status-badge tone-danger"><i class="bi bi-x-octagon me-1"></i>Out</span>
                                @elseif ($isLow)
                                    <span class="status-badge tone-warning"><i class="bi bi-exclamation-triangle me-1"></i>{{ $stock }}</span>
                                @else
                                    {{ $stock }}
                                @endif
                            </td>
                            <td class="text-end">{{ (int) $product->units_sold }}</td>
                            <td class="text-nowrap">
                                @if ($product->is_active)
                                    <span class="status-badge tone-success"><i class="bi bi-eye me-1"></i>Visible</span>
                                @else
                                    <span class="status-badge tone-secondary"><i class="bi bi-eye-slash me-1"></i>Hidden</span>
                                @endif
                                @if ($product->is_featured)
                                    <i class="bi bi-star-fill text-warning ms-1" title="Featured" aria-label="Featured"></i>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-body-secondary py-5">No products match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $products->links() }}</div>
</x-layouts.admin>
