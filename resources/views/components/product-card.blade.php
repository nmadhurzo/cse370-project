@props(['product'])

<article class="product-card h-100">
    <div class="product-card-media">
        <span class="badge-organic">Organic</span>
        @if ($product->is_featured)
            <span class="badge-featured" title="Featured"><i class="bi bi-star-fill"></i></span>
        @endif
        <x-product-image :product="$product" />
    </div>

    <div class="product-card-body">
        <h3 class="product-card-title">
            <a href="{{ route('products.show', $product) }}" class="stretched-link">{{ $product->name }}</a>
        </h3>
        @if ($product->origin)
            <p class="product-card-meta"><i class="bi bi-geo-alt"></i> {{ $product->origin }}</p>
        @endif
        <p class="product-card-meta"><x-stock-badge :product="$product" class="stock-text" /></p>

        <div class="product-card-footer">
            <div>
                <x-money :amount="$product->price" class="price" />
                <span class="unit">/ {{ $product->unit }}</span>
            </div>
            @if ($product->isInStock())
                <form method="POST" action="{{ route('cart.items.store') }}" class="card-action" data-cart-form>
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <button type="submit" class="btn-round" aria-label="Add {{ $product->name }} to cart" title="Add to cart"><i class="bi bi-plus-lg"></i></button>
                </form>
            @else
                <span class="btn-round is-disabled card-action" title="Out of stock" aria-hidden="true"><i class="bi bi-slash-circle"></i></span>
            @endif
        </div>
    </div>
</article>
