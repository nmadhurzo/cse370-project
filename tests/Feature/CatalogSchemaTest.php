<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Inventory;
use App\Models\Product;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_with_products_cannot_be_deleted(): void
    {
        $product = Product::factory()->create();

        $this->expectException(QueryException::class);

        $product->category->delete();
    }

    public function test_deleting_a_product_removes_its_inventory(): void
    {
        $product = Product::factory()->withStock(25)->create();

        $product->delete();

        $this->assertDatabaseMissing('inventories', ['product_id' => $product->id]);
    }

    public function test_a_product_has_only_one_inventory_record(): void
    {
        $product = Product::factory()->withStock(25)->create();

        $this->expectException(QueryException::class);

        Inventory::factory()->for($product)->create();
    }

    public function test_product_without_inventory_is_out_of_stock(): void
    {
        $product = Product::factory()->create();

        $this->assertSame(0, $product->stockQuantity());
        $this->assertFalse($product->isInStock());
    }

    public function test_low_stock_scope_includes_quantities_at_or_below_threshold(): void
    {
        $atThreshold = Inventory::factory()->create(['quantity' => 10, 'low_stock_threshold' => 10]);
        Inventory::factory()->create(['quantity' => 11, 'low_stock_threshold' => 10]);

        $this->assertEquals([$atThreshold->id], Inventory::lowStock()->pluck('id')->all());
        $this->assertTrue($atThreshold->isLow());
    }

    public function test_active_scopes_hide_inactive_categories_and_products(): void
    {
        $activeCategory = Category::factory()->create();
        Category::factory()->inactive()->create();
        $activeProduct = Product::factory()->for($activeCategory)->create();
        Product::factory()->for($activeCategory)->inactive()->create();

        $this->assertEquals([$activeCategory->id], Category::active()->pluck('id')->all());
        $this->assertEquals([$activeProduct->id], Product::active()->pluck('id')->all());
    }
}
