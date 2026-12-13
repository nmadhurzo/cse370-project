<x-layouts.app>
    {{-- Hero --}}
    <section class="hero">
        <div class="container py-5">
            <div class="row align-items-center g-5 py-lg-3">
                <div class="col-lg-6">
                    <p class="eyebrow mb-3">Handpicked &middot; Organic &middot; Farm fresh</p>
                    <h1 class="hero-title mb-3">Straight from the farm.<br><em>Naturally yours.</em></h1>
                    <p class="bangla fs-5 text-brand mb-3" lang="bn">{{ config('store.tagline_bn') }}</p>
                    <div class="hero-rule mb-3"><i class="bi bi-flower2"></i></div>
                    <p class="lead fs-6 text-body-secondary mb-4" style="max-width: 34rem">
                        Himsagar mangoes from Chapainawabganj, raw Khalisha honey from the Sundarbans, chinigura rice from Dinajpur. Grown without chemicals, sourced from the growers and delivered to your door.
                    </p>
                    <div class="d-flex flex-wrap gap-2 mb-5">
                        <a href="{{ route('products.index') }}" class="btn btn-brand btn-caps">Shop all products <i class="bi bi-arrow-right ms-1"></i></a>
                        @guest
                            <a href="{{ route('register') }}" class="btn btn-outline-brand btn-caps">Create an account</a>
                        @endguest
                    </div>

                    <div class="row hero-stats g-3 text-center text-sm-start">
                        <div class="col-4">
                            <span class="stat-icon"><i class="bi bi-basket"></i></span>
                            <div class="stat-value">{{ $productCount }}</div>
                            <div class="stat-label">Organic products</div>
                        </div>
                        <div class="col-4">
                            <span class="stat-icon"><i class="bi bi-geo-alt"></i></span>
                            <div class="stat-value">64</div>
                            <div class="stat-label">Districts we deliver to</div>
                        </div>
                        <div class="col-4">
                            <span class="stat-icon"><i class="bi bi-wallet2"></i></span>
                            <div class="stat-value">3</div>
                            <div class="stat-label">Ways to pay</div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="hero-basket" role="img" aria-label="A crate of fresh fruit, vegetables and honey">
                        <span class="produce" style="font-size: 7rem; left: 14%; top: 18%">🥭</span>
                        <span class="produce" style="font-size: 6rem; left: 44%; top: 10%">🥬</span>
                        <span class="produce" style="font-size: 5.5rem; right: 10%; top: 24%">🍍</span>
                        <span class="produce" style="font-size: 5rem; left: 30%; top: 40%">🍅</span>
                        <span class="produce" style="font-size: 4.5rem; left: 54%; top: 42%">🍆</span>
                        <span class="produce" style="font-size: 4.5rem; left: 8%; top: 46%">🍌</span>
                        <span class="produce" style="font-size: 4rem; right: 12%; top: 50%">🍯</span>
                        <div class="crate"></div>

                        @if ($deliveryZones->isNotEmpty())
                            <div class="hero-badge" style="left: 6%; top: 6%">
                                <i class="bi bi-truck text-brand me-1"></i>Delivery from <strong><x-money :amount="$deliveryZones->first()->charge" /></strong>
                            </div>
                        @endif
                        <div class="hero-badge" style="right: 6%; bottom: 44%">
                            <i class="bi bi-shield-check text-brand me-1"></i><strong>Chemical-free</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Promises --}}
    <section class="container py-5">
        <div class="row g-3">
            <div class="col-sm-6 col-lg-3">
                <div class="feature-card">
                    <span class="feature-icon"><i class="bi bi-flower3"></i></span>
                    <div><h3>Pesticide free</h3><p>Grown without synthetic pesticides or preservatives.</p></div>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="feature-card">
                    <span class="feature-icon"><i class="bi bi-geo"></i></span>
                    <div><h3>Know the origin</h3><p>Every product shows the district it comes from.</p></div>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="feature-card">
                    <span class="feature-icon"><i class="bi bi-truck"></i></span>
                    <div><h3>Nationwide delivery</h3><p>To your door in all 64 districts.</p></div>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="feature-card">
                    <span class="feature-icon"><i class="bi bi-wallet2"></i></span>
                    <div><h3>Pay your way</h3><p>Cash on Delivery, bKash or Nagad.</p></div>
                </div>
            </div>
        </div>
    </section>

    {{-- Categories --}}
    <section class="container pb-5">
        <div class="d-flex justify-content-between align-items-end mb-4">
            <div>
                <p class="eyebrow mb-1">Browse</p>
                <h2 class="section-title">Shop by category</h2>
            </div>
        </div>
        <div class="category-grid">
            @foreach ($categories as $category)
                <a href="{{ route('products.index', ['category' => $category->slug]) }}" class="category-tile">
                    <x-category-icon :category="$category" />
                    <span class="name">{{ $category->name }}</span>
                    <span class="count">{{ $category->products_count }} {{ Str::plural('item', $category->products_count) }}</span>
                </a>
            @endforeach
        </div>
    </section>

    {{-- Featured --}}
    <section class="container pb-5">
        <div class="d-flex justify-content-between align-items-end mb-4">
            <div>
                <p class="eyebrow mb-1">This season</p>
                <h2 class="section-title">Featured products</h2>
            </div>
            <a href="{{ route('products.index') }}" class="text-brand text-decoration-none fw-medium">View all <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3 g-md-4">
            @forelse ($featuredProducts as $product)
                <div class="col"><x-product-card :product="$product" /></div>
            @empty
                <p class="text-body-secondary">No featured products right now.</p>
            @endforelse
        </div>
    </section>

    {{-- Promotions --}}
    @php
        $fruits = $categories->firstWhere('slug', 'fruits');
        $honey = $categories->firstWhere('slug', 'honey-gur');
    @endphp
    @if ($fruits || $honey)
        <section class="container pb-5">
            <div class="row g-4">
                @if ($fruits)
                    <div class="col-md-6">
                        <a href="{{ route('products.index', ['category' => $fruits->slug]) }}" class="promo" style="--tint: #fff0d6">
                            <div style="max-width: 60%">
                                <p class="eyebrow mb-2">Mango season</p>
                                <h3>Himsagar mangoes from Chapainawabganj</h3>
                                <span class="fw-medium text-brand">Shop fruits <i class="bi bi-arrow-right"></i></span>
                            </div>
                            <span class="promo-art">🥭</span>
                        </a>
                    </div>
                @endif
                @if ($honey)
                    <div class="col-md-6">
                        <a href="{{ route('products.index', ['category' => $honey->slug]) }}" class="promo" style="--tint: #e6f2dc">
                            <div style="max-width: 60%">
                                <p class="eyebrow mb-2">Raw &amp; unprocessed</p>
                                <h3>Sundarbans honey and khejur gur</h3>
                                <span class="fw-medium text-brand">Shop honey &amp; gur <i class="bi bi-arrow-right"></i></span>
                            </div>
                            <span class="promo-art">🍯</span>
                        </a>
                    </div>
                @endif
            </div>
        </section>
    @endif

    {{-- Delivery zones --}}
    @if ($deliveryZones->isNotEmpty())
        <section class="container">
            <div class="delivery-band p-4 p-lg-5">
                <div class="row g-4 align-items-center">
                    <div class="col-lg-4">
                        <p class="eyebrow text-white-50 mb-2">Delivery across Bangladesh</p>
                        <h2 class="text-white mb-2">We deliver to all 64 districts</h2>
                        <p class="text-white-50 mb-0">Pay on delivery in cash, or online with bKash or Nagad.</p>
                    </div>
                    <div class="col-lg-8">
                        <div class="row g-3">
                            @foreach ($deliveryZones as $zone)
                                <div class="col-sm-4">
                                    <div class="zone h-100">
                                        <div class="small text-white-50">{{ $zone->name }}</div>
                                        <strong><x-money :amount="$zone->charge" /></strong>
                                        <div class="small text-white-50">{{ $zone->estimated_delivery }} &middot; {{ $zone->districts_count }} {{ Str::plural('district', $zone->districts_count) }}</div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @endif
</x-layouts.app>
