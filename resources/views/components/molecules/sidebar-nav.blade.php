@props(['items' => [], 'active' => 'dashboard'])

<nav {{ $attributes->merge(['class' => 'space-y-2']) }}>
    @foreach ($items as $item)
        @php
            $isActive = ($item['pattern'] ?? null) === $active;
        @endphp

        <a
            href="{{ $item['href'] ?? '#' }}"
            class="nav-link {{ $isActive ? 'nav-link-active' : '' }}"
        >
            <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                <i class="fa-solid {{ $item['icon'] ?? 'fa-circle' }} text-sm"></i>
            </span>

            <span>{{ $item['label'] }}</span>
        </a>
    @endforeach
</nav>
