@props([
    'placeholder' => 'Search novels, characters, settings, and franchises...',
    'action' => route('search.index'),
    'wireModel' => null,
    'inputClass' => 'w-full rounded-xl border border-slate-200 bg-white/70 py-2 pr-12 pl-9 text-xs text-slate-800 placeholder:text-slate-400 focus:border-teal-600 focus:bg-white focus:ring-1 focus:ring-teal-600 focus:outline-none dark:border-slate-800 dark:bg-slate-900/70 dark:text-slate-100 dark:focus:border-teal-500',
    'iconClass' => 'pl-3.5',
    'wrapperClass' => 'relative w-full max-w-md',
    'id' => null,
    'showShortcut' => true,
])

@if ($wireModel)
    <div {{ $attributes->merge(['class' => $wrapperClass]) }}>
@else
    <form action="{{ $action }}" method="GET" {{ $attributes->merge(['class' => $wrapperClass]) }}>
@endif
    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center {{ $iconClass }} text-slate-400">
        <i class="fa-solid fa-magnifying-glass text-xs"></i>
    </div>

    <input
        type="search"
        @if ($id) id="{{ $id }}" @endif
        @if ($wireModel)
            wire:model.live.debounce.250ms="{{ $wireModel }}"
        @else
            name="query"
        @endif
        value="{{ request('query', '') }}"
        placeholder="{{ $placeholder }}"
        class="{{ $inputClass }}"
    />

    @if ($showShortcut)
        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-2.5">
            <kbd class="hidden rounded-md border border-slate-200 bg-slate-50 px-1.5 py-0.5 text-[10px] font-semibold text-slate-400 sm:inline-block dark:border-slate-700 dark:bg-slate-800">
                /
            </kbd>
        </div>
    @endif
@if ($wireModel)
    </div>
@else
    </form>
@endif
