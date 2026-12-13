<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddToCartRequest;
use App\Http\Requests\UpdateCartItemRequest;
use App\Models\CartItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class CartItemController extends Controller
{
    public function store(AddToCartRequest $request): JsonResponse|RedirectResponse
    {
        $product = $request->product();
        $cart = $request->user()->cart()->firstOrCreate();

        $previousQuantity = (int) $cart->items()->where('product_id', $product->id)->value('quantity');
        $item = $cart->addProduct($product, $request->integer('quantity'));
        $added = $item->quantity - $previousQuantity;

        $message = match (true) {
            $added === 0 => "You already have the most of {$product->name} we can sell you ({$item->quantity}).",
            $added < $request->integer('quantity') => "Only {$added} more {$product->name} available, so we added {$added}.",
            default => "Added {$product->name} to your cart.",
        };

        return $this->respond($request, $message);
    }

    public function update(UpdateCartItemRequest $request, CartItem $cartItem): JsonResponse|RedirectResponse
    {
        $cartItem->load('product.inventory');
        $maxQuantity = $cartItem->maxQuantity();

        if ($maxQuantity === 0) {
            throw ValidationException::withMessages(['cart' => "{$cartItem->product->name} is out of stock. Please remove it."]);
        }

        $quantity = min($request->integer('quantity'), $maxQuantity);
        $cartItem->update(['quantity' => $quantity]);

        return $this->respond($request, $quantity < $request->integer('quantity')
            ? "Only {$maxQuantity} {$cartItem->product->name} available."
            : 'Cart updated.');
    }

    public function destroy(Request $request, CartItem $cartItem): JsonResponse|RedirectResponse
    {
        Gate::authorize('delete', $cartItem);

        $cartItem->delete();

        return $this->respond($request, 'Item removed from your cart.');
    }

    /**
     * Script requests (no page reload) get the message and new cart size as JSON;
     * plain form posts go back to the page they came from with a flash message.
     */
    private function respond(Request $request, string $message): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'cart_count' => $request->user()->cartItemCount(),
            ]);
        }

        return back()->with('status', $message);
    }
}
