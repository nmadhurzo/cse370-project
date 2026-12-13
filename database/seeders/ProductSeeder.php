<?php

namespace Database\Seeders;

use App\Enums\StockMovementType;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    /**
     * Products by category slug: [name, unit, price in BDT, origin, opening stock, featured].
     *
     * @var array<string, list<array{0: string, 1: string, 2: float, 3: ?string, 4: int, 5: bool}>>
     */
    private const array PRODUCTS = [
        'vegetables' => [
            ['Organic Diamond Potato', '1 kg', 70, 'Munshiganj', 200, false],
            ['Organic Tomato', '1 kg', 120, 'Jashore', 120, true],
            ['Bitter Gourd (Korola)', '500 g', 60, 'Bogura', 80, false],
            ['Red Amaranth (Lal Shak)', '1 bundle', 30, 'Savar', 60, false],
            ['Organic Brinjal (Begun)', '1 kg', 90, 'Jashore', 90, false],
            ['Green Chili', '250 g', 40, 'Bogura', 8, false],
        ],
        'fruits' => [
            ['Himsagar Mango', '1 kg', 180, 'Chapainawabganj', 150, true],
            ['Bombai Litchi', '50 pcs', 400, 'Dinajpur', 40, true],
            ['Sagor Banana', '1 dozen', 120, 'Narsingdi', 70, false],
            ['Kazi Guava', '1 kg', 100, 'Pirojpur', 60, false],
            ['Honey Queen Pineapple', '1 pc', 80, 'Madhupur', 5, false],
        ],
        'rice-grains-dal' => [
            ['Chinigura Aromatic Rice', '1 kg', 160, 'Dinajpur', 150, true],
            ['Red Rice (Lal Chal)', '1 kg', 110, 'Rangpur', 100, false],
            ['Unpolished Miniket Rice', '5 kg', 420, 'Kushtia', 80, false],
            ['Moshur Dal (Deshi)', '1 kg', 150, 'Faridpur', 100, false],
            ['Mung Dal', '1 kg', 170, 'Pabna', 70, false],
        ],
        'honey-gur' => [
            ['Sundarbans Khalisha Honey', '500 g', 650, 'Sundarbans', 50, true],
            ['Mustard Flower Honey', '500 g', 450, 'Sirajganj', 60, false],
            ['Litchi Flower Honey', '500 g', 500, 'Dinajpur', 45, false],
            ['Khejur Gur (Date Palm Jaggery)', '1 kg', 450, 'Jashore', 9, true],
        ],
        'spices' => [
            ['Turmeric Powder', '200 g', 120, 'Bandarban', 90, false],
            ['Red Chili Powder', '200 g', 130, 'Bogura', 90, false],
            ['Black Cumin (Kalojira)', '250 g', 150, 'Faridpur', 70, false],
        ],
        'dairy-eggs' => [
            ['Deshi Chicken Eggs', '12 pcs', 220, 'Gazipur', 100, true],
            ['Duck Eggs', '12 pcs', 240, 'Sylhet', 60, false],
            ['Pure Cow Ghee', '400 g', 750, 'Sirajganj', 40, false],
            ['Fresh Cow Milk', '1 L', 110, 'Pabna', 50, false],
        ],
        'oils' => [
            ['Ghani Mustard Oil', '1 L', 350, 'Sirajganj', 120, true],
            ['Virgin Coconut Oil', '500 ml', 400, 'Noakhali', 50, false],
        ],
    ];

    /**
     * Seed products with their opening stock and the matching restock movement.
     */
    public function run(): void
    {
        $categoryIds = Category::query()->pluck('id', 'slug');

        foreach (self::PRODUCTS as $categorySlug => $products) {
            foreach ($products as $index => [$name, $unit, $price, $origin, $openingStock, $isFeatured]) {
                $product = Product::query()->updateOrCreate(
                    ['slug' => Str::slug($name)],
                    [
                        'category_id' => $categoryIds[$categorySlug],
                        'name' => $name,
                        'sku' => sprintf('%s-%03d', strtoupper(substr(str_replace('-', '', $categorySlug), 0, 3)), $index + 1),
                        'description' => "{$name} sourced directly from growers in {$origin}. Grown without synthetic pesticides or chemical preservatives.",
                        'price' => $price,
                        'unit' => $unit,
                        'origin' => $origin,
                        'is_active' => true,
                        'is_featured' => $isFeatured,
                    ],
                );

                if ($product->inventory()->exists()) {
                    continue;
                }

                $product->inventory()->create(['quantity' => $openingStock, 'low_stock_threshold' => 10]);
                $product->stockMovements()->create([
                    'type' => StockMovementType::Restock,
                    'quantity_change' => $openingStock,
                    'quantity_after' => $openingStock,
                    'note' => 'Opening stock',
                ]);
            }
        }
    }
}
