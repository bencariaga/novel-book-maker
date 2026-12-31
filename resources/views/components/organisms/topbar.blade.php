@props ([
    'title' => null,
    'breadcrumbs' => [],
])

<header {{ $attributes->merge(['class' => 'workspace-topbar p-3.5 sm:p-4 lg:p-5 flex flex-wrap items-center justify-between gap-3']) }}>
    <div class="flex items-center gap-3">
        {{-- Mobile Menu Hamburger Button --}}
        <button type="button" @click="mobileMenuOpen = !mobileMenuOpen" aria-controls="mobile-navigation-dialog" :aria-expanded="mobileMenuOpen" class="flex h-10 w-10 cursor-pointer items-center justify-center rounded-xl border border-slate-300 bg-slate-200/70 text-slate-700 hover:bg-slate-300 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600 lg:hidden dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700" aria-label="Toggle navigation menu">
            <i class="fa-solid fa-bars text-sm" aria-hidden="true"></i>
        </button>

        <div>
            @if (!empty($breadcrumbs))
                <x-molecules.breadcrumbs :items="$breadcrumbs" class="mb-1 hidden sm:flex" />
            @endif

            <h1 data-page-title class="flex items-center gap-2 text-base font-bold tracking-tight text-slate-900 sm:text-lg dark:text-slate-100">{{ $title ?? config('app.name', 'Novel Book Maker') }}</h1>
        </div>
    </div>

    {{-- Topbar Utilities: Search + Theme Toggle + User Actions --}}
    <div class="flex items-center gap-2.5">
        {{-- Global Search Bar --}}
        @if (! request()->routeIs('search.index'))
            <div class="hidden md:block md:w-80 lg:w-96 xl:w-[28rem]">
                <x-molecules.search-input wrapper-class="relative w-full" />
            </div>

            {{-- Mobile Search Icon Link --}}
            <a href="{{ route('search.index') }}" wire:navigate class="flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-500 hover:text-teal-700 md:hidden dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400" aria-label="Search">
                <i class="fa-solid fa-magnifying-glass text-xs" aria-hidden="true"></i>
            </a>
        @endif

        {{-- Dark / Light Mode Switcher --}}
        <x-atoms.theme-toggle small />
    </div>
</header>
