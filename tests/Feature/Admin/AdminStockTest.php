<?php

namespace Tests\Feature\Admin;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminStockTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->product = Product::factory()->withStock(10)->create();
    }

    public function test_restock_adds_units_and_is_logged(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.products.stock.store', $this->product), ['type' => 'restock', 'quantity_change' => 25, 'note' => 'From Rajshahi farm'])
            ->assertRedirect(route('admin.products.edit', $this->product).'#stock')
            ->assertSessionHas('stock_status', "Stock for {$this->product->name} is now 35.");

        $this->assertSame(35, $this->product->inventory->fresh()->quantity);
        $this->assertDatabaseHas('stock_movements', ['product_id' => $this->product->id, 'type' => 'restock', 'quantity_change' => 25, 'quantity_after' => 35, 'user_id' => $this->admin->id, 'note' => 'From Rajshahi farm']);
    }

    public function test_correction_can_remove_units_with_a_reason(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.products.stock.store', $this->product), ['type' => 'adjustment', 'quantity_change' => -4, 'note' => 'Spoiled in storage']);

        $this->assertSame(6, $this->product->inventory->fresh()->quantity);
    }

    public function test_correction_needs_a_reason(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.products.stock.store', $this->product), ['type' => 'adjustment', 'quantity_change' => -4])
            ->assertSessionHasErrorsIn('stock', 'note');

        $this->assertSame(10, $this->product->inventory->fresh()->quantity);
    }

    public function test_stock_cannot_go_below_zero(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.products.stock.store', $this->product), ['type' => 'adjustment', 'quantity_change' => -11, 'note' => 'Recount'])
            ->assertSessionHasErrorsIn('stock', ['quantity_change' => 'Only 10 in stock, so you can remove at most 10.']);

        $this->assertSame(10, $this->product->inventory->fresh()->quantity);
        $this->assertSame(0, $this->product->stockMovements()->count());
    }

    public function test_restock_must_add_and_sales_cannot_be_entered_by_hand(): void
    {
        $this->actingAs($this->admin);

        $this->post(route('admin.products.stock.store', $this->product), ['type' => 'restock', 'quantity_change' => -5])->assertSessionHasErrorsIn('stock', 'quantity_change');
        $this->post(route('admin.products.stock.store', $this->product), ['type' => 'restock', 'quantity_change' => 0])->assertSessionHasErrorsIn('stock', 'quantity_change');
        $this->post(route('admin.products.stock.store', $this->product), ['type' => 'sale', 'quantity_change' => -5])->assertSessionHasErrorsIn('stock', 'type');

        $this->assertSame(10, $this->product->inventory->fresh()->quantity);
    }

    public function test_restocking_brings_a_sold_out_product_back(): void
    {
        $product = Product::factory()->withStock(0)->create();

        $this->actingAs($this->admin)->post(route('admin.products.stock.store', $product), ['type' => 'restock', 'quantity_change' => 12]);

        $this->assertTrue($product->fresh()->isInStock());
    }

    public function test_customers_cannot_adjust_stock(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('admin.products.stock.store', $this->product), ['type' => 'restock', 'quantity_change' => 100])
            ->assertForbidden();

        $this->assertSame(10, $this->product->inventory->fresh()->quantity);
    }
}
