@props(['title' => null, 'heading' => null])

@php
    $links = [
        ['route' => 'admin.dashboard', 'match' => 'admin.dashboard', 'icon' => 'bi-speedometer2', 'label' => 'Dashboard'],
        ['route' => 'admin.orders.index', 'match' => 'admin.orders.*', 'icon' => 'bi-receipt', 'label' => 'Orders', 'badge' => $pendingOrderCount ?? 0],
        ['route' => 'admin.products.index', 'match' => 'admin.products.*', 'icon' => 'bi-basket', 'label' => 'Products'],
        ['route' => 'admin.customers.index', 'match' => 'admin.customers.*', 'icon' => 'bi-people', 'label' => 'Customers'],
        ['route' => 'admin.vat-rates.edit', 'match' => 'admin.vat-rates.*', 'icon' => 'bi-percent', 'label' => 'VAT rates'],
    ];
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title ? $title.' · ' : '' }}Admin · {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600&family=Inter:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" crossorigin="anonymous">
    <link rel="stylesheet" href="{{ asset('css/store.css') }}">
</head>
<body class="admin-body">
    <div class="admin-shell">
        <aside class="admin-sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="admin-nav" aria-labelledby="admin-nav-title">
            <div class="admin-brand">
                <span class="brand-mark"><i class="bi bi-flower1"></i></span>
                <div>
                    <strong id="admin-nav-title">{{ config('app.name') }}</strong>
                    <small>Admin panel</small>
                </div>
                <button type="button" class="btn-close btn-close-white ms-auto d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#admin-nav" aria-label="Close menu"></button>
            </div>
            <nav class="admin-nav" aria-label="Admin">
                @foreach ($links as $link)
                    <a href="{{ route($link['route']) }}" @class(['is-active' => request()->routeIs($link['match'])]) @if (request()->routeIs($link['match'])) aria-current="page" @endif>
                        <i class="bi {{ $link['icon'] }}"></i> {{ $link['label'] }}
                        @if (($link['badge'] ?? 0) > 0)
                            <span class="admin-nav-badge" title="Pending orders">{{ $link['badge'] }}</span>
                        @endif
                    </a>
                @endforeach
            </nav>
            <div class="admin-sidebar-foot">
                <a href="{{ route('home') }}"><i class="bi bi-shop"></i> View store</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"><i class="bi bi-box-arrow-right"></i> Log out</button>
                </form>
            </div>
        </aside>

        <div class="admin-main">
            <header class="admin-topbar">
                <button class="btn btn-light d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#admin-nav" aria-controls="admin-nav" aria-label="Open menu">
                    <i class="bi bi-list"></i>
                </button>
                <h1 class="admin-title">{{ $heading ?? $title }}</h1>
                <div class="ms-auto d-flex align-items-center gap-2">
                    {{ $actions ?? '' }}
                    <span class="admin-user d-none d-sm-inline-flex"><i class="bi bi-person-circle"></i> {{ auth()->user()->name }}</span>
                </div>
            </header>

            <main class="admin-content">
                @if (session('status'))
                    <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert">
                        <i class="bi bi-check-circle-fill me-2"></i>{{ session('status') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif
                @if ($errors->hasAny(['order', 'product']))
                    <div class="alert alert-warning border-0 shadow-sm" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ $errors->first('order') ?: $errors->first('product') }}
                    </div>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
</body>
</html>
