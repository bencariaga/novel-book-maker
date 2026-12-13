@props (['type' => 'button', 'variant' => 'primary', 'icon' => null, 'full' => false])

@php
    $baseClasses = 'group inline-flex items-center justify-center gap-2 rounded-xl text-xs font-bold focus-visible:outline-2 focus-visible:outline-offset-2 disabled:opacity-60 disabled:cursor-not-allowed data-loading:opacity-75 data-loading:pointer-events-none';

    $variants = [
        'primary' => 'primary-button shadow-xs hover:shadow-md',
        'secondary' => 'secondary-button hover:shadow-xs',
        'ghost' => 'ghost-button',
        'danger' => 'bg-rose-600 text-white hover:bg-rose-700 shadow-xs hover:shadow-md px-3.5 py-2',
    ];

    $variantClass = $variants[$variant] ?? $variants['primary'];
    $widthClass = $full ? 'w-full' : '';
    $classes = "{$baseClasses} {$variantClass} {$widthClass}";
@endphp

<button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
    @if ($icon)
        <i class="fa-solid {{ $icon }} group-data-loading:hidden" aria-hidden="true"></i>
        <i class="fa-solid fa-spinner fa-spin hidden group-data-loading:inline-block" aria-hidden="true"></i>
    @endif

    <span>{{ $slot }}</span>
</button>
