<x-layouts.app title="Photo credits">
    <div class="container py-4" style="max-width: 960px">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item"><a href="{{ route('home') }}"><i class="bi bi-house-door"></i> Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">Photo credits</li>
            </ol>
        </nav>

        <h1 class="display-title cart-title mb-1">Photo credits</h1>
        <p class="text-body-secondary mb-4">
            Product photos come from <a href="https://commons.wikimedia.org/">Wikimedia Commons</a> and are used under the licences below.
            They are illustrations of each kind of product, cropped to a square; they were not taken of this shop's own stock.
        </p>

        <ul class="list-unstyled d-grid gap-2">
            @foreach ($credits as $credit)
                <li class="card border-0 shadow-sm">
                    <div class="card-body d-flex gap-3 align-items-center py-2">
                        <x-product-image :product="$credit['product']" class="rounded flex-shrink-0" style="width: 64px; height: 64px" loading="lazy" />
                        <div class="small">
                            <div class="fw-semibold">
                                @if ($credit['product']->is_active)
                                    <a href="{{ route('products.show', $credit['product']) }}">{{ $credit['product']->name }}</a>
                                @else
                                    {{ $credit['product']->name }}
                                @endif
                            </div>
                            <div class="text-body-secondary">
                                <a href="{{ $credit['source_url'] }}" rel="noopener">“{{ $credit['title'] }}”</a>
                                by {{ $credit['author'] }},
                                <a href="{{ $credit['license_url'] }}" rel="noopener license">{{ $credit['license'] }}</a>
                            </div>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>
    </div>
</x-layouts.app>
