<?php

namespace App\Http\Controllers;

use App\Models\DeliveryZone;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(Request $request): View|string
    {
        $user = $request->user();

        $cart = $user->cart()->firstOrCreate();
        $cart->load(['items' => fn ($query) => $query->oldest('id'), 'items.product.category', 'items.product.inventory']);

        $defaultAddress = $user->defaultAddress()->with('district.deliveryZone')->first();

        $view = view('cart.index', [
            'cart' => $cart,
            'subtotal' => $cart->subtotal(),
            'vatTotal' => $cart->vatTotal(),
            'defaultAddress' => $defaultAddress,
            'deliveryCharge' => $defaultAddress?->district->deliveryZone->charge,
            'cheapestDeliveryCharge' => DeliveryZone::query()->where('is_active', true)->min('charge'),
            'suggestion' => Product::visibleInStore()
                ->featured()
                ->whereNotIn('id', $cart->items->pluck('product_id'))
                ->whereHas('inventory', fn (Builder $inventory) => $inventory->where('quantity', '>', 0))
                ->with(['category', 'inventory'])
                ->inRandomOrder()
                ->first(),
        ]);

        // The cart script asks for just the cart section to swap in after a change.
        return $request->header('X-Cart-Fragment') === 'cart-content'
            ? $view->fragment('cart-content')
            : $view;
    }
}
