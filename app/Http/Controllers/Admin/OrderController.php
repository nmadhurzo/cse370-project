<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $status = OrderStatus::tryFrom((string) $request->query('status'));
        $method = PaymentMethod::tryFrom((string) $request->query('method'));
        $search = trim((string) $request->query('q'));

        // Search and payment filters apply to the status tab counts too.
        $filtered = fn (): Builder => Order::query()
            ->when($method, fn (Builder $query) => $query->whereHas('latestPayment', fn (Builder $payment) => $payment->where('method', $method)))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('order_number', 'like', "%{$search}%")
                        ->orWhere('shipping_name', 'like', "%{$search}%")
                        ->orWhere('shipping_phone', 'like', "%{$search}%")
                        ->orWhereHas('user', fn (Builder $user) => $user->where('email', 'like', "%{$search}%"));
                });
            });

        $orders = $filtered()
            ->with(['user', 'latestPayment'])
            ->withSum('items as item_count', 'quantity')
            ->when($status, fn (Builder $query) => $query->where('status', $status))
            ->latest('placed_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'statusCounts' => $filtered()->toBase()->selectRaw('status, count(*) as aggregate')->groupBy('status')->pluck('aggregate', 'status'),
            'filters' => ['status' => $status, 'method' => $method, 'q' => $search],
        ]);
    }

    public function show(Order $order): View
    {
        $order->load([
            'user' => fn ($query) => $query->withCount('orders'),
            'items.product',
            'payments' => fn ($query) => $query->latest('id'),
            'latestPayment',
            'statusHistories.changedBy',
            'invoice',
        ]);

        return view('admin.orders.show', ['order' => $order]);
    }
}
