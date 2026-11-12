@props(['type' => 'button', 'variant' => 'primary', 'icon' => null, 'full' => false])

@php
    $baseClasses = 'inline-flex items-center justify-center gap-2 rounded-xl text-xs font-bold transition-all duration-200 focus-visible:outline-2 focus-visible:outline-offset-2 disabled:opacity-60 disabled:cursor-not-allowed';

    $variants = [
        'primary' => 'primary-button shadow-xs hover:-translate-y-0.5 hover:shadow-md',
        'secondary' => 'secondary-button hover:-translate-y-0.5 hover:shadow-xs',
        'ghost' => 'ghost-button hover:-translate-y-0.5',
        'danger' => 'bg-rose-600 text-white hover:bg-rose-700 shadow-xs hover:shadow-md px-3.5 py-2',
    ];

    $variantClass = $variants[$variant] ?? $variants['primary'];
    $widthClass = $full ? 'w-full' : '';
    $classes = "{$baseClasses} {$variantClass} {$widthClass}";
@endphp

<button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
    @if ($icon)
        <i class="fa-solid {{ $icon }}"></i>
    @endif

    <span>{{ $slot }}</span>
</button>
