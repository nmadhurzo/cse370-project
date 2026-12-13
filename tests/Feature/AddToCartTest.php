<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AddToCartTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_sent_to_login_and_returned_to_the_product_afterwards(): void
    {
        $product = Product::factory()->withStock()->create();
        $user = User::factory()->create();

        $this->from(route('products.show', $product))
            ->post(route('cart.items.store'), ['product_id' => $product->id])
            ->assertRedirect(route('login'));

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('products.show', $product));
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_adding_a_product_creates_the_cart_and_item(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->withStock(10)->create(['name' => 'Himsagar Mango']);

        $this->actingAs($user)
            ->from(route('products.index'))
            ->post(route('cart.items.store'), ['product_id' => $product->id, 'quantity' => 2])
            ->assertRedirect(route('products.index'))
            ->assertSessionHas('status', 'Added Himsagar Mango to your cart.');

        $this->assertSame(2, $user->cart->items()->firstWhere('product_id', $product->id)->quantity);
    }

    public function test_quantity_defaults_to_one(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->withStock()->create();

        $this->actingAs($user)->post(route('cart.items.store'), ['product_id' => $product->id]);

        $this->assertSame(1, $user->cart->items->first()->quantity);
    }

    public function test_adding_the_same_product_again_increases_the_quantity(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->withStock(10)->create();

        $this->actingAs($user)->post(route('cart.items.store'), ['product_id' => $product->id, 'quantity' => 2]);
        $this->actingAs($user)->post(route('cart.items.store'), ['product_id' => $product->id, 'quantity' => 3]);

        $this->assertSame(1, $user->cart->items()->count());
        $this->assertSame(5, $user->cart->items->first()->quantity);
    }

    public function test_quantity_is_capped_at_available_stock(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->withStock(4)->create(['name' => 'Khejur Gur']);
        Cart::factory()->for($user)->has(CartItem::factory()->for($product)->state(['quantity' => 3]), 'items')->create();

        $this->actingAs($user)
            ->post(route('cart.items.store'), ['product_id' => $product->id, 'quantity' => 5])
            ->assertSessionHas('status', 'Only 1 more Khejur Gur available, so we added 1.');

        $this->assertSame(4, $user->cart->items->first()->quantity);
    }

    public function test_adding_more_when_already_at_stock_limit_adds_nothing(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->withStock(2)->create(['name' => 'Ghee']);
        Cart::factory()->for($user)->has(CartItem::factory()->for($product)->state(['quantity' => 2]), 'items')->create();

        $this->actingAs($user)
            ->post(route('cart.items.store'), ['product_id' => $product->id])
            ->assertSessionHas('status', 'You already have the most of Ghee we can sell you (2).');

        $this->assertSame(2, $user->cart->items->first()->quantity);
    }

    public function test_out_of_stock_and_hidden_products_cannot_be_added(): void
    {
        $user = User::factory()->create();
        $soldOut = Product::factory()->withStock(0)->create(['name' => 'Sold Out Litchi']);
        $inactive = Product::factory()->inactive()->withStock()->create();
        $hiddenCategory = Product::factory()->for(Category::factory()->inactive())->withStock()->create();

        $this->actingAs($user)
            ->post(route('cart.items.store'), ['product_id' => $soldOut->id])
            ->assertSessionHasErrors(['product_id' => 'Sold Out Litchi is out of stock.']);
        $this->actingAs($user)
            ->post(route('cart.items.store'), ['product_id' => $inactive->id])
            ->assertSessionHasErrors(['product_id' => 'This product is no longer available.']);
        $this->actingAs($user)
            ->post(route('cart.items.store'), ['product_id' => $hiddenCategory->id])
            ->assertSessionHasErrors('product_id');
        $this->actingAs($user)
            ->post(route('cart.items.store'), ['product_id' => 999999])
            ->assertSessionHasErrors('product_id');

        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_quantity_must_be_between_one_and_the_item_limit(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->withStock(500)->create();

        $this->actingAs($user)
            ->post(route('cart.items.store'), ['product_id' => $product->id, 'quantity' => 0])
            ->assertSessionHasErrors('quantity');
        $this->actingAs($user)
            ->post(route('cart.items.store'), ['product_id' => $product->id, 'quantity' => CartItem::MAX_QUANTITY + 1])
            ->assertSessionHasErrors('quantity');
    }

    public function test_header_shows_the_number_of_units_in_the_cart(): void
    {
        $user = User::factory()->create();
        $cart = Cart::factory()->for($user)->create();
        CartItem::factory()->for($cart)->for(Product::factory()->withStock())->create(['quantity' => 2]);
        CartItem::factory()->for($cart)->for(Product::factory()->withStock())->create(['quantity' => 3]);

        $this->actingAs($user)->get(route('home'))->assertSee('Cart, 5 items');
        $this->actingAs(User::factory()->create())->get(route('home'))->assertSee('Cart, 0 items');
    }
}
