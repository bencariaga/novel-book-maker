@props (['type' => 'button', 'variant' => 'primary', 'icon' => null, 'full' => false])

@php
	$baseClasses = 'group inline-flex cursor-pointer items-center justify-center gap-2 rounded-xl text-xs font-bold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 disabled:opacity-60 disabled:cursor-not-allowed data-loading:opacity-75 data-loading:pointer-events-none';

	$variants = [
		'primary' => 'primary-button shadow-xs hover:shadow-md',
		'secondary' => 'secondary-button hover:shadow-xs',
		'ghost' => 'ghost-button',
		'danger' => 'bg-rose-600 text-white hover:bg-rose-700 shadow-xs hover:shadow-md px-3.5 py-2',
	];

	$variantClass = $variants[$variant] ?? $variants['primary'];
	$widthClass = $full ? 'w-full' : '';
	$classes = "{$baseClasses} {$variantClass} {$widthClass}";
	$hasLivewireLoading = $type === 'submit' || $attributes->whereStartsWith('wire:click')->isNotEmpty();
@endphp

<button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
    @if ($icon)
        @if ($hasLivewireLoading)
            <span class="inline-flex items-center group-data-loading:hidden" aria-hidden="true">
                <i class="fa-solid {{ $icon }}"></i>
            </span>
            <span class="hidden items-center group-data-loading:inline-flex" aria-hidden="true">
                <i class="fa-solid fa-spinner fa-spin"></i>
            </span>
        @else
            <i class="fa-solid {{ $icon }}" aria-hidden="true"></i>
        @endif
    @endif

    <span>{{ $slot }}</span>
</button>
