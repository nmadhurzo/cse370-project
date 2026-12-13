<?php

namespace App\Http\Controllers\Admin;

use App\Actions\AdjustStock;
use App\Enums\StockMovementType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdjustStockRequest;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class ProductStockController extends Controller
{
    public function store(AdjustStockRequest $request, Product $product, AdjustStock $adjustStock): RedirectResponse
    {
        try {
            $movement = $adjustStock->handle(
                $product,
                $request->enum('type', StockMovementType::class),
                $request->integer('quantity_change'),
                $request->user(),
                $request->validated('note'),
            );
        } catch (ValidationException $exception) {
            return redirect()->to(route('admin.products.edit', $product).'#stock')
                ->withErrors($exception->errors(), 'stock')
                ->withInput();
        }

        return redirect()->to(route('admin.products.edit', $product).'#stock')
            ->with('stock_status', "Stock for {$product->name} is now {$movement->quantity_after}.");
    }
}
