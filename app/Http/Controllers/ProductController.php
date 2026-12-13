<?php

namespace App\Http\Controllers;

use App\Enums\PriceRange;
use App\Enums\ProductSort;
use App\Models\Category;
use App\Models\DeliveryZone;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    /**
     * List visible products with category, search, price and stock filters.
     * Unknown sort or price values fall back to "no filter" instead of failing.
     */
    public function index(Request $request): View
    {
        $categories = Category::active()
            ->withCount(['products' => fn (Builder $query) => $query->where('is_active', true)])
            ->orderBy('sort_order')
            ->get();

        $selectedCategory = null;
        if ($request->filled('category')) {
            $selectedCategory = $categories->firstWhere('slug', $request->string('category')->toString());
            abort_if($selectedCategory === null, 404);
        }

        $search = $request->string('q')->trim()->substr(0, 100)->toString();
        $sort = ProductSort::tryFrom($request->string('sort')->toString()) ?? ProductSort::Featured;
        $priceRange = PriceRange::tryFrom($request->string('price')->toString());
        $inStockOnly = $request->boolean('in_stock');

        $filtered = Product::visibleInStore()
            ->when($selectedCategory, fn (Builder $query) => $query->whereBelongsTo($selectedCategory))
            ->when($search !== '', fn (Builder $query) => $query->where(function (Builder $query) use ($search): void {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('origin', 'like', "%{$search}%");
            }))
            ->when($inStockOnly, fn (Builder $query) => $query->whereHas('inventory', fn (Builder $inventory) => $inventory->where('quantity', '>', 0)));

        $priceRangeCounts = collect(PriceRange::cases())->mapWithKeys(
            fn (PriceRange $range): array => [$range->value => $range->apply($filtered->clone())->count()]
        );

        $products = $filtered->clone()
            ->when($priceRange, fn (Builder $query) => $priceRange->apply($query))
            ->with(['category', 'inventory'])
            ->tap(fn (Builder $query) => $sort->apply($query))
            ->paginate(12)
            ->withQueryString();

        return view('products.index', [
            'products' => $products,
            'categories' => $categories,
            'selectedCategory' => $selectedCategory,
            'search' => $search,
            'sort' => $sort,
            'priceRange' => $priceRange,
            'priceRangeCounts' => $priceRangeCounts,
            'inStockOnly' => $inStockOnly,
            'filters' => array_filter([
                'category' => $selectedCategory?->slug,
                'q' => $search,
                'price' => $priceRange?->value,
                'in_stock' => $inStockOnly ? 1 : null,
                'sort' => $sort === ProductSort::Featured ? null : $sort->value,
            ], fn (mixed $value): bool => $value !== null && $value !== ''),
        ]);
    }

    public function show(Product $product): View
    {
        $product->load(['category', 'inventory']);

        abort_unless($product->isVisibleInStore(), 404);

        return view('products.show', [
            'product' => $product,
            'deliveryZones' => DeliveryZone::query()->where('is_active', true)->orderBy('charge')->get(),
            'relatedProducts' => Product::visibleInStore()
                ->whereBelongsTo($product->category)
                ->whereKeyNot($product->getKey())
                ->with(['category', 'inventory'])
                ->orderByDesc('is_featured')
                ->orderBy('name')
                ->limit(4)
                ->get(),
        ]);
    }
}
