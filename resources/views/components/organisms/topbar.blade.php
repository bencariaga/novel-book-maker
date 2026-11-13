@props([
    'title' => null,
    'breadcrumbs' => [],
])

<header {{ $attributes->merge(['class' => 'workspace-topbar p-3.5 sm:p-4 lg:p-5 flex flex-wrap items-center justify-between gap-3']) }}>
    <div class="flex items-center gap-3">
        {{-- Mobile Menu Hamburger Button --}}
        <button
            type="button"
            @click="mobileMenuOpen = ! mobileMenuOpen"
            aria-controls="mobile-navigation-dialog"
            :aria-expanded="mobileMenuOpen"
            class="flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-50 lg:hidden dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300"
            aria-label="Toggle navigation menu"
        >
            <i class="fa-solid fa-bars text-sm" aria-hidden="true"></i>
        </button>

        <div>
            @if (!empty($breadcrumbs))
                <x-molecules.breadcrumbs :items="$breadcrumbs" class="mb-1 hidden sm:flex" />
            @endif

            <h1 class="flex items-center gap-2 text-base font-bold tracking-tight text-slate-900 sm:text-lg dark:text-slate-100">
                {{ $title ?? config('app.name', 'Novel Book Maker') }}
            </h1>
        </div>
    </div>

    {{-- Topbar Utilities: Search + Theme Toggle + User Actions --}}
    <div class="flex items-center gap-2.5">
        {{-- Global Search Bar --}}
        <div class="hidden w-64 md:block lg:w-72">
            <x-molecules.search-input />
        </div>

        {{-- Mobile Search Icon Link --}}
        <a
            href="{{ route('search.index') }}"
            wire:navigate
            class="flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-500 transition hover:text-teal-700 md:hidden dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400"
            aria-label="Search"
        >
            <i class="fa-solid fa-magnifying-glass text-xs" aria-hidden="true"></i>
        </a>

        {{-- Dark / Light Mode Switcher --}}
        <button
            type="button"
            class="theme-toggle theme-toggle-small"
            data-theme-toggle
            aria-label="Toggle dark mode"
            aria-pressed="false"
        >
            <span class="theme-toggle-track">
                <span class="theme-toggle-indicator"></span>
                <span class="theme-toggle-option sun is-active" data-theme-option="sun" aria-hidden="true">
                    <i class="fa-solid fa-sun"></i>
                </span>
                <span class="theme-toggle-option moon" data-theme-option="moon" aria-hidden="true">
                    <i class="fa-solid fa-moon"></i>
                </span>
            </span>
        </button>

        @auth
            <form action="{{ route('logout') }}" method="POST" class="hidden sm:inline-block">
                @csrf
                <button type="submit" class="ghost-button px-3 py-1.5 text-xs">
                    <i class="fa-solid fa-arrow-right-from-bracket"></i> Logout
                </button>
            </form>
        @endauth
    </div>
</header>
