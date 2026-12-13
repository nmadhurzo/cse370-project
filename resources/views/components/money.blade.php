@props(['amount'])

@php($value = round((float) $amount, 2))

<span {{ $attributes }}>৳{{ number_format($value, fmod($value, 1.0) === 0.0 ? 0 : 2) }}</span>
