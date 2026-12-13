<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    /**
     * Seed the product categories.
     */
    public function run(): void
    {
        $categories = [
            'Vegetables' => 'Chemical-free seasonal vegetables from local farms.',
            'Fruits' => 'Naturally ripened fruits, free of formalin and carbide.',
            'Rice, Grains & Dal' => 'Traditional rice varieties, whole grains and lentils.',
            'Honey & Gur' => 'Raw honey and traditional date-palm and sugarcane gur.',
            'Spices' => 'Sun-dried, hand-ground spices without added colour.',
            'Dairy & Eggs' => 'Deshi eggs, pure ghee and fresh milk.',
            'Oils' => 'Cold-pressed (ghani) mustard and coconut oils.',
        ];

        foreach (array_keys($categories) as $position => $name) {
            Category::query()->updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'description' => $categories[$name], 'is_active' => true, 'sort_order' => $position + 1],
            );
        }
    }
}
