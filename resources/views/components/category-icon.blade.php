@props(['category'])

@php($style = config('store.category_styles.'.$category->slug, config('store.default_style')))

<span {{ $attributes->merge(['class' => 'category-icon']) }} style="--tint: {{ $style['tint'] }}" aria-hidden="true">{{ $style['emoji'] }}</span>
