@php
    $itemCount = $cart->itemCount();
    $totalBeforeDelivery = $subtotal + $vatTotal;
    $total = $deliveryCharge !== null ? $totalBeforeDelivery + (float) $deliveryCharge : null;
@endphp

<x-layouts.app title="Cart">
    <div class="container py-4">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item"><a href="{{ route('home') }}"><i class="bi bi-house-door"></i> Home</a></li>
                <li class="breadcrumb-item active" aria-current="page"><i class="bi bi-bag"></i> Cart</li>
            </ol>
        </nav>

        <div id="cart-content" aria-live="polite">
        @fragment('cart-content')
        <div class="text-center mb-4 mb-lg-5">
            <h1 class="display-title cart-title mb-1">Review your basket <span aria-hidden="true">🧺</span></h1>
            <p class="text-body-secondary mb-0">
                @if ($itemCount > 0)
                    {{ $itemCount }} {{ Str::plural('item', $itemCount) }} from Bangladeshi farms
                @else
                    Nothing here yet
                @endif
            </p>
        </div>

        @if ($cart->items->isEmpty())
            <div class="panel text-center py-5 mx-auto" style="max-width: 560px">
                <span class="category-icon mb-3" style="--tint: #fff0d6">🧺</span>
                <h2 class="h4">Your cart is empty</h2>
                <p class="text-body-secondary mb-4">Add fresh vegetables, fruits, honey and more.</p>
                <a href="{{ route('products.index') }}" class="btn btn-brand btn-caps">Start shopping <i class="bi bi-arrow-right ms-1"></i></a>
            </div>
        @else
            <div class="row g-4 justify-content-center">
                <div class="col-lg-7 col-xl-7">
                    <div class="d-grid gap-3">
                        @foreach ($cart->items as $item)
                            @php($product = $item->product)
                            <article @class(['cart-item', 'has-issue' => ! $item->isAvailable()])>
                                <a href="{{ route('products.show', $product) }}" class="cart-item-image" tabindex="-1" aria-hidden="true">
                                    <x-product-image :product="$product" />
                                </a>

                                <div class="cart-item-info">
                                    <span class="category-pill">{{ $product->category->name }}</span>
                                    <h2 class="cart-item-name"><a href="{{ route('products.show', $product) }}">{{ $product->name }}</a></h2>
                                    <p class="cart-item-meta mb-1">
                                        <x-money :amount="$product->price" /> / {{ $product->unit }}
                                        @if ($product->origin) &middot; {{ $product->origin }} @endif
                                    </p>

                                    @if (! $product->isVisibleInStore())
                                        <p class="stock stock-out small mb-0"><i class="bi bi-x-circle"></i> No longer sold, please remove it</p>
                                    @elseif ($product->stockQuantity() === 0)
                                        <p class="stock stock-out small mb-0"><i class="bi bi-x-circle"></i> Out of stock, please remove it</p>
                                    @elseif ($product->stockQuantity() < $item->quantity)
                                        <p class="stock stock-low small mb-0"><i class="bi bi-exclamation-circle"></i> Only {{ $product->stockQuantity() }} left, please lower the quantity</p>
                                    @else
                                        <x-stock-badge :product="$product" class="small" />
                                    @endif
                                </div>

                                <div class="cart-item-actions">
                                    <form method="POST" action="{{ route('cart.items.update', $item) }}" class="qty-stepper qty-sm" data-cart-form="refresh">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" name="quantity" value="{{ $item->quantity - 1 }}" @disabled($item->quantity <= 1) aria-label="Decrease {{ $product->name }}"><i class="bi bi-dash"></i></button>
                                        <input type="text" value="{{ $item->quantity }}" readonly aria-label="Quantity of {{ $product->name }}">
                                        <button type="submit" name="quantity" value="{{ $item->quantity + 1 }}" @disabled($item->quantity >= $item->maxQuantity()) aria-label="Increase {{ $product->name }}"><i class="bi bi-plus"></i></button>
                                    </form>

                                    <x-money :amount="$item->lineTotal()" class="cart-item-total" />
                                </div>

                                <form method="POST" action="{{ route('cart.items.destroy', $item) }}" class="cart-item-remove" data-cart-form="refresh">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" aria-label="Remove {{ $product->name }}" title="Remove"><i class="bi bi-x-lg"></i></button>
                                </form>
                            </article>
                        @endforeach

                        @if ($suggestion)
                            <aside class="cart-suggestion">
                                <div class="cart-suggestion-image"><x-product-image :product="$suggestion" /></div>
                                <div class="flex-grow-1">
                                    <p class="fw-semibold mb-0">Add {{ $suggestion->name }}?</p>
                                    <p class="small text-body-secondary mb-0">{{ $suggestion->unit }}@if ($suggestion->origin) &middot; from {{ $suggestion->origin }}@endif</p>
                                </div>
                                <x-money :amount="$suggestion->price" class="fw-semibold d-none d-sm-inline" />
                                <form method="POST" action="{{ route('cart.items.store') }}" data-cart-form="refresh">
                                    @csrf
                                    <input type="hidden" name="product_id" value="{{ $suggestion->id }}">
                                    <button type="submit" class="btn btn-accent btn-sm text-nowrap">Add to cart</button>
                                </form>
                            </aside>
                        @endif

                        <a href="{{ route('products.index') }}" class="text-brand text-decoration-none small fw-medium"><i class="bi bi-arrow-left"></i> Continue shopping</a>
                    </div>
                </div>

                <div class="col-lg-5 col-xl-4">
                    <div class="summary-card">
                        <h2 class="h4 mb-4">Order summary</h2>

                        <dl class="summary-lines">
                            <div><dt>Subtotal ({{ $itemCount }} {{ Str::plural('item', $itemCount) }})</dt><dd><x-money :amount="$subtotal" /></dd></div>
                            <div>
                                <dt>
                                    VAT
                                    <small class="d-block text-body-secondary">{{ $vatTotal > 0 ? 'Added at each category\'s rate' : 'No VAT on these items' }}</small>
                                </dt>
                                <dd><x-money :amount="$vatTotal" /></dd>
                            </div>
                            <div>
                                <dt>
                                    Delivery
                                    @if ($defaultAddress)
                                        <small class="d-block text-body-secondary">To {{ $defaultAddress->area }}, {{ $defaultAddress->district->name }} &middot; {{ $defaultAddress->district->deliveryZone->name }}</small>
                                    @else
                                        <small class="d-block text-body-secondary">Depends on your district, set at checkout</small>
                                    @endif
                                </dt>
                                <dd>
                                    @if ($deliveryCharge !== null)
                                        <x-money :amount="$deliveryCharge" />
                                    @elseif ($cheapestDeliveryCharge !== null)
                                        from <x-money :amount="$cheapestDeliveryCharge" />
                                    @endif
                                </dd>
                            </div>
                        </dl>

                        <div class="summary-total">
                            <span>{{ $total !== null ? 'Total' : 'Total before delivery' }}</span>
                            <x-money :amount="$total ?? $totalBeforeDelivery" class="amount" />
                        </div>

                        @unless ($cart->isReadyForCheckout())
                            <p class="small stock-low mb-3"><i class="bi bi-exclamation-circle"></i> Fix the highlighted items before checkout.</p>
                        @endunless

                        @if ($cart->isReadyForCheckout())
                            <a href="{{ route('checkout.create') }}" class="btn btn-brand btn-lg w-100">
                                Proceed to checkout <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        @else
                            <button type="button" class="btn btn-brand btn-lg w-100" disabled>
                                Proceed to checkout <i class="bi bi-arrow-right ms-1"></i>
                            </button>
                        @endif

                        <div class="d-flex flex-wrap justify-content-center gap-2 mt-3">
                            <span class="pay-chip"><i class="bi bi-cash-stack"></i> Cash on Delivery</span>
                            <span class="pay-chip bkash">bKash</span>
                            <span class="pay-chip nagad">Nagad</span>
                        </div>
                    </div>
                </div>
            </div>
        @endif
        @endfragment
        </div>
    </div>
</x-layouts.app>
