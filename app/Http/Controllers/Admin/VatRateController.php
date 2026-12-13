<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateVatRatesRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class VatRateController extends Controller
{
    public function edit(): View
    {
        return view('admin.vat-rates.edit', [
            'categories' => Category::query()->withCount('products')->orderBy('sort_order')->get(),
        ]);
    }

    /**
     * Save the rates. New rates apply to orders placed from now on; placed
     * orders keep the VAT they were charged.
     */
    public function update(UpdateVatRatesRequest $request): RedirectResponse
    {
        $rates = $request->validated('rates');

        Category::query()->whereIn('id', array_keys($rates))->get()
            ->each(fn (Category $category) => $category->update(['vat_rate' => $rates[$category->id]]));

        return redirect()->route('admin.vat-rates.edit')->with('status', 'VAT rates saved. They apply to new orders.');
    }
}
