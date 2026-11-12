@props([
    'items' => [],
])

@if (!empty($items))
    <nav
        aria-label="Breadcrumb"
        {{ $attributes->merge(['class' => 'flex items-center text-xs text-slate-500 dark:text-slate-400']) }}
    >
        <ol class="inline-flex items-center gap-1.5 sm:gap-2">
            @foreach ($items as $item)
                <li class="inline-flex items-center">
                    @if (!$loop->first)
                        <i class="fa-solid fa-chevron-right mr-1.5 text-[9px] text-slate-300 sm:mr-2 dark:text-slate-600"></i>
                    @endif

                    @if (!empty($item['url']) && !$loop->last)
                        <a
                            href="{{ $item['url'] }}"
                            class="inline-flex items-center gap-1.5 font-medium transition hover:text-teal-700 dark:hover:text-teal-400"
                        >
                            @if (!empty($item['icon']))
                                <i class="fa-solid {{ $item['icon'] }} text-[11px]"></i>
                            @endif
                            <span class="max-w-[150px] truncate sm:max-w-[200px]">{{ $item['label'] }}</span>
                        </a>
                    @else
                        <span
                            class="inline-flex items-center gap-1.5 font-semibold text-slate-800 dark:text-slate-200"
                            aria-current="page"
                        >
                            @if (!empty($item['icon']))
                                <i class="fa-solid {{ $item['icon'] }} text-[11px] text-teal-600"></i>
                            @endif
                            <span class="max-w-[180px] truncate sm:max-w-[260px]">{{ $item['label'] }}</span>
                        </span>
                    @endif
                </li>
            @endforeach
        </ol>
    </nav>
@endif
