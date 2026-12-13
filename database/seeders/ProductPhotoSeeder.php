<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Attaches the Wikimedia Commons photos in database/seeders/photos to their
 * products (see config/photo_credits.php). Products that already have a
 * photo, such as one uploaded in the admin panel, are left alone, so this is
 * safe to run again: php artisan db:seed --class=ProductPhotoSeeder
 */
class ProductPhotoSeeder extends Seeder
{
    public function run(): void
    {
        $products = Product::query()
            ->whereIn('sku', array_keys(config('photo_credits')))
            ->whereNull('image_path')
            ->get();

        foreach ($products as $product) {
            $file = database_path("seeders/photos/{$product->sku}.jpg");

            if (! is_file($file)) {
                continue;
            }

            $path = 'products/'.strtolower($product->sku).'.jpg';
            Storage::disk('public')->put($path, file_get_contents($file));
            $product->update(['image_path' => $path]);
        }
    }
}
