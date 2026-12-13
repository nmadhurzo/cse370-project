@php
    $change = function (float $now, float $before): ?array {
        if ($before == 0.0) {
            return null;
        }
        $percent = ($now - $before) / $before * 100;

        return ['percent' => abs(round($percent)), 'up' => $percent >= 0];
    };
    $tiles = [
        ['label' => 'Sales', 'value' => $current['sales'], 'money' => true, 'change' => $change($current['sales'], $previous['sales']), 'hint' => 'Excludes cancelled orders'],
        ['label' => 'Orders', 'value' => $current['orders'], 'money' => false, 'change' => $change($current['orders'], $previous['orders']), 'hint' => $current['cancelled'].' cancelled'],
        ['label' => 'Average order', 'value' => $current['average'], 'money' => true, 'change' => $change($current['average'], $previous['average']), 'hint' => 'Including delivery'],
        ['label' => 'New customers', 'value' => $current['customers'], 'money' => false, 'change' => $change($current['customers'], $previous['customers']), 'hint' => 'Accounts created'],
    ];

    // Chart geometry (SVG units).
    $chartWidth = 720;
    $chartHeight = 240;
    $plotLeft = 48;
    $plotTop = 12;
    $plotBottom = 210;
    $plotWidth = $chartWidth - $plotLeft - 8;
    $plotHeight = $plotBottom - $plotTop;
    $maxSales = max(1, $dailySales->max('sales'));
    $magnitude = 10 ** max(0, floor(log10($maxSales)));
    $niceMax = collect([1, 2, 2.5, 5, 10])->map(fn ($step) => $step * $magnitude)->first(fn ($value) => $value >= $maxSales) ?? $maxSales;
    $ticks = collect(range(0, 4))->map(fn ($i) => $niceMax / 4 * $i);
    $slot = $plotWidth / $dailySales->count();
    $gap = 2;
    $barWidth = max(2, $slot - $gap);
    $labelEvery = (int) ceil($dailySales->count() / 8);
    $compact = fn (float $amount): string => $amount >= 1000 ? '৳'.rtrim(rtrim(number_format($amount / 1000, 1), '0'), '.').'k' : '৳'.number_format($amount);

    $paymentColors = ['cod' => '#2a6fb0', 'bkash' => '#d6106a', 'nagad' => '#e8681c'];
    $paymentTotal = max(1, $paymentSplit->sum('sales'));
    $topRevenue = max(1, (float) ($topProducts->max('revenue') ?? 1));
@endphp

