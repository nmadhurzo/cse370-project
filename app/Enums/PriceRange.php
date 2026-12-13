<?php

namespace App\Enums;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;

/**
 * Preset price bands for the product filter. Lower bound inclusive, upper bound exclusive.
 */
enum PriceRange: string
{
    case Under100 = 'under-100';
    case From100To300 = '100-300';
    case From300To600 = '300-600';
    case Over600 = '600-plus';

    public function label(): string
    {
        return match ($this) {
            self::Under100 => 'Under ৳100',
            self::From100To300 => '৳100 – ৳300',
            self::From300To600 => '৳300 – ৳600',
            self::Over600 => '৳600 and above',
        };
    }

    /**
     * @return array{0: ?int, 1: ?int}
     */
    public function bounds(): array
    {
        return match ($this) {
            self::Under100 => [null, 100],
            self::From100To300 => [100, 300],
            self::From300To600 => [300, 600],
            self::Over600 => [600, null],
        };
    }

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function apply(Builder $query): Builder
    {
        [$min, $max] = $this->bounds();

        return $query
            ->when($min !== null, fn (Builder $query) => $query->where('price', '>=', $min))
            ->when($max !== null, fn (Builder $query) => $query->where('price', '<', $max));
    }
}
