<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\DeliveryZone;
use App\Models\District;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VatTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private Address $address;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = User::factory()->create();
        $district = District::factory()->for(DeliveryZone::factory()->create(['charge' => 60]))->create();
        $this->address = Address::factory()->default()->for($this->customer)->for($district)->create();
    }

    /**
     * Rice at 0% VAT (2 × ৳180) and oil at 5% VAT (1 × ৳350 → ৳17.50).
     *
     * @return array{0: Product, 1: Product}
     */
    private function fillCart(): array
    {
        $rice = Product::factory()->withStock(10)->for(Category::factory()->create(['vat_rate' => 0]))->create(['name' => 'Chinigura Rice', 'price' => 180]);
        $oil = Product::factory()->withStock(10)->for(Category::factory()->create(['vat_rate' => 5]))->create(['name' => 'Mustard Oil', 'price' => 350]);

        $cart = $this->customer->cart()->firstOrCreate();
        CartItem::factory()->for($cart)->for($rice)->create(['quantity' => 2]);
        CartItem::factory()->for($cart)->for($oil)->create(['quantity' => 1]);

        return [$rice, $oil];
    }

    public function test_cart_shows_subtotal_vat_delivery_and_total(): void
    {
        $this->fillCart();

        $this->actingAs($this->customer)->get(route('cart.index'))
            ->assertOk()
            ->assertViewHas('vatTotal', 17.5)
            ->assertSeeInOrder(['Subtotal', '৳710', 'VAT', '৳17.50', 'Delivery', '৳60', 'Total', '৳787.50']);
    }

    public function test_cart_without_an_address_shows_total_before_delivery(): void
    {
        $this->address->delete();
        $this->fillCart();

        $this->actingAs($this->customer)->get(route('cart.index'))
            ->assertSeeInOrder(['Total before delivery', '৳727.50']);
    }

    public function test_checkout_total_includes_vat(): void
    {
        $this->fillCart();

        $this->actingAs($this->customer)->get(route('checkout.create'))
            ->assertSeeInOrder(['VAT', '৳17.50', 'Total', '৳787.50']);
    }

    public function test_order_charges_and_keeps_vat_per_item(): void
    {
        [$rice, $oil] = $this->fillCart();

        $this->actingAs($this->customer)->post(route('checkout.store'), ['address_id' => $this->address->id, 'payment_method' => 'cod']);

        $order = Order::sole();
        $this->assertSame('710.00', $order->subtotal);
        $this->assertSame('17.50', $order->vat_amount);
        $this->assertSame('787.50', $order->total);
        $this->assertSame('787.50', $order->latestPayment->amount);
        $this->assertDatabaseHas('order_items', ['product_id' => $oil->id, 'vat_rate' => 5, 'vat_amount' => 17.5]);
        $this->assertDatabaseHas('order_items', ['product_id' => $rice->id, 'vat_rate' => 0, 'vat_amount' => 0]);

        $oil->category->update(['vat_rate' => 15]);
        $this->assertSame('17.50', $order->fresh()->vat_amount, 'A later rate change must not alter placed orders');

        $this->get(route('orders.show', $order))->assertSeeInOrder(['VAT', '৳17.50', 'Delivery', '৳60', 'Total', '৳787.50']);
        $this->get(route('orders.invoice', $order))->assertOk();
    }

    public function test_admin_sets_vat_rates(): void
    {
        $admin = User::factory()->admin()->create();
        $oils = Category::factory()->create(['name' => 'Oils']);
        $fruits = Category::factory()->create(['name' => 'Fruits']);

        $this->actingAs($admin)->get(route('admin.vat-rates.edit'))->assertOk()->assertSee('Oils');

        $this->put(route('admin.vat-rates.update'), ['rates' => [$oils->id => '7.5', $fruits->id => '0']])
            ->assertRedirect(route('admin.vat-rates.edit'))
            ->assertSessionHasNoErrors();

        $this->assertSame('7.50', $oils->fresh()->vat_rate);
        $this->assertSame('0.00', $fruits->fresh()->vat_rate);
    }

    public function test_vat_rates_must_be_between_0_and_100(): void
    {
        $category = Category::factory()->create(['vat_rate' => 5]);

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.vat-rates.update'), ['rates' => [$category->id => '120']])
            ->assertSessionHasErrors("rates.{$category->id}");

        $this->assertSame('5.00', $category->fresh()->vat_rate);
    }

    public function test_customers_cannot_change_vat_rates(): void
    {
        $category = Category::factory()->create();

        $this->actingAs($this->customer)->get(route('admin.vat-rates.edit'))->assertForbidden();
        $this->put(route('admin.vat-rates.update'), ['rates' => [$category->id => '50']])->assertForbidden();
        $this->assertSame('0.00', $category->fresh()->vat_rate);
    }
}
