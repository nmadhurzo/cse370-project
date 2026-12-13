<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\View\View;

class PhotoCreditsController extends Controller
{
    /**
     * List the photographers and licences of the product photos.
     */
    public function __invoke(): View
    {
        $credits = config('photo_credits');

        $products = Product::query()
            ->with('category')
            ->whereIn('sku', array_keys($credits))
            ->whereNotNull('image_path')
            ->orderBy('name')
            ->get(['id', 'category_id', 'name', 'slug', 'sku', 'image_path', 'is_active']);

        return view('photo-credits', [
            'credits' => $products->map(fn (Product $product): array => ['product' => $product, ...$credits[$product->sku]]),
        ]);
    }
}
