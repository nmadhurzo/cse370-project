<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\DeliveryZone;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $categories = Category::active()
            ->withCount(['products' => fn (Builder $query) => $query->where('is_active', true)])
            ->orderBy('sort_order')
            ->get();

        return view('home', [
            'categories' => $categories,
            'productCount' => $categories->sum('products_count'),
            'featuredProducts' => Product::visibleInStore()
                ->featured()
                ->with(['category', 'inventory'])
                ->orderBy('name')
                ->limit(8)
                ->get(),
            'deliveryZones' => DeliveryZone::query()
                ->where('is_active', true)
                ->withCount('districts')
                ->orderBy('charge')
                ->get(),
        ]);
    }
}
