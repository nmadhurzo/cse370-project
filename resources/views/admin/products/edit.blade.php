@php($stock = $product->stockQuantity())

<x-layouts.admin :title="$product->name">
    <x-slot:actions>
        <a href="{{ route('products.show', $product) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-brand"><i class="bi bi-box-arrow-up-right me-1"></i>View in store</a>
    </x-slot:actions>

    <a href="{{ route('admin.products.index') }}" class="text-decoration-none small d-inline-block mb-3"><i class="bi bi-arrow-left"></i> All products</a>

    @unless ($product->isVisibleInStore())
        <div class="alert alert-secondary border-0 small"><i class="bi bi-eye-slash me-1"></i>
            Customers can't see this product{{ ! $product->is_active ? ' because it is hidden' : ' because its category is hidden' }}.
        </div>
    @endunless

    <form method="POST" action="{{ route('admin.products.update', $product) }}" enctype="multipart/form-data" novalidate class="mb-4">
        @csrf
        @method('PUT')
        @include('admin.products.form')
        <button type="submit" class="btn btn-brand"><i class="bi bi-check-lg me-1"></i>Save changes</button>
    </form>

    <div class="row g-3">
        <div class="col-lg-5">
            <section class="admin-card h-100" id="stock">
                <h2 class="admin-card-title">Adjust stock</h2>
                <div class="d-flex gap-4 mb-3">
                    <div><span class="stat-label d-block">In stock</span><span class="fs-3 fw-bold">{{ $stock }}</span> <span class="text-body-secondary">&times; {{ $product->unit }}</span></div>
                    <div><span class="stat-label d-block">Sold</span><span class="fs-3 fw-bold">{{ $unitsSold }}</span></div>
                </div>
                <form method="POST" action="{{ route('admin.products.stock.store', $product) }}" novalidate>
                    @csrf
                    <fieldset class="mb-2">
                        <legend class="form-label small mb-1">What happened?</legend>
                        <div class="form-check">
                            <input id="type-restock" type="radio" name="type" value="restock" class="form-check-input" @checked(old('type', 'restock') === 'restock')>
                            <label for="type-restock" class="form-check-label">New stock arrived <small class="text-body-secondary">(adds units)</small></label>
                        </div>
                        <div class="form-check">
                            <input id="type-adjustment" type="radio" name="type" value="adjustment" class="form-check-input" @checked(old('type') === 'adjustment')>
                            <label for="type-adjustment" class="form-check-label">Correction <small class="text-body-secondary">(e.g. spoiled, recount; use a minus number to remove)</small></label>
                        </div>
                    </fieldset>
                    <div class="row g-2">
                        <div class="col-5">
                            <label for="quantity_change" class="form-label small">Units</label>
                            <input id="quantity_change" type="number" name="quantity_change" value="{{ old('quantity_change') }}" class="form-control @error('quantity_change', 'stock') is-invalid @enderror" placeholder="e.g. 20 or -3">
                        </div>
                        <div class="col-7">
                            <label for="stock_note" class="form-label small">Note</label>
                            <input id="stock_note" name="note" value="{{ old('note') }}" maxlength="255" class="form-control @error('note', 'stock') is-invalid @enderror" placeholder="e.g. From Rajshahi farm">
                        </div>
                    </div>
                    @if (session('stock_status'))
                        <div class="text-success small mt-2" role="status"><i class="bi bi-check-circle-fill me-1"></i>{{ session('stock_status') }}</div>
                    @endif
                    @if ($errors->stock->any())
                        <div class="text-danger small mt-2">{{ $errors->stock->first() }}</div>
                    @endif
                    <button type="submit" class="btn btn-outline-brand mt-3"><i class="bi bi-box-seam me-1"></i>Update stock</button>
                </form>
            </section>
        </div>

        <div class="col-lg-7">
            <section class="admin-card h-100">
                <h2 class="admin-card-title">Stock history</h2>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0 small">
                        <thead>
                            <tr><th scope="col">When</th><th scope="col">What</th><th scope="col" class="text-end">Change</th><th scope="col" class="text-end">After</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($movements as $movement)
                                <tr>
                                    <td class="text-nowrap text-body-secondary">{{ $movement->created_at->format('j M Y, g:i a') }}</td>
                                    <td>
                                        {{ $movement->type->label() }}
                                        @if ($movement->order)
                                            &middot; <a href="{{ route('admin.orders.show', $movement->order) }}">{{ $movement->order->order_number }}</a>
                                        @elseif ($movement->note)
                                            &middot; <span class="text-body-secondary">{{ $movement->note }}</span>
                                        @endif
                                        @if ($movement->user && ! $movement->order)
                                            <span class="text-body-secondary">&middot; {{ $movement->user->name }}</span>
                                        @endif
                                    </td>
                                    <td class="text-end fw-semibold text-nowrap">{{ $movement->quantity_change > 0 ? '+' : '−' }}{{ abs($movement->quantity_change) }}</td>
                                    <td class="text-end">{{ $movement->quantity_after }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-body-secondary">No stock changes yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>

    <section class="admin-card mt-3 border-danger-subtle">
        <h2 class="admin-card-title">Delete product</h2>
        @if ($hasOrders)
            <p class="small text-body-secondary mb-0">This product has been ordered before, so it stays for order history and sales figures. To stop selling it, turn off "Show in store" above.</p>
        @else
            <p class="small text-body-secondary">Never ordered, so it can be deleted along with its stock history. This can't be undone.</p>
            <form method="POST" action="{{ route('admin.products.destroy', $product) }}" onsubmit="return confirm('Delete {{ addslashes($product->name) }}? This cannot be undone.')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash me-1"></i>Delete product</button>
            </form>
        @endif
    </section>
</x-layouts.admin>
