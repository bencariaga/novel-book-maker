@props(['items' => [], 'active' => 'dashboard'])

<nav aria-label="Primary navigation" {{ $attributes->merge(['class' => 'space-y-1']) }}>
    @foreach ($items as $item)
        @php
            $isActive = ($item['pattern'] ?? null) === $active;
        @endphp

        <a
            href="{{ $item['href'] ?? '#' }}"
            @if (!str_contains($item['href'] ?? '', '#')) wire:navigate @endif
            @if ($isActive) aria-current="page" @endif
            @click="mobileMenuOpen = false"
            class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-xs font-semibold transition-all duration-150 {{ $isActive ? 'bg-teal-50/90 text-teal-900 shadow-xs ring-1 ring-teal-200/80 dark:bg-teal-950/70 dark:text-teal-200 dark:ring-teal-900/80 font-bold' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800/80 dark:hover:text-slate-100' }}"
        >
            <span class="flex h-7 w-7 items-center justify-center rounded-lg {{ $isActive ? 'bg-teal-700 text-white shadow-xs' : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400' }}">
                <i class="fa-solid {{ $item['icon'] ?? 'fa-circle' }} text-xs"></i>
            </span>

            <span class="flex-1 truncate">{{ $item['label'] }}</span>

            @if (!empty($item['badge']))
                <span class="rounded-full bg-slate-200/70 px-2 py-0.5 text-[10px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                    {{ $item['badge'] }}
                </span>
            @endif
        </a>
    @endforeach
</nav>
