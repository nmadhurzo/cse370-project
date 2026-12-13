<?php

namespace App\Http\Controllers\Admin;

use App\Actions\UpdateOrderStatus;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateOrderStatusRequest;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;

class OrderStatusController extends Controller
{
    public function store(UpdateOrderStatusRequest $request, Order $order, UpdateOrderStatus $updateOrderStatus): RedirectResponse
    {
        $status = $request->enum('status', OrderStatus::class);

        $updateOrderStatus->handle($order, $status, $request->user(), $request->validated('note'));

        return redirect()->route('admin.orders.show', $order)
            ->with('status', "Order {$order->order_number} is now {$status->label()}.");
    }
}
