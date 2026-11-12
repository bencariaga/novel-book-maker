@props([
    'orientation' => 'horizontal',
    'label' => null,
])

@if ($orientation === 'vertical')
    <div {{ $attributes->merge(['class' => 'inline-block h-full min-h-[1em] w-px self-stretch bg-slate-200 dark:bg-slate-800']) }}></div>
@else
    @if ($label)
        <div {{ $attributes->merge(['class' => 'relative my-4 flex items-center justify-center']) }}>
            <div class="absolute inset-0 flex items-center" aria-hidden="true">
                <div class="w-full border-t border-slate-200 dark:border-slate-800"></div>
            </div>
            <span class="relative bg-white px-3 text-[11px] font-semibold tracking-wider text-slate-400 uppercase dark:bg-slate-900">
                {{ $label }}
            </span>
        </div>
    @else
        <hr {{ $attributes->merge(['class' => 'my-4 border-0 border-t border-slate-200 dark:border-slate-800']) }} />
    @endif
@endif
