<x-layouts.app :title="$product->name">
    <div class="container py-4">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item"><a href="{{ route('home') }}"><i class="bi bi-house-door"></i> Home</a></li>
                <li class="breadcrumb-item"><a href="{{ route('products.index', ['category' => $product->category->slug]) }}">{{ $product->category->name }}</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ $product->name }}</li>
            </ol>
        </nav>

        <div class="row g-4 g-lg-5">
            <div class="col-lg-6">
                <div class="product-gallery position-relative">
                    <span class="badge-organic">Organic</span>
                    <x-product-image :product="$product" />
                </div>
            </div>

            <div class="col-lg-6">
                <p class="eyebrow mb-2">{{ $product->category->name }}</p>
                <h1 class="product-title mb-3">{{ $product->name }}</h1>

                <div class="d-flex align-items-baseline gap-2 mb-2">
                    <x-money :amount="$product->price" class="product-price" />
                    <span class="text-body-secondary">/ {{ $product->unit }}</span>
                </div>
                <p class="mb-4"><x-stock-badge :product="$product" /></p>

                <p class="text-body-secondary mb-4">{{ $product->description }}</p>

                <div class="row g-2 mb-4">
                    @if ($product->origin)
                        <div class="col-6 col-sm-4">
                            <div class="info-tile"><span class="label"><i class="bi bi-geo-alt"></i> Origin</span><span class="value">{{ $product->origin }}</span></div>
                        </div>
                    @endif
                    <div class="col-6 col-sm-4">
                        <div class="info-tile"><span class="label"><i class="bi bi-box-seam"></i> Pack size</span><span class="value">{{ $product->unit }}</span></div>
                    </div>
                    <div class="col-6 col-sm-4">
                        <div class="info-tile"><span class="label"><i class="bi bi-upc"></i> SKU</span><span class="value">{{ $product->sku }}</span></div>
                    </div>
                </div>

                @if ($product->isInStock())
                    <form method="POST" action="{{ route('cart.items.store') }}" class="d-flex flex-wrap align-items-center gap-3 mb-4" data-qty-form data-cart-form>
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                        <div class="qty-stepper">
                            <button type="button" data-qty-step="-1" aria-label="Decrease quantity"><i class="bi bi-dash"></i></button>
                            <input type="number" name="quantity" value="1" min="1" max="{{ min($product->stockQuantity(), App\Models\CartItem::MAX_QUANTITY) }}" aria-label="Quantity" inputmode="numeric">
                            <button type="button" data-qty-step="1" aria-label="Increase quantity"><i class="bi bi-plus"></i></button>
                        </div>
                        <button type="submit" class="btn btn-brand btn-lg px-4">
                            <i class="bi bi-bag-plus me-1"></i>Add to cart
                        </button>
                    </form>
                @else
                    <div class="d-flex flex-wrap align-items-center gap-3 mb-4">
                        <button type="button" class="btn btn-secondary btn-lg px-4" disabled>
                            <i class="bi bi-slash-circle me-1"></i>Out of stock
                        </button>
                    </div>
                @endif

                @if ($deliveryZones->isNotEmpty())
                    <div class="panel p-3 p-md-4">
                        <h2 class="h6 fw-semibold mb-2" style="font-family: var(--font-body)"><i class="bi bi-truck text-brand me-1"></i>Delivery charges</h2>
                        <ul class="list-unstyled zone-list mb-3">
                            @foreach ($deliveryZones as $zone)
                                <li><span>{{ $zone->name }} <small class="text-body-secondary">&middot; {{ $zone->estimated_delivery }}</small></span><x-money :amount="$zone->charge" class="fw-semibold" /></li>
                            @endforeach
                        </ul>
                        <div class="d-flex flex-wrap gap-2">
                            <span class="pay-chip"><i class="bi bi-cash-stack"></i> Cash on Delivery</span>
                            <span class="pay-chip bkash">bKash</span>
                            <span class="pay-chip nagad">Nagad</span>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        @if ($relatedProducts->isNotEmpty())
            <section class="mt-5 pt-3">
                <div class="d-flex justify-content-between align-items-end mb-4">
                    <div>
                        <p class="eyebrow mb-1">You may also like</p>
                        <h2 class="section-title">More from {{ $product->category->name }}</h2>
                    </div>
                    <a href="{{ route('products.index', ['category' => $product->category->slug]) }}" class="text-brand text-decoration-none fw-medium">View all <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3 g-md-4">
                    @foreach ($relatedProducts as $related)
                        <div class="col"><x-product-card :product="$related" /></div>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
    <script>
        document.querySelectorAll('[data-qty-form]').forEach((form) => {
            const input = form.querySelector('input[name="quantity"]');
            form.querySelectorAll('[data-qty-step]').forEach((button) => {
                button.addEventListener('click', () => {
                    const next = Number(input.value || 1) + Number(button.dataset.qtyStep);
                    input.value = Math.min(Math.max(next, Number(input.min)), Number(input.max));
                });
            });
        });
    </script>
</x-layouts.app>