<x-layouts.admin title="Dashboard">
    <x-slot:actions>
        <nav class="btn-group btn-group-sm" aria-label="Date range">
            @foreach ($ranges as $range)
                <a href="{{ route('admin.dashboard', ['range' => $range]) }}" @class(['btn', 'btn-brand' => $days === $range, 'btn-outline-brand' => $days !== $range]) @if ($days === $range) aria-current="true" @endif>{{ $range }} days</a>
            @endforeach
        </nav>
    </x-slot:actions>

    <p class="text-body-secondary small mb-3">
        {{ $start->format('j M Y') }} – {{ $end->format('j M Y') }}, compared with the {{ $days }} days before.
    </p>

    @if ($pendingCount > 0 || $toShipCount > 0)
        <div class="admin-attention mb-3">
            @if ($pendingCount > 0)
                <a href="{{ route('admin.orders.index', ['status' => 'pending']) }}"><i class="bi bi-hourglass-split"></i> <strong>{{ $pendingCount }}</strong> pending {{ Str::plural('order', $pendingCount) }} to review</a>
            @endif
            @if ($toShipCount > 0)
                <a href="{{ route('admin.orders.index', ['status' => 'confirmed']) }}"><i class="bi bi-box-seam"></i> <strong>{{ $toShipCount }}</strong> to pack and ship</a>
            @endif
        </div>
    @endif

    <div class="row g-3 mb-3">
        @foreach ($tiles as $tile)
            <div class="col-6 col-xl-3">
                <div class="admin-card stat-tile h-100">
                    <span class="stat-label">{{ $tile['label'] }}</span>
                    <span class="stat-value">
                        @if ($tile['money'])
                            <x-money :amount="round($tile['value'])" />
                        @else
                            {{ number_format($tile['value']) }}
                        @endif
                    </span>
                    <span class="stat-meta">
                        @if ($tile['change'])
                            <span class="stat-change">
                                <i class="bi {{ $tile['change']['up'] ? 'bi-arrow-up-right' : 'bi-arrow-down-right' }}"></i>
                                {{ $tile['change']['up'] ? 'Up' : 'Down' }} {{ $tile['change']['percent'] }}%
                            </span>
                        @else
                            <span class="stat-change">Nothing to compare</span>
                        @endif
                        <span class="text-body-secondary">&middot; {{ $tile['hint'] }}</span>
                    </span>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-3 mb-3">
        <div class="col-xl-8">
            <section class="admin-card h-100">
                <div class="d-flex justify-content-between align-items-baseline mb-2">
                    <h2 class="admin-card-title mb-0">Daily sales</h2>
                    <small class="text-body-secondary">৳ per day</small>
                </div>
                <div class="sales-chart" data-chart>
                    <div class="chart-scroll">
                    <svg viewBox="0 0 {{ $chartWidth }} {{ $chartHeight }}" role="img" aria-label="Bar chart of daily sales for the last {{ $days }} days. Highest day {{ $compact($dailySales->max('sales')) }}.">
                        @foreach ($ticks as $tick)
                            @php
                                $y = $plotBottom - ($tick / $niceMax) * $plotHeight;
                            @endphp
                            <line x1="{{ $plotLeft }}" x2="{{ $chartWidth - 8 }}" y1="{{ $y }}" y2="{{ $y }}" class="{{ $loop->first ? 'chart-baseline' : 'chart-grid' }}" />
                            <text x="{{ $plotLeft - 8 }}" y="{{ $y + 4 }}" text-anchor="end" class="chart-axis">{{ $compact($tick) }}</text>
                        @endforeach

                        @foreach ($dailySales as $day)
                            @php
                                $x = $plotLeft + $loop->index * $slot + $gap / 2;
                                $height = $day['sales'] / $niceMax * $plotHeight;
                                $radius = min(4, $barWidth / 2, $height);
                                $top = $plotBottom - $height;
                            @endphp
                            <g class="chart-bar" data-label="{{ $day['date']->format('D, j M') }}" data-value="৳{{ number_format($day['sales']) }}" data-orders="{{ $day['orders'] }} {{ Str::plural('order', $day['orders']) }}">
                                <rect x="{{ $plotLeft + $loop->index * $slot }}" y="{{ $plotTop }}" width="{{ $slot }}" height="{{ $plotHeight }}" class="chart-hit" />
                                @if ($height > 0)
                                    <path class="chart-mark" d="M{{ $x }},{{ $plotBottom }} V{{ $top + $radius }} Q{{ $x }},{{ $top }} {{ $x + $radius }},{{ $top }} H{{ $x + $barWidth - $radius }} Q{{ $x + $barWidth }},{{ $top }} {{ $x + $barWidth }},{{ $top + $radius }} V{{ $plotBottom }} Z" />
                                @endif
                            </g>
                            @if ($loop->index % $labelEvery === 0)
                                <text x="{{ $x + $barWidth / 2 }}" y="{{ $plotBottom + 18 }}" text-anchor="middle" class="chart-axis">{{ $day['date']->format('j M') }}</text>
                            @endif
                        @endforeach
                    </svg>
                    </div>
                    <div class="chart-tooltip" role="status" hidden></div>
                </div>
                <details class="mt-2 small">
                    <summary class="text-body-secondary">Show as table</summary>
                    <div class="table-responsive mt-2" style="max-height: 240px">
                        <table class="table table-sm mb-0">
                            <thead><tr><th scope="col">Date</th><th scope="col" class="text-end">Orders</th><th scope="col" class="text-end">Sales</th></tr></thead>
                            <tbody>
                                @foreach ($dailySales->reverse() as $day)
                                    <tr><td>{{ $day['date']->format('D, j M Y') }}</td><td class="text-end">{{ $day['orders'] }}</td><td class="text-end"><x-money :amount="$day['sales']" /></td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </details>
            </section>
        </div>

        <div class="col-xl-4">
            <section class="admin-card mb-3">
                <h2 class="admin-card-title">Sales by payment method</h2>
                @if ($paymentSplit->sum('sales') > 0)
                    <div class="split-bar mb-3" role="img" aria-label="{{ $paymentSplit->map(fn ($row) => $row['method']->label().' '.round($row['sales'] / $paymentTotal * 100).'%')->implode(', ') }}">
                        @foreach ($paymentSplit->where('sales', '>', 0) as $row)
                            <span style="width: {{ $row['sales'] / $paymentTotal * 100 }}%; background: {{ $paymentColors[$row['method']->value] }}" title="{{ $row['method']->label() }}: ৳{{ number_format($row['sales']) }}"></span>
                        @endforeach
                    </div>
                @endif
                <ul class="list-unstyled legend-list mb-0">
                    @foreach ($paymentSplit as $row)
                        <li>
                            <span class="legend-swatch" style="background: {{ $paymentColors[$row['method']->value] }}"></span>
                            <span class="flex-grow-1">{{ $row['method']->label() }} <small class="text-body-secondary">&middot; {{ $row['orders'] }} {{ Str::plural('order', $row['orders']) }}</small></span>
                            <span class="fw-semibold"><x-money :amount="round($row['sales'])" /></span>
                            <small class="text-body-secondary legend-share">{{ round($row['sales'] / $paymentTotal * 100) }}%</small>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section class="admin-card">
                <h2 class="admin-card-title">Orders by status</h2>
                <ul class="list-unstyled legend-list mb-0">
                    @foreach (App\Enums\OrderStatus::cases() as $status)
                        <li>
                            <x-status-badge :status="$status" />
                            <span class="flex-grow-1"></span>
                            <a href="{{ route('admin.orders.index', ['status' => $status->value]) }}" class="fw-semibold text-decoration-none">{{ $statusCounts[$status->value] ?? 0 }}</a>
                        </li>
                    @endforeach
                </ul>
                <small class="text-body-secondary d-block mt-2">Orders placed in this period, by their status today.</small>
            </section>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-6 col-xl-4">
            <section class="admin-card h-100">
                <h2 class="admin-card-title">Top products</h2>
                @forelse ($topProducts as $product)
                    <div class="top-product">
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="fw-semibold text-truncate me-2">{{ $product->product_name }}</span>
                            <span class="text-nowrap"><x-money :amount="round($product->revenue)" /> <span class="text-body-secondary">&middot; {{ $product->units }} sold</span></span>
                        </div>
                        <div class="top-product-track"><span style="width: {{ $product->revenue / $topRevenue * 100 }}%"></span></div>
                    </div>
                @empty
                    <p class="text-body-secondary small mb-0">No sales in this period.</p>
                @endforelse
            </section>
        </div>

        <div class="col-lg-6 col-xl-4">
            <section class="admin-card h-100">
                <h2 class="admin-card-title">Low stock</h2>
                @forelse ($lowStock as $inventory)
                    <div class="d-flex justify-content-between align-items-center py-2 @if (! $loop->last) border-bottom @endif">
                        <span class="small fw-semibold">{{ $inventory->product->name }}</span>
                        <span @class(['status-badge', 'tone-danger' => $inventory->quantity === 0, 'tone-warning' => $inventory->quantity > 0])>
                            <i class="bi {{ $inventory->quantity === 0 ? 'bi-x-octagon' : 'bi-exclamation-triangle' }} me-1"></i>{{ $inventory->quantity === 0 ? 'Out of stock' : $inventory->quantity.' left' }}
                        </span>
                    </div>
                @empty
                    <p class="text-body-secondary small mb-0"><i class="bi bi-check-circle text-brand me-1"></i>Everything is well stocked.</p>
                @endforelse
            </section>
        </div>

        <div class="col-xl-4">
            <section class="admin-card h-100">
                <div class="d-flex justify-content-between align-items-baseline">
                    <h2 class="admin-card-title">Recent orders</h2>
                    <a href="{{ route('admin.orders.index') }}" class="small text-decoration-none">View all</a>
                </div>
                @forelse ($recentOrders as $order)
                    <a href="{{ route('admin.orders.show', $order) }}" class="recent-order @if (! $loop->last) border-bottom @endif">
                        <span class="flex-grow-1 min-w-0">
                            <span class="d-block small fw-semibold">{{ $order->order_number }}</span>
                            <small class="text-body-secondary text-truncate d-block">{{ $order->shipping_name }} &middot; {{ $order->placed_at->diffForHumans() }}</small>
                        </span>
                        <span class="text-end">
                            <x-money :amount="$order->total" class="d-block small fw-semibold" />
                            <x-status-badge :status="$order->status" />
                        </span>
                    </a>
                @empty
                    <p class="text-body-secondary small mb-0">No orders yet.</p>
                @endforelse
            </section>
        </div>
    </div>

    <script>
        document.querySelectorAll('[data-chart]').forEach((chart) => {
            const tooltip = chart.querySelector('.chart-tooltip');
            chart.querySelectorAll('.chart-bar').forEach((bar) => {
                const show = () => {
                    tooltip.innerHTML = `<strong>${bar.dataset.label}</strong><br>${bar.dataset.value} &middot; ${bar.dataset.orders}`;
                    tooltip.hidden = false;
                    const chartBox = chart.getBoundingClientRect();
                    const barBox = bar.getBoundingClientRect();
                    const left = Math.min(Math.max(barBox.left - chartBox.left + barBox.width / 2, 70), chartBox.width - 70);
                    tooltip.style.left = `${left}px`;
                    chart.querySelectorAll('.chart-bar.is-active').forEach((other) => other.classList.remove('is-active'));
                    bar.classList.add('is-active');
                };
                bar.addEventListener('mouseenter', show);
                bar.addEventListener('click', show);
            });
            chart.addEventListener('mouseleave', () => {
                tooltip.hidden = true;
                chart.querySelectorAll('.chart-bar.is-active').forEach((bar) => bar.classList.remove('is-active'));
            });
        });
    </script>
</x-layouts.admin>
