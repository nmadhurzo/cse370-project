<?php

namespace Tests\Feature;

use App\Models\Product;
use Database\Seeders\ProductPhotoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhotoCreditsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_every_credited_photo_file_exists_and_is_square(): void
    {
        foreach (array_keys(config('photo_credits')) as $sku) {
            $file = database_path("seeders/photos/{$sku}.jpg");

            $this->assertFileExists($file);
            $this->assertSame([800, 800], array_slice(getimagesize($file), 0, 2), $sku);
        }
    }

    public function test_seeder_attaches_photos_but_keeps_uploaded_ones(): void
    {
        $plain = Product::factory()->create(['sku' => 'FRU-001']);
        $uploaded = Product::factory()->create(['sku' => 'VEG-002', 'image_path' => 'products/own-photo.jpg']);
        $uncredited = Product::factory()->create(['sku' => 'VEG-004']);

        $this->seed(ProductPhotoSeeder::class);

        $this->assertSame('products/fru-001.jpg', $plain->fresh()->image_path);
        Storage::disk('public')->assertExists('products/fru-001.jpg');
        $this->assertSame('products/own-photo.jpg', $uploaded->fresh()->image_path);
        $this->assertNull($uncredited->fresh()->image_path);
    }

    public function test_credits_page_names_photographer_and_licence(): void
    {
        Product::factory()->create(['sku' => 'FRU-001', 'name' => 'Himsagar Mango']);
        $this->seed(ProductPhotoSeeder::class);

        $this->get(route('photo-credits'))
            ->assertOk()
            ->assertSee('Himsagar Mango')
            ->assertSee(config('photo_credits.FRU-001.author'))
            ->assertSee(config('photo_credits.FRU-001.license'))
            ->assertSee(config('photo_credits.FRU-001.source_url'), false);
    }

    public function test_footer_links_to_the_credits(): void
    {
        $this->get(route('home'))->assertSee(route('photo-credits'), false);
    }
}
