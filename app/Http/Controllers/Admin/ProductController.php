<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StockMovementType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProductController extends Controller
{
    /**
     * @var array<string, string>
     */
    public const array STOCK_FILTERS = [
        'low' => 'Low stock',
        'out' => 'Out of stock',
        'hidden' => 'Hidden from store',
    ];

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $category = Category::query()->find($request->integer('category'));
        $filter = array_key_exists((string) $request->query('filter'), self::STOCK_FILTERS) ? (string) $request->query('filter') : null;

        $products = Product::query()
            ->with(['category', 'inventory'])
            ->withSum(['orderItems as units_sold' => fn (Builder $query) => $query->whereHas('order', fn (Builder $order) => $order->countingAsSales())], 'quantity')
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('sku', 'like', "%{$search}%")))
            ->when($category, fn (Builder $query) => $query->whereBelongsTo($category))
            ->when($filter === 'low', fn (Builder $query) => $query->whereHas('inventory', fn (Builder $inventory) => $inventory->lowStock()->where('quantity', '>', 0)))
            ->when($filter === 'out', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->whereDoesntHave('inventory')
                ->orWhereHas('inventory', fn (Builder $inventory) => $inventory->where('quantity', 0))))
            ->when($filter === 'hidden', fn (Builder $query) => $query->where('is_active', false))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.products.index', [
            'products' => $products,
            'categories' => Category::query()->orderBy('sort_order')->get(),
            'filters' => ['q' => $search, 'category' => $category, 'filter' => $filter],
            'stockFilters' => self::STOCK_FILTERS,
        ]);
    }

    public function create(): View
    {
        return view('admin.products.create', [
            'product' => new Product(['is_active' => true]),
            'categories' => Category::query()->orderBy('sort_order')->get(),
        ]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $product = DB::transaction(function () use ($request): Product {
            $product = Product::query()->create([
                ...$request->safe()->except(['image', 'remove_image', 'low_stock_threshold', 'opening_stock']),
                'image_path' => $request->file('image')?->store('products', 'public'),
            ]);

            $openingStock = $request->integer('opening_stock');
            $product->inventory()->create([
                'quantity' => $openingStock,
                'low_stock_threshold' => $request->integer('low_stock_threshold'),
            ]);

            if ($openingStock > 0) {
                $product->stockMovements()->create([
                    'user_id' => $request->user()->id,
                    'type' => StockMovementType::Restock,
                    'quantity_change' => $openingStock,
                    'quantity_after' => $openingStock,
                    'note' => 'Opening stock',
                ]);
            }

            return $product;
        });

        return redirect()->route('admin.products.edit', $product)->with('status', "{$product->name} added.");
    }

    public function edit(Product $product): View
    {
        $product->load(['category', 'inventory']);

        return view('admin.products.edit', [
            'product' => $product,
            'categories' => Category::query()->orderBy('sort_order')->get(),
            'movements' => $product->stockMovements()->with(['user', 'order'])->latest('id')->limit(12)->get(),
            'unitsSold' => (int) $product->orderItems()->whereHas('order', fn (Builder $order) => $order->countingAsSales())->sum('quantity'),
            'hasOrders' => $product->orderItems()->exists(),
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $oldImage = $product->image_path;
        $data = $request->safe()->except(['image', 'remove_image', 'low_stock_threshold']);

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('products', 'public');
        } elseif ($request->boolean('remove_image')) {
            $data['image_path'] = null;
        }

        DB::transaction(function () use ($product, $data, $request): void {
            $product->update($data);
            $product->inventory()->updateOrCreate([], ['low_stock_threshold' => $request->integer('low_stock_threshold')]);
        });

        if ($oldImage && $oldImage !== $product->image_path) {
            Storage::disk('public')->delete($oldImage);
        }

        return redirect()->route('admin.products.edit', $product)->with('status', "{$product->name} saved.");
    }

    /**
     * Products that were ever ordered stay (hide them instead), so order
     * history and sales figures keep pointing at them.
     */
    public function destroy(Product $product): RedirectResponse
    {
        if ($product->orderItems()->exists()) {
            return back()->withErrors(['product' => "{$product->name} has been ordered before, so it can't be deleted. Hide it from the store instead."]);
        }

        $product->delete();

        if ($product->image_path) {
            Storage::disk('public')->delete($product->image_path);
        }

        return redirect()->route('admin.products.index')->with('status', "{$product->name} deleted.");
    }
}
