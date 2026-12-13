@php
    /** Build a listing URL from the current filters, with some keys changed or removed (null). */
    $filterUrl = fn (array $changes): string => route('products.index', array_filter(
        array_merge($filters, $changes),
        fn (mixed $value): bool => $value !== null && $value !== '',
    ));
    $heading = $selectedCategory?->name ?? ($search !== '' ? 'Search results' : 'All products');
@endphp

<x-layouts.app :title="$heading">
    <section class="page-head">
        <div class="container py-4">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb small mb-2">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}"><i class="bi bi-house-door"></i> Home</a></li>
                    @if ($selectedCategory)
                        <li class="breadcrumb-item"><a href="{{ route('products.index') }}">Products</a></li>
                        <li class="breadcrumb-item active" aria-current="page">{{ $selectedCategory->name }}</li>
                    @else
                        <li class="breadcrumb-item active" aria-current="page">Products</li>
                    @endif
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-3">
                @if ($selectedCategory)
                    <x-category-icon :category="$selectedCategory" class="d-none d-sm-inline-flex" />
                @endif
                <div>
                    <h1 class="h2 mb-1">{{ $heading }}</h1>
                    <p class="text-body-secondary mb-0">
                        @if ($selectedCategory?->description)
                            {{ $selectedCategory->description }}
                        @else
                            Fresh, chemical-free food from growers across Bangladesh.
                        @endif
                    </p>
                </div>
            </div>
        </div>
    </section>

    <div class="container py-4">
        <div class="row g-4">
            {{-- Filters: inline on large screens, slide-in panel on small screens --}}
            <aside class="col-lg-3">
                <div class="offcanvas-lg offcanvas-start" tabindex="-1" id="filters" aria-labelledby="filtersLabel">
                    <div class="offcanvas-header border-bottom">
                        <h2 class="offcanvas-title h5 mb-0" id="filtersLabel">Filters</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#filters" aria-label="Close"></button>
                    </div>
                    <div class="offcanvas-body d-block p-3 p-lg-0">
                        <div class="filter-sticky d-grid gap-3">
                            <div class="filter-panel">
                                <h2>Category</h2>
                                <a href="{{ $filterUrl(['category' => null, 'page' => null]) }}" class="filter-link @if (! $selectedCategory) active @endif">
                                    <span>All products</span>
                                    <span class="count">{{ $categories->sum('products_count') }}</span>
                                </a>
                                @foreach ($categories as $category)
                                    <a href="{{ $filterUrl(['category' => $category->slug]) }}" class="filter-link @if ($selectedCategory?->is($category)) active @endif">
                                        <span>{{ $category->name }}</span>
                                        <span class="count">{{ $category->products_count }}</span>
                                    </a>
                                @endforeach
                            </div>

                            <form method="GET" action="{{ route('products.index') }}" class="filter-panel">
                                @foreach (Arr::except($filters, ['price', 'in_stock']) as $name => $value)
                                    <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                                @endforeach

                                <h2>Price</h2>
                                <div class="mb-3">
                                    <div class="form-check filter-option">
                                        <span>
                                            <input class="form-check-input" type="radio" name="price" id="price-any" value="" @checked(! $priceRange) onchange="this.form.submit()">
                                            <label class="form-check-label" for="price-any">Any price</label>
                                        </span>
                                    </div>
                                    @foreach (App\Enums\PriceRange::cases() as $range)
                                        <div class="form-check filter-option">
                                            <span>
                                                <input class="form-check-input" type="radio" name="price" id="price-{{ $range->value }}" value="{{ $range->value }}" @checked($range === $priceRange) onchange="this.form.submit()">
                                                <label class="form-check-label" for="price-{{ $range->value }}">{{ $range->label() }}</label>
                                            </span>
                                            <span class="count">{{ $priceRangeCounts[$range->value] }}</span>
                                        </div>
                                    @endforeach
                                </div>

                                <h2>Availability</h2>
                                <div class="form-check form-switch filter-option">
                                    <span>
                                        <input class="form-check-input" type="checkbox" role="switch" name="in_stock" id="in-stock" value="1" @checked($inStockOnly) onchange="this.form.submit()">
                                        <label class="form-check-label" for="in-stock">In stock only</label>
                                    </span>
                                </div>

                                <noscript><button type="submit" class="btn btn-brand btn-sm w-100 mt-3">Apply filters</button></noscript>
                            </form>
                        </div>
                    </div>
                </div>
            </aside>

            <div class="col-lg-9">
                <div class="results-bar d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div class="d-flex align-items-center gap-2">
                        <button class="btn btn-sm btn-outline-brand d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#filters" aria-controls="filters">
                            <i class="bi bi-sliders me-1"></i>Filters
                        </button>
                        <span class="small text-body-secondary">
                            <strong class="text-body">{{ $products->total() }}</strong> {{ Str::plural('product', $products->total()) }} found
                        </span>
                    </div>

                    <form method="GET" action="{{ route('products.index') }}" class="d-flex gap-2 align-items-center">
                        @foreach (Arr::except($filters, ['sort']) as $name => $value)
                            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                        @endforeach
                        <label for="sort" class="small text-body-secondary text-nowrap">Sort by</label>
                        <select id="sort" name="sort" class="form-select form-select-sm" onchange="this.form.submit()">
                            @foreach (App\Enums\ProductSort::cases() as $option)
                                <option value="{{ $option->value }}" @selected($option === $sort)>{{ $option->label() }}</option>
                            @endforeach
                        </select>
                        <noscript><button type="submit" class="btn btn-sm btn-outline-brand">Apply</button></noscript>
                    </form>
                </div>

                @if ($search !== '' || $priceRange || $inStockOnly)
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                        @if ($search !== '')
                            <a href="{{ $filterUrl(['q' => null]) }}" class="filter-chip">“{{ $search }}” <i class="bi bi-x"></i></a>
                        @endif
                        @if ($priceRange)
                            <a href="{{ $filterUrl(['price' => null]) }}" class="filter-chip">{{ $priceRange->label() }} <i class="bi bi-x"></i></a>
                        @endif
                        @if ($inStockOnly)
                            <a href="{{ $filterUrl(['in_stock' => null]) }}" class="filter-chip">In stock only <i class="bi bi-x"></i></a>
                        @endif
                        <a href="{{ route('products.index', array_filter(['category' => $selectedCategory?->slug])) }}" class="small text-body-secondary ms-1">Clear all</a>
                    </div>
                @endif

                @if ($products->isEmpty())
                    <div class="panel text-center py-5">
                        <span class="category-icon mb-3">🧺</span>
                        <h2 class="h4">No products found</h2>
                        <p class="text-body-secondary">Try a different search or remove a filter.</p>
                        <a href="{{ route('products.index') }}" class="btn btn-outline-brand btn-sm">Clear filters</a>
                    </div>
                @else
                    <div class="row row-cols-2 row-cols-md-3 g-3 g-md-4">
                        @foreach ($products as $product)
                            <div class="col"><x-product-card :product="$product" /></div>
                        @endforeach
                    </div>

                    <div class="mt-4 d-flex justify-content-center">{{ $products->links() }}</div>
                @endif
            </div>
        </div>
    </div>
</x-layouts.app>
