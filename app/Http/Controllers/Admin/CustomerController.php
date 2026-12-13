<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Read-only view of customers. "Spent" counts orders that were not cancelled.
 */
class CustomerController extends Controller
{
    /**
     * @var array<string, string>
     */
    public const array SORTS = [
        'newest' => 'Newest',
        'spent' => 'Most spent',
        'orders' => 'Most orders',
        'name' => 'Name',
    ];

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $sort = array_key_exists((string) $request->query('sort'), self::SORTS) ? (string) $request->query('sort') : 'newest';
        $countsAsSale = fn (Builder $order) => $order->where('status', '!=', OrderStatus::Cancelled);

        $customers = User::query()
            ->customers()
            ->withCount(['orders' => $countsAsSale])
            ->withSum(['orders as spent' => $countsAsSale], 'total')
            ->withMax('orders as last_order_at', 'placed_at')
            ->with('defaultAddress.district')
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")))
            ->when($sort === 'newest', fn (Builder $query) => $query->latest())
            ->when($sort === 'spent', fn (Builder $query) => $query->orderByDesc('spent'))
            ->when($sort === 'orders', fn (Builder $query) => $query->orderByDesc('orders_count'))
            ->when($sort === 'name', fn (Builder $query) => $query->orderBy('name'))
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.customers.index', [
            'customers' => $customers,
            'filters' => ['q' => $search, 'sort' => $sort],
            'sorts' => self::SORTS,
        ]);
    }

    public function show(User $customer): View
    {
        abort_if($customer->isAdmin(), 404);

        $customer->load(['addresses.district.deliveryZone']);
        $orders = $customer->orders()->with('latestPayment')->withSum('items as item_count', 'quantity')->latest('placed_at')->paginate(10);
        $sales = $customer->orders()->countingAsSales();

        return view('admin.customers.show', [
            'customer' => $customer,
            'orders' => $orders,
            'stats' => [
                'orders' => (clone $sales)->count(),
                'spent' => (float) (clone $sales)->sum('total'),
                'cancelled' => $customer->orders()->where('status', OrderStatus::Cancelled)->count(),
                'first_order' => $customer->orders()->min('placed_at'),
            ],
        ]);
    }
}
