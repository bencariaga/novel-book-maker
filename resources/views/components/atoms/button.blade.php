@props(['type' => 'button', 'variant' => 'primary', 'icon' => null])

@php
    $baseClasses = 'flex items-center justify-center gap-2 rounded-xl text-sm font-semibold leading-6 transition focus-visible:outline-2 focus-visible:outline-offset-2';

    $variants = [
        'primary' => 'primary-button w-full',
        'secondary' => 'secondary-button w-full',
        'ghost' => 'ghost-button w-auto',
    ];

    $variantClass = $variants[$variant] ?? $variants['primary'];
    $classes = "{$baseClasses} {$variantClass}";
@endphp

<button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
    @if($icon) <i class="fa-solid {{ $icon }} {{ $variant === 'ghost' ? 'w-4' : '' }}"></i> @endif

    <span>{{ $slot }}</span>
</button>
