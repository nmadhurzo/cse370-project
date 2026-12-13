@props(['title' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,500;0,9..144,600;1,9..144,400;1,9..144,500&family=Hind+Siliguri:wght@400;500;600&family=Inter:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" crossorigin="anonymous">
    <link rel="stylesheet" href="{{ asset('css/store.css') }}">
</head>
<body class="d-flex flex-column min-vh-100">
    <div class="topbar py-2">
        <div class="container d-flex justify-content-between align-items-center gap-3">
            <span><i class="bi bi-truck me-1"></i>Delivery to all 64 districts @if ($navDeliveryZones->isNotEmpty())&middot; from <x-money :amount="$navDeliveryZones->min('charge')" />@endif</span>
            <span class="d-none d-md-inline"><i class="bi bi-cash-coin me-1"></i>Cash on Delivery &middot; bKash &middot; Nagad</span>
        </div>
    </div>

    <header class="site-header">
        <div class="container d-flex align-items-center gap-3 gap-lg-4 py-3">
            <a class="brand-mark me-lg-2" href="{{ route('home') }}">
                <span class="brand-logo"><i class="bi bi-flower1"></i></span>
                <span class="d-none d-sm-block">
                    <span class="brand-name">{{ config('app.name') }}</span>
                    <span class="brand-tagline">{{ config('store.tagline') }}</span>
                </span>
            </a>

            <form class="header-search mx-auto" role="search" action="{{ route('products.index') }}" method="GET">
                <input class="form-control" type="search" name="q" value="{{ request('q') }}" placeholder="Search mango, honey, chinigura rice…" aria-label="Search products" maxlength="100">
                <button class="btn btn-brand" type="submit" aria-label="Search"><i class="bi bi-search"></i></button>
            </form>

            <div class="d-flex align-items-center gap-3 ms-auto">
                <a class="header-icon @if (request()->routeIs('cart.*')) text-brand @endif" href="{{ route('cart.index') }}" aria-label="Cart, {{ $cartCount }} {{ Str::plural('item', $cartCount) }}" data-cart-link>
                    <i class="bi bi-bag"></i>
                    <span class="count" data-cart-badge @if ($cartCount === 0) hidden @endif>{{ $cartCount > 99 ? '99+' : $cartCount }}</span>
                    <span class="d-none d-lg-inline">Cart</span>
                </a>
                @auth
                    <div class="dropdown">
                        <button class="header-icon dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-circle"></i>
                            <span class="d-none d-lg-inline">{{ Str::before(auth()->user()->name, ' ') }}</span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><h6 class="dropdown-header">{{ auth()->user()->email }}</h6></li>
                            @if (auth()->user()->isAdmin())
                                <li><a class="dropdown-item fw-semibold text-brand" href="{{ route('admin.dashboard') }}"><i class="bi bi-speedometer2 me-2"></i>Admin panel</a></li>
                                <li><hr class="dropdown-divider"></li>
                            @endif
                            <li><a class="dropdown-item" href="{{ route('orders.index') }}"><i class="bi bi-receipt me-2"></i>My orders</a></li>
                            <li><a class="dropdown-item" href="{{ route('account.edit') }}"><i class="bi bi-person me-2"></i>My account</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item"><i class="bi bi-box-arrow-right me-2"></i>Log out</button>
                                </form>
                            </li>
                        </ul>
                    </div>
                @else
                    <a class="header-icon" href="{{ route('login') }}">
                        <i class="bi bi-person"></i><span class="d-none d-lg-inline">Log in</span>
                    </a>
                    <a class="btn btn-brand btn-sm d-none d-md-inline-block" href="{{ route('register') }}">Sign up</a>
                @endauth
            </div>
        </div>
    </header>

    <nav class="category-nav" aria-label="Categories">
        <div class="container scroll-x">
            <ul class="nav flex-nowrap">
                <li class="nav-item">
                    <a class="nav-link @if (request()->routeIs('products.index') && ! request()->filled('category')) active @endif" href="{{ route('products.index') }}">
                        <i class="bi bi-grid me-1"></i>All products
                    </a>
                </li>
                @foreach ($navCategories as $navCategory)
                    <li class="nav-item">
                        <a class="nav-link @if (request('category') === $navCategory->slug) active @endif" href="{{ route('products.index', ['category' => $navCategory->slug]) }}">{{ $navCategory->name }}</a>
                    </li>
                @endforeach
            </ul>
        </div>
    </nav>

    <main class="flex-grow-1">
        @if (session('status'))
            <div class="container mt-3">
                @php($isWarning = session('status_tone') === 'warning')
                <div @class(['alert alert-dismissible fade show border-0 shadow-sm', 'alert-warning' => $isWarning, 'alert-success' => ! $isWarning]) role="alert">
                    <i @class(['bi me-2', 'bi-exclamation-triangle-fill' => $isWarning, 'bi-check-circle-fill' => ! $isWarning])></i>{{ session('status') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            </div>
        @endif

        @if ($errors->hasAny(['product_id', 'cart', 'order']))
            <div class="container mt-3">
                <div class="alert alert-warning alert-dismissible fade show border-0 shadow-sm" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>@if (count($errors->get('cart')) > 1)
                        Some items can no longer be ordered:
                        <ul class="mb-0 mt-1">
                            @foreach ($errors->get('cart') as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    @else
                        {{ $errors->first('product_id') ?: ($errors->first('cart') ?: $errors->first('order')) }}
                    @endif
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            </div>
        @endif

        {{ $slot }}
    </main>

    <footer class="site-footer mt-5">
        <div class="container py-5">
            <div class="row g-4">
                <div class="col-lg-4">
                    <a class="brand-mark mb-3" href="{{ route('home') }}">
                        <span class="brand-logo"><i class="bi bi-flower1"></i></span>
                        <span>
                            <span class="brand-name">{{ config('app.name') }}</span>
                            <span class="brand-tagline">{{ config('store.tagline') }}</span>
                        </span>
                    </a>
                    <p class="bangla fs-6 mb-2" lang="bn">{{ config('store.tagline_bn') }}</p>
                    <p class="mb-0">Chemical-free food sourced from growers across Bangladesh and delivered to your door.</p>
                </div>

                <div class="col-6 col-lg-2">
                    <h3>Shop</h3>
                    <ul class="list-unstyled d-grid gap-2 mb-0">
                        @foreach ($navCategories as $navCategory)
                            <li><a href="{{ route('products.index', ['category' => $navCategory->slug]) }}">{{ $navCategory->name }}</a></li>
                        @endforeach
                    </ul>
                </div>

                <div class="col-6 col-lg-2">
                    <h3>Account</h3>
                    <ul class="list-unstyled d-grid gap-2 mb-0">
                        @auth
                            <li><a href="{{ route('orders.index') }}">My orders</a></li>
                            <li><a href="{{ route('account.edit') }}">My account</a></li>
                        @else
                            <li><a href="{{ route('login') }}">Log in</a></li>
                            <li><a href="{{ route('register') }}">Create account</a></li>
                        @endauth
                        <li><a href="{{ route('products.index') }}">All products</a></li>
                    </ul>
                </div>

                <div class="col-lg-4">
                    <h3>Delivery &amp; payment</h3>
                    <p class="mb-2">We deliver to all 64 districts. The delivery charge depends on your district:</p>
                    <ul class="list-unstyled small mb-3">
                        @foreach ($navDeliveryZones as $zone)
                            <li>{{ $zone->name }}: <x-money :amount="$zone->charge" /> &middot; {{ $zone->estimated_delivery }}</li>
                        @endforeach
                    </ul>
                    <div class="d-flex flex-wrap gap-2">
                        <span class="pay-chip"><i class="bi bi-cash-stack"></i> Cash on Delivery</span>
                        <span class="pay-chip bkash">bKash</span>
                        <span class="pay-chip nagad">Nagad</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="footer-bottom">
            <div class="container d-flex flex-column flex-md-row justify-content-between gap-2 py-3">
                <span>&copy; {{ now()->year }} {{ config('app.name') }}</span>
                <span>All prices in Bangladeshi Taka (৳) · <a href="{{ route('photo-credits') }}">Photo credits</a></span>
            </div>
        </div>
    </footer>

    <div class="toast-container position-fixed bottom-0 end-0 p-3">
        <div id="cart-toast" class="toast cart-toast border-0" role="status" aria-live="polite" aria-atomic="true">
            <div class="d-flex align-items-center">
                <div class="toast-body d-flex align-items-center gap-2">
                    <i class="bi" data-toast-icon></i>
                    <span data-toast-message></span>
                </div>
                <a href="{{ route('cart.index') }}" class="btn btn-sm btn-light me-2 text-nowrap" data-toast-link>View cart</a>
                <button type="button" class="btn-close btn-close-white me-2" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    <script src="{{ asset('js/cart.js') }}" defer></script>
</body>
</html>
