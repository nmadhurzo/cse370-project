@props(['method'])

@php($style = match ($method) {
    App\Enums\PaymentMethod::Bkash => ['class' => 'pay-icon-bkash', 'content' => 'b'],
    App\Enums\PaymentMethod::Nagad => ['class' => 'pay-icon-nagad', 'content' => 'N'],
    default => ['class' => 'pay-icon-cod', 'content' => null],
})

<span {{ $attributes->merge(['class' => 'pay-icon '.$style['class']]) }} aria-hidden="true">
    @if ($style['content'])
        {{ $style['content'] }}
    @else
        <i class="bi bi-cash-stack"></i>
    @endif
</span>
