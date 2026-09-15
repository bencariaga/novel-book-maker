@props(['type' => 'button', 'variant' => 'primary', 'icon' => null])

@php
    $baseClasses = 'flex items-center justify-center gap-2 rounded-xl text-sm font-semibold leading-6 transition focus-visible:outline-2 focus-visible:outline-offset-2';

    $variants = [
        'primary' => 'bg-teal-700 px-4 py-3 text-white shadow-lg shadow-teal-900/20 hover:bg-teal-800 focus-visible:outline-teal-700 w-full',
        'ghost' => 'nav-link w-auto bg-white/60 dark:bg-slate-900/60',
    ];

    $variantClass = $variants[$variant] ?? $variants['primary'];
    $classes = "{$baseClasses} {$variantClass}";
@endphp

<button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
    @if($icon) <i class="fa-solid {{ $icon }} {{ $variant === 'ghost' ? 'w-4' : '' }}"></i> @endif

    <span>{{ $slot }}</span>
</button>
