@props(['product'])

@php
    $style = config('store.category_styles.'.$product->category->slug, config('store.default_style'));
    $emoji = collect(config('store.product_emoji'))
        ->first(fn (string $emoji, string $keyword): bool => str_contains(mb_strtolower($product->name), $keyword), $style['emoji']);
@endphp

@if ($product->image_path)
    <img src="{{ Storage::url($product->image_path) }}" alt="{{ $product->name }}" {{ $attributes->merge(['class' => 'product-image object-fit-cover']) }}>
@else
    <div role="img" aria-label="{{ $product->name }}" style="--tint: {{ $style['tint'] }}" {{ $attributes->merge(['class' => 'product-image product-image-placeholder']) }}>
        <span>{{ $emoji }}</span>
    </div>
@endif
