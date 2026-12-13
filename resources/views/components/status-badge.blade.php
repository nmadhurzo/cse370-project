@props(['status'])

<span {{ $attributes->merge(['class' => 'status-badge tone-'.$status->tone()]) }}>{{ $status->label() }}</span>
