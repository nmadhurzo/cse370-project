<?php

namespace App\Enums;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;

enum ProductSort: string
{
    case Featured = 'featured';
    case Newest = 'newest';
    case PriceLowToHigh = 'price_asc';
    case PriceHighToLow = 'price_desc';
    case Name = 'name';

    public function label(): string
    {
        return match ($this) {
            self::Featured => 'Featured',
            self::Newest => 'Newest',
            self::PriceLowToHigh => 'Price: low to high',
            self::PriceHighToLow => 'Price: high to low',
            self::Name => 'Name (A–Z)',
        };
    }

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function apply(Builder $query): Builder
    {
        return match ($this) {
            self::Featured => $query->orderByDesc('is_featured')->orderBy('name'),
            self::Newest => $query->latest('id'),
            self::PriceLowToHigh => $query->orderBy('price')->orderBy('name'),
            self::PriceHighToLow => $query->orderByDesc('price')->orderBy('name'),
            self::Name => $query->orderBy('name'),
        };
    }
}
