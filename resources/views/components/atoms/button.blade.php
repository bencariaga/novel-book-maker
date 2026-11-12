@props(['type' => 'button', 'variant' => 'primary', 'icon' => null])

@php
    $baseClasses = 'flex items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold leading-6 transition-all duration-200 focus-visible:outline-2 focus-visible:outline-offset-2';

    $variants = [
        'primary' => 'primary-button w-full shadow-sm hover:-translate-y-0.5 hover:shadow-md',
        'secondary' => 'secondary-button w-full hover:-translate-y-0.5 hover:shadow-sm',
        'ghost' => 'ghost-button w-auto hover:-translate-y-0.5 hover:shadow-sm',
    ];

    $variantClass = $variants[$variant] ?? $variants['primary'];
    $classes = "{$baseClasses} {$variantClass}";
@endphp

<button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
    @if ($icon)
        <i class="fa-solid {{ $icon }} {{ $variant === 'ghost' ? 'w-4' : '' }}"></i>
    @endif

    <span>{{ $slot }}</span>
</button>
