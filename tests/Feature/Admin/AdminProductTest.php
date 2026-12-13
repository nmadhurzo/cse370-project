<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminProductTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->admin = User::factory()->admin()->create();
    }

    /**
     * @return array<string, mixed>
     */
    private function validProduct(array $overrides = []): array
    {
        return [
            'name' => 'Sundarbans Khalisha Honey',
            'slug' => '',
            'sku' => 'hon-009',
            'category_id' => Category::factory()->create()->id,
            'description' => 'Raw honey from the mangrove forest.',
            'price' => '650',
            'unit' => '500 g',
            'origin' => 'Sundarbans',
            'is_active' => '1',
            'is_featured' => '0',
            'low_stock_threshold' => 8,
            'opening_stock' => 40,
            ...$overrides,
        ];
    }

    public function test_customers_cannot_manage_products(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('admin.products.index'))->assertForbidden();
        $this->post(route('admin.products.store'), $this->validProduct())->assertForbidden();
        $this->assertDatabaseCount('products', 0);
    }

    public function test_admin_adds_a_product_with_photo_and_opening_stock(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.products.store'), $this->validProduct([
            'image' => UploadedFile::fake()->image('honey.jpg', 600, 600),
        ]));

        $product = Product::sole();
        $response->assertRedirect(route('admin.products.edit', $product))->assertSessionHasNoErrors();

        $this->assertSame('sundarbans-khalisha-honey', $product->slug);
        $this->assertSame('HON-009', $product->sku);
        $this->assertTrue($product->is_active);
        $this->assertFalse($product->is_featured);
        Storage::disk('public')->assertExists($product->image_path);
        $this->assertSame(40, $product->inventory->quantity);
        $this->assertSame(8, $product->inventory->low_stock_threshold);
        $this->assertDatabaseHas('stock_movements', ['product_id' => $product->id, 'type' => 'restock', 'quantity_change' => 40, 'quantity_after' => 40, 'user_id' => $this->admin->id]);
    }

    public function test_zero_opening_stock_records_no_movement(): void
    {
        $this->actingAs($this->admin)->post(route('admin.products.store'), $this->validProduct(['opening_stock' => 0]));

        $this->assertSame(0, Product::sole()->inventory->quantity);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_product_details_are_validated(): void
    {
        Product::factory()->create(['sku' => 'HON-009', 'slug' => 'taken']);

        $this->actingAs($this->admin)
            ->post(route('admin.products.store'), $this->validProduct([
                'sku' => 'hon-009',
                'slug' => 'taken',
                'price' => '0',
                'category_id' => 9999,
                'image' => UploadedFile::fake()->image('tiny.jpg', 100, 100),
            ]))
            ->assertSessionHasErrors(['sku', 'slug', 'price', 'category_id', 'image']);

        $this->assertDatabaseCount('products', 1);
    }

    public function test_photos_must_be_images(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.products.store'), $this->validProduct(['image' => UploadedFile::fake()->create('menu.pdf', 100, 'application/pdf')]))
            ->assertSessionHasErrors('image');
    }

    public function test_editing_replaces_the_photo_and_deletes_the_old_file(): void
    {
        $old = UploadedFile::fake()->image('old.jpg', 400, 400)->store('products', 'public');
        $product = Product::factory()->withStock(5)->create(['image_path' => $old, 'sku' => 'HON-001']);

        $this->actingAs($this->admin)->put(route('admin.products.update', $product), $this->validProduct([
            'sku' => 'HON-001',
            'slug' => $product->slug,
            'price' => '700',
            'image' => UploadedFile::fake()->image('new.png', 500, 500),
        ]))->assertSessionHasNoErrors();

        $product->refresh();
        $this->assertSame('700.00', $product->price);
        $this->assertNotSame($old, $product->image_path);
        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertExists($product->image_path);
        $this->assertSame(5, $product->inventory->quantity, 'Editing details must not change stock');
    }

    public function test_photo_can_be_removed(): void
    {
        $old = UploadedFile::fake()->image('old.jpg', 400, 400)->store('products', 'public');
        $product = Product::factory()->withStock()->create(['image_path' => $old]);

        $this->actingAs($this->admin)->put(route('admin.products.update', $product), $this->validProduct([
            'sku' => $product->sku,
            'slug' => $product->slug,
            'remove_image' => '1',
        ]));

        $this->assertNull($product->fresh()->image_path);
        Storage::disk('public')->assertMissing($old);
    }

    public function test_hiding_a_product_removes_it_from_the_store(): void
    {
        $product = Product::factory()->withStock()->create(['name' => 'Seasonal Mango']);

        $this->actingAs($this->admin)->put(route('admin.products.update', $product), $this->validProduct([
            'name' => 'Seasonal Mango',
            'sku' => $product->sku,
            'slug' => $product->slug,
            'category_id' => $product->category_id,
            'is_active' => '0',
        ]));

        $this->get(route('products.show', $product))->assertNotFound();
    }

    public function test_list_filters_low_out_and_hidden_products(): void
    {
        Product::factory()->withStock(50)->create(['name' => 'Plenty Rice']);
        Product::factory()->withStock(3)->create(['name' => 'Almost Gone Honey']);
        Product::factory()->withStock(0)->create(['name' => 'Sold Out Litchi']);
        Product::factory()->withStock(20)->inactive()->create(['name' => 'Hidden Ghee']);

        $this->actingAs($this->admin);

        $this->get(route('admin.products.index', ['filter' => 'low']))->assertSee('Almost Gone Honey')->assertDontSee('Plenty Rice')->assertDontSee('Sold Out Litchi');
        $this->get(route('admin.products.index', ['filter' => 'out']))->assertSee('Sold Out Litchi')->assertDontSee('Almost Gone Honey');
        $this->get(route('admin.products.index', ['filter' => 'hidden']))->assertSee('Hidden Ghee')->assertDontSee('Plenty Rice');
        $this->get(route('admin.products.index', ['q' => 'rice']))->assertSee('Plenty Rice')->assertDontSee('Hidden Ghee');
    }

    public function test_never_ordered_products_can_be_deleted(): void
    {
        $image = UploadedFile::fake()->image('p.jpg', 400, 400)->store('products', 'public');
        $product = Product::factory()->withStock()->create(['image_path' => $image]);

        $this->actingAs($this->admin)
            ->delete(route('admin.products.destroy', $product))
            ->assertRedirect(route('admin.products.index'));

        $this->assertModelMissing($product);
        Storage::disk('public')->assertMissing($image);
    }

    public function test_ordered_products_cannot_be_deleted(): void
    {
        $product = Product::factory()->withStock()->create();
        OrderItem::factory()->for(Order::factory())->for($product)->create();

        $this->actingAs($this->admin)
            ->delete(route('admin.products.destroy', $product))
            ->assertSessionHasErrors('product');

        $this->assertModelExists($product);
    }

    public function test_edit_page_shows_stock_history(): void
    {
        $this->actingAs($this->admin)->post(route('admin.products.store'), $this->validProduct());

        $this->get(route('admin.products.edit', Product::sole()))
            ->assertOk()
            ->assertSee('Opening stock')
            ->assertSee('+40');
    }
}
