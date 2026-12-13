<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\DeliveryZone;
use App\Models\District;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartPageTest extends TestCase
{
    use RefreshDatabase;

    private function cartFor(User $user): Cart
    {
        return Cart::factory()->for($user)->create();
    }

    public function test_guests_must_log_in_to_see_the_cart(): void
    {
        $this->get(route('cart.index'))->assertRedirect(route('login'));
    }

    public function test_empty_cart_invites_the_customer_to_shop(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Your cart is empty');
    }

    public function test_cart_lists_items_with_line_totals_and_subtotal(): void
    {
        $user = User::factory()->create();
        $cart = $this->cartFor($user);
        CartItem::factory()->for($cart)->for(Product::factory()->withStock()->state(['name' => 'Himsagar Mango', 'price' => 180]))->create(['quantity' => 2]);
        CartItem::factory()->for($cart)->for(Product::factory()->withStock()->state(['name' => 'Khalisha Honey', 'price' => 650]))->create(['quantity' => 1]);

        $response = $this->actingAs($user)->get(route('cart.index'));

        $response->assertOk()
            ->assertSeeInOrder(['Himsagar Mango', '৳360', 'Khalisha Honey', '৳650'])
            ->assertSee('Subtotal (3 items)')
            ->assertSee('৳1,010');
    }

    public function test_delivery_charge_comes_from_the_default_addresses_zone(): void
    {
        $user = User::factory()->create();
        $zone = DeliveryZone::factory()->create(['name' => 'Inside Dhaka', 'charge' => 60]);
        Address::factory()->for($user)->for(District::factory()->for($zone)->state(['name' => 'Dhaka']))->default()->create(['area' => 'Dhanmondi']);
        CartItem::factory()->for($this->cartFor($user))->for(Product::factory()->withStock()->state(['price' => 200]))->create(['quantity' => 1]);

        $this->actingAs($user)->get(route('cart.index'))
            ->assertSee('To Dhanmondi, Dhaka')
            ->assertSee('৳60')
            ->assertViewHas('deliveryCharge', '60.00')
            ->assertSee('৳260');
    }

    public function test_without_an_address_delivery_shows_the_lowest_charge(): void
    {
        $user = User::factory()->create();
        DeliveryZone::factory()->create(['charge' => 130]);
        DeliveryZone::factory()->create(['charge' => 60]);
        CartItem::factory()->for($this->cartFor($user))->for(Product::factory()->withStock())->create();

        $this->actingAs($user)->get(route('cart.index'))
            ->assertSee('set at checkout')
            ->assertSee('Total before delivery')
            ->assertViewHas('cheapestDeliveryCharge', '60.00');
    }

    public function test_items_that_cannot_be_bought_are_flagged(): void
    {
        $user = User::factory()->create();
        $cart = $this->cartFor($user);
        $lowStock = Product::factory()->create(['name' => 'Few Left Gur']);
        Inventory::factory()->for($lowStock)->create(['quantity' => 2]);
        CartItem::factory()->for($cart)->for($lowStock)->create(['quantity' => 5]);
        CartItem::factory()->for($cart)->for(Product::factory()->withStock(0))->create(['quantity' => 1]);
        CartItem::factory()->for($cart)->for(Product::factory()->inactive()->withStock())->create(['quantity' => 1]);

        $this->actingAs($user)->get(route('cart.index'))
            ->assertSee('Only 2 left, please lower the quantity')
            ->assertSee('Out of stock, please remove it')
            ->assertSee('No longer sold, please remove it')
            ->assertSee('Fix the highlighted items before checkout.');
    }

    public function test_suggestion_skips_products_already_in_the_cart(): void
    {
        $user = User::factory()->create();
        $inCart = Product::factory()->featured()->withStock()->create();
        $suggested = Product::factory()->featured()->withStock()->create(['name' => 'Deshi Eggs']);
        Product::factory()->featured()->withStock(0)->create();
        CartItem::factory()->for($this->cartFor($user))->for($inCart)->create();

        $this->actingAs($user)->get(route('cart.index'))
            ->assertViewHas('suggestion', fn (?Product $product): bool => $product?->is($suggested) ?? false)
            ->assertSee('Add Deshi Eggs?');
    }

    public function test_customer_can_change_an_items_quantity(): void
    {
        $user = User::factory()->create();
        $item = CartItem::factory()->for($this->cartFor($user))->for(Product::factory()->withStock(10))->create(['quantity' => 1]);

        $this->actingAs($user)
            ->patch(route('cart.items.update', $item), ['quantity' => 3])
            ->assertSessionHas('status', 'Cart updated.');

        $this->assertSame(3, $item->fresh()->quantity);
    }

    public function test_quantity_change_is_capped_at_stock(): void
    {
        $user = User::factory()->create();
        $item = CartItem::factory()->for($this->cartFor($user))->for(Product::factory()->withStock(4)->state(['name' => 'Ghee']))->create(['quantity' => 1]);

        $this->actingAs($user)
            ->patch(route('cart.items.update', $item), ['quantity' => 9])
            ->assertSessionHas('status', 'Only 4 Ghee available.');

        $this->assertSame(4, $item->fresh()->quantity);
    }

    public function test_quantity_of_an_out_of_stock_item_cannot_be_changed(): void
    {
        $user = User::factory()->create();
        $item = CartItem::factory()->for($this->cartFor($user))->for(Product::factory()->withStock(0))->create(['quantity' => 2]);

        $this->actingAs($user)
            ->patch(route('cart.items.update', $item), ['quantity' => 1])
            ->assertSessionHasErrors('cart');

        $this->assertSame(2, $item->fresh()->quantity);
    }

    public function test_quantity_must_be_at_least_one(): void
    {
        $user = User::factory()->create();
        $item = CartItem::factory()->for($this->cartFor($user))->for(Product::factory()->withStock())->create(['quantity' => 2]);

        $this->actingAs($user)
            ->patch(route('cart.items.update', $item), ['quantity' => 0])
            ->assertSessionHasErrors('quantity');

        $this->assertSame(2, $item->fresh()->quantity);
    }

    public function test_customer_can_remove_an_item(): void
    {
        $user = User::factory()->create();
        $item = CartItem::factory()->for($this->cartFor($user))->for(Product::factory()->withStock())->create();

        $this->actingAs($user)
            ->delete(route('cart.items.destroy', $item))
            ->assertSessionHas('status', 'Item removed from your cart.');

        $this->assertModelMissing($item);
    }

    public function test_customer_cannot_change_or_remove_another_customers_items(): void
    {
        $item = CartItem::factory()->for(Cart::factory())->for(Product::factory()->withStock())->create(['quantity' => 1]);
        $intruder = User::factory()->create();

        $this->actingAs($intruder)->patch(route('cart.items.update', $item), ['quantity' => 5])->assertForbidden();
        $this->actingAs($intruder)->delete(route('cart.items.destroy', $item))->assertForbidden();

        $this->assertSame(1, $item->fresh()->quantity);
    }
}
