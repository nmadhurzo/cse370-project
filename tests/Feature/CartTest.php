<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    public function test_cart_subtotal_uses_current_product_prices(): void
    {
        $cart = Cart::factory()->create();
        CartItem::factory()->for($cart)->for(Product::factory()->state(['price' => 120.50]))->create(['quantity' => 2]);
        CartItem::factory()->for($cart)->for(Product::factory()->state(['price' => 650]))->create(['quantity' => 1]);

        $this->assertSame(891.0, $cart->load('items.product')->subtotal());
    }

    public function test_same_product_cannot_appear_twice_in_one_cart(): void
    {
        $item = CartItem::factory()->create();

        $this->expectException(QueryException::class);

        CartItem::factory()->create(['cart_id' => $item->cart_id, 'product_id' => $item->product_id]);
    }

    public function test_a_user_has_only_one_cart(): void
    {
        $cart = Cart::factory()->create();

        $this->expectException(QueryException::class);

        Cart::factory()->create(['user_id' => $cart->user_id]);
    }
}
