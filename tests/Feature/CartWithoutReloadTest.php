<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The cart script sends forms with "Accept: application/json" and reads JSON back,
 * then reloads only the cart section of the page.
 */
class CartWithoutReloadTest extends TestCase
{
    use RefreshDatabase;

    public function test_adding_returns_the_message_and_new_cart_size(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->withStock(10)->create(['name' => 'Himsagar Mango']);
        CartItem::factory()->for(Cart::factory()->for($user))->for(Product::factory()->withStock())->create(['quantity' => 2]);

        $this->actingAs($user)
            ->postJson(route('cart.items.store'), ['product_id' => $product->id, 'quantity' => 3])
            ->assertOk()
            ->assertExactJson(['message' => 'Added Himsagar Mango to your cart.', 'cart_count' => 5]);

        $this->assertSame(3, $user->cart->items()->firstWhere('product_id', $product->id)->quantity);
    }

    public function test_script_requests_do_not_leave_a_flash_message_behind(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->withStock()->create();

        $this->actingAs($user)
            ->postJson(route('cart.items.store'), ['product_id' => $product->id])
            ->assertSessionMissing('status');
    }

    public function test_adding_an_out_of_stock_product_returns_a_validation_error(): void
    {
        $product = Product::factory()->withStock(0)->create(['name' => 'Bombai Litchi']);

        $this->actingAs(User::factory()->create())
            ->postJson(route('cart.items.store'), ['product_id' => $product->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['product_id' => 'Bombai Litchi is out of stock.']);
    }

    public function test_guest_gets_unauthorized_so_the_script_can_fall_back_to_login(): void
    {
        $product = Product::factory()->withStock()->create();

        $this->postJson(route('cart.items.store'), ['product_id' => $product->id])->assertUnauthorized();
    }

    public function test_changing_quantity_returns_the_new_cart_size(): void
    {
        $user = User::factory()->create();
        $item = CartItem::factory()->for(Cart::factory()->for($user))->for(Product::factory()->withStock(10))->create(['quantity' => 1]);

        $this->actingAs($user)
            ->patchJson(route('cart.items.update', $item), ['quantity' => 4])
            ->assertOk()
            ->assertExactJson(['message' => 'Cart updated.', 'cart_count' => 4]);
    }

    public function test_changing_quantity_of_a_sold_out_item_returns_a_validation_error(): void
    {
        $user = User::factory()->create();
        $item = CartItem::factory()->for(Cart::factory()->for($user))->for(Product::factory()->withStock(0)->state(['name' => 'Ghee']))->create();

        $this->actingAs($user)
            ->patchJson(route('cart.items.update', $item), ['quantity' => 2])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['cart' => 'Ghee is out of stock. Please remove it.']);
    }

    public function test_removing_returns_the_new_cart_size(): void
    {
        $user = User::factory()->create();
        $cart = Cart::factory()->for($user)->create();
        $item = CartItem::factory()->for($cart)->for(Product::factory()->withStock())->create(['quantity' => 2]);
        CartItem::factory()->for($cart)->for(Product::factory()->withStock())->create(['quantity' => 3]);

        $this->actingAs($user)
            ->deleteJson(route('cart.items.destroy', $item))
            ->assertOk()
            ->assertExactJson(['message' => 'Item removed from your cart.', 'cart_count' => 3]);
    }

    public function test_another_customers_item_is_still_forbidden(): void
    {
        $item = CartItem::factory()->for(Cart::factory())->for(Product::factory()->withStock())->create();

        $this->actingAs(User::factory()->create())
            ->deleteJson(route('cart.items.destroy', $item))
            ->assertForbidden();

        $this->assertModelExists($item);
    }

    public function test_cart_section_can_be_fetched_without_the_page_layout(): void
    {
        $user = User::factory()->create();
        CartItem::factory()->for(Cart::factory()->for($user))->for(Product::factory()->withStock()->state(['name' => 'Khalisha Honey']))->create();

        $response = $this->actingAs($user)->get(route('cart.index'), ['X-Cart-Fragment' => 'cart-content']);

        $response->assertOk()
            ->assertSee('Khalisha Honey')
            ->assertSee('Order summary')
            ->assertDontSee('<html', false)
            ->assertDontSee('site-header', false);
    }

    public function test_cart_page_without_the_header_still_renders_the_full_layout(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('cart.index'))
            ->assertSee('<html', false)
            ->assertSee('id="cart-content"', false);
    }
}
