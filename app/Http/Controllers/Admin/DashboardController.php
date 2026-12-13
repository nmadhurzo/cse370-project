<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Sales overview. "Sales" means the value of orders placed in the period
 * that were not cancelled (cash-on-delivery orders count when placed).
 */
class DashboardController extends Controller
{
    /**
     * @var list<int>
     */
    public const array RANGES = [7, 30, 90];

    public function __invoke(Request $request): View
    {
        $days = in_array($request->integer('range'), self::RANGES, true) ? $request->integer('range') : 30;
        $end = CarbonImmutable::now()->endOfDay();
        $start = $end->subDays($days - 1)->startOfDay();
        $previousStart = $start->subDays($days);
        $previousEnd = $start->subSecond();

        $current = $this->totals($start, $end);
        $previous = $this->totals($previousStart, $previousEnd);

        return view('admin.dashboard', [
            'days' => $days,
            'ranges' => self::RANGES,
            'start' => $start,
            'end' => $end,
            'current' => $current,
            'previous' => $previous,
            'dailySales' => $this->dailySales($start, $days),
            'statusCounts' => $this->placedBetween($start, $end)
                ->toBase()
                ->selectRaw('status, count(*) as aggregate')
                ->groupBy('status')
                ->pluck('aggregate', 'status'),
            'paymentSplit' => $this->paymentSplit($start, $end),
            'topProducts' => $this->topProducts($start, $end),
            'lowStock' => Inventory::query()->lowStock()->with('product')->orderBy('quantity')->limit(6)->get(),
            'recentOrders' => Order::query()->with('latestPayment')->latest('placed_at')->latest('id')->limit(6)->get(),
            'pendingCount' => Order::query()->where('status', OrderStatus::Pending)->count(),
            'toShipCount' => Order::query()->whereIn('status', [OrderStatus::Confirmed, OrderStatus::Processing])->count(),
        ]);
    }

    /**
     * @return Builder<Order>
     */
    private function placedBetween(CarbonImmutable $from, CarbonImmutable $to): Builder
    {
        return Order::query()->whereBetween('placed_at', [$from, $to]);
    }

    /**
     * @return array{sales: float, orders: int, average: float, cancelled: int, customers: int}
     */
    private function totals(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $sales = $this->placedBetween($from, $to)
            ->countingAsSales()
            ->toBase()
            ->selectRaw('coalesce(sum(total), 0) as sales, count(*) as orders')
            ->first();

        return [
            'sales' => (float) $sales->sales,
            'orders' => (int) $sales->orders,
            'average' => $sales->orders > 0 ? (float) $sales->sales / $sales->orders : 0.0,
            'cancelled' => $this->placedBetween($from, $to)->where('status', OrderStatus::Cancelled)->count(),
            'customers' => User::query()->customers()->whereBetween('created_at', [$from, $to])->count(),
        ];
    }

    /**
     * One entry per day, including days without sales.
     *
     * @return Collection<int, array{date: CarbonImmutable, sales: float, orders: int}>
     */
    private function dailySales(CarbonImmutable $start, int $days): Collection
    {
        $rows = $this->placedBetween($start, $start->addDays($days - 1)->endOfDay())
            ->countingAsSales()
            ->toBase()
            ->selectRaw('date(placed_at) as day, sum(total) as sales, count(*) as orders')
            ->groupBy('day')
            ->get()
            ->keyBy('day');

        return collect(range(0, $days - 1))->map(function (int $offset) use ($start, $rows): array {
            $date = $start->addDays($offset);
            $row = $rows->get($date->toDateString());

            return [
                'date' => $date,
                'sales' => (float) ($row->sales ?? 0),
                'orders' => (int) ($row->orders ?? 0),
            ];
        });
    }

    /**
     * Sales by payment method, in a fixed order so each method keeps its colour.
     *
     * @return Collection<int, array{method: PaymentMethod, sales: float, orders: int}>
     */
    private function paymentSplit(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        $rows = DB::table('payments')
            ->join('orders', 'orders.id', '=', 'payments.order_id')
            ->whereBetween('orders.placed_at', [$from, $to])
            ->where('orders.status', '!=', OrderStatus::Cancelled->value)
            ->whereNotIn('payments.status', [PaymentStatus::Failed->value, PaymentStatus::Cancelled->value])
            ->selectRaw('payments.method, sum(orders.total) as sales, count(*) as orders')
            ->groupBy('payments.method')
            ->get()
            ->keyBy('method');

        return collect(PaymentMethod::cases())->map(fn (PaymentMethod $method): array => [
            'method' => $method,
            'sales' => (float) ($rows->get($method->value)->sales ?? 0),
            'orders' => (int) ($rows->get($method->value)->orders ?? 0),
        ]);
    }

    /**
     * @return Collection<int, object{product_name: string, units: int, revenue: float}>
     */
    private function topProducts(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereBetween('orders.placed_at', [$from, $to])
            ->where('orders.status', '!=', OrderStatus::Cancelled->value)
            ->selectRaw('order_items.product_name, sum(order_items.quantity) as units, sum(order_items.quantity * order_items.unit_price) as revenue')
            ->groupBy('order_items.product_name')
            ->orderByDesc('revenue')
            ->limit(5)
            ->get();
    }
}
