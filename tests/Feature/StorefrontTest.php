<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\DeliveryZone;
use App\Models\Inventory;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_shows_featured_products_customers_can_buy(): void
    {
        $category = Category::factory()->create(['name' => 'Fruits']);
        Product::factory()->for($category)->featured()->withStock()->create(['name' => 'Himsagar Mango']);
        Product::factory()->for($category)->featured()->inactive()->withStock()->create(['name' => 'Retired Litchi']);
        Product::factory()->for(Category::factory()->inactive())->featured()->withStock()->create(['name' => 'Hidden Category Item']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Himsagar Mango')
            ->assertSee('Fruits')
            ->assertDontSee('Retired Litchi')
            ->assertDontSee('Hidden Category Item');
    }

    public function test_listing_hides_inactive_products_and_inactive_categories(): void
    {
        Product::factory()->withStock()->create(['name' => 'Visible Honey']);
        Product::factory()->inactive()->withStock()->create(['name' => 'Inactive Honey']);
        Product::factory()->for(Category::factory()->inactive()->state(['name' => 'Seasonal Closed']))->withStock()->create(['name' => 'Closed Category Honey']);

        $this->get(route('products.index'))
            ->assertOk()
            ->assertSee('Visible Honey')
            ->assertDontSee('Inactive Honey')
            ->assertDontSee('Closed Category Honey')
            ->assertDontSee('Seasonal Closed');
    }

    public function test_listing_filters_by_category(): void
    {
        $fruits = Category::factory()->create();
        Product::factory()->for($fruits)->withStock()->create(['name' => 'Kazi Guava']);
        Product::factory()->withStock()->create(['name' => 'Moshur Dal']);

        $this->get(route('products.index', ['category' => $fruits->slug]))
            ->assertOk()
            ->assertSee('Kazi Guava')
            ->assertDontSee('Moshur Dal');
    }

    public function test_unknown_or_inactive_category_returns_not_found(): void
    {
        $inactive = Category::factory()->inactive()->create();

        $this->get(route('products.index', ['category' => 'no-such-category']))->assertNotFound();
        $this->get(route('products.index', ['category' => $inactive->slug]))->assertNotFound();
    }

    public function test_search_matches_name_and_origin(): void
    {
        Product::factory()->withStock()->create(['name' => 'Khalisha Honey', 'origin' => 'Sundarbans']);
        Product::factory()->withStock()->create(['name' => 'Bombai Litchi', 'origin' => 'Dinajpur']);

        $this->get(route('products.index', ['q' => 'honey']))
            ->assertSee('Khalisha Honey')
            ->assertDontSee('Bombai Litchi');
        $this->get(route('products.index', ['q' => 'dinajpur']))
            ->assertSee('Bombai Litchi')
            ->assertDontSee('Khalisha Honey');
    }

    public function test_listing_sorts_by_price(): void
    {
        Product::factory()->withStock()->create(['name' => 'Pricey Ghee', 'price' => 750]);
        Product::factory()->withStock()->create(['name' => 'Cheap Shak', 'price' => 30]);
        Product::factory()->withStock()->create(['name' => 'Middle Rice', 'price' => 160]);

        $this->get(route('products.index', ['sort' => 'price_asc']))
            ->assertSeeInOrder(['Cheap Shak', 'Middle Rice', 'Pricey Ghee']);
        $this->get(route('products.index', ['sort' => 'price_desc']))
            ->assertSeeInOrder(['Pricey Ghee', 'Middle Rice', 'Cheap Shak']);
    }

    public function test_unknown_sort_falls_back_to_featured_first(): void
    {
        Product::factory()->withStock()->create(['name' => 'Alpha Plain']);
        Product::factory()->featured()->withStock()->create(['name' => 'Zeta Featured']);

        $this->get(route('products.index', ['sort' => 'price; DROP TABLE products']))
            ->assertOk()
            ->assertSeeInOrder(['Zeta Featured', 'Alpha Plain']);
    }

    public function test_listing_shows_twelve_products_per_page(): void
    {
        Product::factory(13)->withStock()->create();

        $firstPage = $this->get(route('products.index'))->viewData('products');
        $secondPage = $this->get(route('products.index', ['page' => 2]))->viewData('products');

        $this->assertCount(12, $firstPage);
        $this->assertCount(1, $secondPage);
    }

    public function test_product_page_shows_price_in_taka_and_details(): void
    {
        $product = Product::factory()->withStock()->create([
            'name' => 'Pure Cow Ghee', 'price' => 1250, 'unit' => '400 g', 'origin' => 'Sirajganj',
        ]);

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('Pure Cow Ghee')
            ->assertSee('৳1,250')
            ->assertDontSee('৳1,250.00')
            ->assertSee('400 g')
            ->assertSee('Sirajganj')
            ->assertSee('In stock');
    }

    public function test_product_page_shows_low_and_out_of_stock_states(): void
    {
        $lowStock = Product::factory()->create();
        Inventory::factory()->for($lowStock)->create(['quantity' => 4, 'low_stock_threshold' => 10]);
        $soldOut = Product::factory()->withStock(0)->create();

        $this->get(route('products.show', $lowStock))->assertSee('Only 4 left');
        $this->get(route('products.show', $soldOut))->assertSee('Out of stock');
    }

    public function test_product_page_is_hidden_for_inactive_products_and_categories(): void
    {
        $inactive = Product::factory()->inactive()->withStock()->create();
        $inInactiveCategory = Product::factory()->for(Category::factory()->inactive())->withStock()->create();

        $this->get(route('products.show', $inactive))->assertNotFound();
        $this->get(route('products.show', $inInactiveCategory))->assertNotFound();
    }

    public function test_product_page_suggests_other_products_from_the_same_category(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->for($category)->withStock()->create(['name' => 'Turmeric Powder']);
        Product::factory()->for($category)->withStock()->create(['name' => 'Red Chili Powder']);
        Product::factory()->withStock()->create(['name' => 'Unrelated Oil']);

        $this->get(route('products.show', $product))
            ->assertSee('Red Chili Powder')
            ->assertDontSee('Unrelated Oil');
    }

    public function test_prices_with_paisa_keep_two_decimals(): void
    {
        $product = Product::factory()->withStock()->create(['price' => 120.5]);

        $this->get(route('products.show', $product))->assertSee('৳120.50');
    }

    public function test_listing_filters_by_price_range(): void
    {
        Product::factory()->withStock()->create(['name' => 'Lal Shak', 'price' => 30]);
        Product::factory()->withStock()->create(['name' => 'Chinigura Rice', 'price' => 160]);
        Product::factory()->withStock()->create(['name' => 'Exactly Three Hundred', 'price' => 300]);
        Product::factory()->withStock()->create(['name' => 'Cow Ghee', 'price' => 750]);

        $this->get(route('products.index', ['price' => '100-300']))
            ->assertSee('Chinigura Rice')
            ->assertDontSee('Lal Shak')
            ->assertDontSee('Exactly Three Hundred')
            ->assertDontSee('Cow Ghee');
        $this->get(route('products.index', ['price' => '600-plus']))
            ->assertSee('Cow Ghee')
            ->assertDontSee('Chinigura Rice');
    }

    public function test_price_range_counts_follow_the_other_filters(): void
    {
        $fruits = Category::factory()->create();
        Product::factory()->for($fruits)->withStock()->create(['price' => 50]);
        Product::factory()->for($fruits)->withStock()->create(['price' => 180]);
        Product::factory()->withStock()->create(['price' => 60]);

        $counts = $this->get(route('products.index', ['category' => $fruits->slug]))->viewData('priceRangeCounts');

        $this->assertSame(['under-100' => 1, '100-300' => 1, '300-600' => 0, '600-plus' => 0], $counts->all());
    }

    public function test_unknown_price_range_is_ignored(): void
    {
        Product::factory()->withStock()->create(['name' => 'Still Listed']);

        $this->get(route('products.index', ['price' => 'free']))
            ->assertOk()
            ->assertSee('Still Listed');
    }

    public function test_in_stock_filter_hides_sold_out_products(): void
    {
        Product::factory()->withStock(20)->create(['name' => 'Available Dal']);
        Product::factory()->withStock(0)->create(['name' => 'Sold Out Dal']);
        Product::factory()->create(['name' => 'Never Stocked Dal']);

        $this->get(route('products.index', ['in_stock' => 1]))
            ->assertSee('Available Dal')
            ->assertDontSee('Sold Out Dal')
            ->assertDontSee('Never Stocked Dal');
        $this->get(route('products.index'))
            ->assertSee('Sold Out Dal');
    }

    public function test_delivery_charges_come_from_the_delivery_zones(): void
    {
        DeliveryZone::factory()->create(['name' => 'Inside Dhaka', 'charge' => 70, 'estimated_delivery' => '1-2 days']);
        DeliveryZone::factory()->create(['name' => 'Far Away', 'charge' => 150, 'is_active' => false]);
        $product = Product::factory()->withStock()->create();

        $this->get(route('products.show', $product))
            ->assertSee('Inside Dhaka')
            ->assertSee('৳70')
            ->assertDontSee('Far Away');
        $this->get(route('home'))->assertSee('৳70');
    }
}
