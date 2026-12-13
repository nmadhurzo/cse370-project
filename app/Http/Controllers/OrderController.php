<?php

namespace App\Http\Controllers;

use App\Actions\CancelOrder;
use App\Enums\OrderStatus;
use App\Http\Requests\CancelOrderRequest;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OrderController extends Controller
{
    /**
     * Tabs on the order list: key => statuses shown (null = all).
     *
     * @var array<string, list<OrderStatus>|null>
     */
    private const array TABS = [
        'all' => null,
        'active' => [OrderStatus::Pending, OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::Shipped],
        'delivered' => [OrderStatus::Delivered],
        'cancelled' => [OrderStatus::Cancelled],
    ];

    public function index(Request $request): View
    {
        $tab = array_key_exists((string) $request->query('tab'), self::TABS) ? (string) $request->query('tab') : 'all';
        $orders = $request->user()->orders();

        $counts = $request->user()->orders()
            ->toBase()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $tabCounts = collect(self::TABS)->map(fn (?array $statuses): int => $statuses === null
            ? (int) $counts->sum()
            : (int) collect($statuses)->sum(fn (OrderStatus $status): int => (int) ($counts[$status->value] ?? 0)));

        if (self::TABS[$tab] !== null) {
            $orders->whereIn('status', self::TABS[$tab]);
        }

        return view('orders.index', [
            'orders' => $orders
                ->with(['items.product.category', 'latestPayment'])
                ->latest('placed_at')
                ->latest('id')
                ->paginate(10)
                ->withQueryString(),
            'tab' => $tab,
            'tabCounts' => $tabCounts,
        ]);
    }

    public function show(Order $order): View
    {
        Gate::authorize('view', $order);

        $order->load(['items', 'statusHistories', 'payments' => fn ($query) => $query->latest('id'), 'latestPayment']);

        return view('orders.show', [
            'order' => $order,
            'cancelReasons' => CancelOrderRequest::REASONS,
        ]);
    }

    public function cancel(CancelOrderRequest $request, Order $order, CancelOrder $cancelOrder): RedirectResponse
    {
        $cancelOrder->handle($order, $request->user(), $request->validated('reason'));

        return redirect()->route('orders.show', $order)
            ->with('status', "Order {$order->order_number} has been cancelled.");
    }
}
