@props(['product'])

@php($quantity = $product->stockQuantity())

@if ($quantity === 0)
    <span {{ $attributes->merge(['class' => 'stock stock-out']) }}><i class="bi bi-x-circle"></i> Out of stock</span>
@elseif ($product->inventory->isLow())
    <span {{ $attributes->merge(['class' => 'stock stock-low']) }}><i class="bi bi-exclamation-circle"></i> Only {{ $quantity }} left</span>
@else
    <span {{ $attributes->merge(['class' => 'stock stock-in']) }}><i class="bi bi-check-circle"></i> In stock</span>
@endif
