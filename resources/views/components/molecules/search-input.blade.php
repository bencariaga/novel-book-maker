@props ([
    'placeholder' => 'Search novels, franchises, characters, and settings...',
    'action' => route('search.index'),
    'wireModel' => null,
    'inputClass' => 'field-input pl-10 pr-12 text-sm',
    'iconClass' => 'pl-3.5',
    'wrapperClass' => 'relative w-full max-w-md',
    'id' => null,
    'showShortcut' => true,
    'debounce' => '250ms',
])

@if ($wireModel)
    <div {{ $attributes->except('aria-label')->merge(['class' => $wrapperClass]) }}>
@else
    <form action="{{ $action }}" method="GET" {{ $attributes->except('aria-label')->merge(['class' => $wrapperClass]) }}>
@endif
<div class="pointer-events-none absolute inset-y-0 left-0 flex items-center {{ $iconClass }} text-slate-400">
    <i class="fa-solid fa-magnifying-glass text-xs" aria-hidden="true"></i>
</div>

<input
    type="search"
    @if ($id) id="{{ $id }}" @endif
    @if ($wireModel)
        wire:model.live.debounce.{{ $debounce ?? '250ms' }}="{{ $wireModel }}"
    @else
        name="query"
    @endif
    {{ $attributes->only('aria-label') }}
    value="{{ request('query', '') }}"
    placeholder="{{ $placeholder }}"
    class="{{ $inputClass }}"
/>

@if ($showShortcut)
    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-2.5">
        <kbd class="hidden rounded-md border border-slate-200 bg-slate-50 px-1.5 py-0.5 text-[10px] font-semibold text-slate-400 sm:inline-block dark:border-slate-700 dark:bg-slate-800">/</kbd>
    </div>
@endif
@if ($wireModel)
    </div>
@else
    </form>
@endif
