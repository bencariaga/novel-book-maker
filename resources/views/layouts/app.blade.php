<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full {{ request()->cookie('novel-theme') === 'dark' ? 'dark' : '' }}">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <meta name="csrf-token" content="{{ csrf_token() }}" />

        <title>
            {{ isset($title) ? $title . ' | ' . config('app.name', 'Novel Book Maker') : config('app.name', 'Novel Book Maker') }}
        </title>
        <link rel="icon" type="image/png" href="{{ asset('images/novel-book-maker-logo.png') }}" />

        <script>
            (function() {
                try {
                    const cookieMatch = document.cookie.match(/(?:^|;\s*)novel-theme=([^;]*)/);
                    const cookieTheme = cookieMatch ? decodeURIComponent(cookieMatch[1]) : null;
                    const saved = localStorage.getItem('novel-theme') || cookieTheme;
                    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                    const isDark = saved === 'dark' || (!saved && prefersDark);
                    document.documentElement.classList.toggle('dark', isDark);
                } catch (e) {}
            })();
        </script>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>

    <body class="h-full" x-data="{ mobileMenuOpen: false }">
        @php
            $currentNav = match (true) {
                request()->routeIs('dashboard') => 'dashboard',
                request()->routeIs('search.*') || request()->routeIs('search.index') => 'search',
                request()->routeIs('franchises.*') => 'franchises',
                request()->routeIs('novels.*') => 'novels',
                request()->routeIs('characters.*') => 'characters',
                default => 'dashboard',
            };

            $navItems = [
                ['label' => 'Dashboard', 'href' => route('dashboard'), 'icon' => 'fa-house', 'pattern' => 'dashboard'],
                ['label' => 'Search', 'href' => route('search.index'), 'icon' => 'fa-magnifying-glass', 'pattern' => 'search'],
                ['label' => 'Franchises', 'href' => route('franchises.index'), 'icon' => 'fa-earth-americas', 'pattern' => 'franchises'],
                ['label' => 'Novels', 'href' => route('novels.index'), 'icon' => 'fa-book-open', 'pattern' => 'novels'],
                ['label' => 'Characters', 'href' => route('characters.index'), 'icon' => 'fa-user-group', 'pattern' => 'characters'],
            ];

            $pageTitle = $title ?? null;
        @endphp

        <div class="min-h-full px-2.5 py-3 sm:px-4 sm:py-4 lg:px-6">
            <div id="nprogress-bar" aria-hidden="true"></div>
            <x-atoms.toast />
            <a
                href="#main-content"
                class="sr-only z-[60] rounded-lg bg-white px-4 py-2 font-semibold text-slate-900 shadow-lg focus:not-sr-only focus:fixed focus:top-3 focus:left-3 dark:bg-slate-900 dark:text-white"
            >
                Skip to main content
            </a>
            <div class="mx-auto flex min-h-[calc(100vh-2rem)] max-w-[1700px] gap-4 xl:gap-6">
                {{-- DESKTOP PERSISTENT SIDEBAR --}}
                @auth
                    <div class="hidden w-72 shrink-0 lg:block">
                        <x-organisms.sidebar :current-nav="$currentNav" :nav-items="$navItems" />
                    </div>
                @endauth

                {{-- MAIN WORKSPACE REGION --}}
                <div class="flex min-w-0 flex-1 flex-col gap-4">
                    <x-organisms.topbar :title="$pageTitle" :breadcrumbs="$breadcrumbs ?? []" />

                    <main id="main-content" class="workspace-main flex-1" tabindex="-1">
                        @hasSection('content')
                            @yield('content')
                        @else
                            {{ $slot ?? '' }}
                        @endif
                    </main>
                </div>
            </div>
            {{-- MOBILE RESPONSIVE DRAWER / SIDEBAR OVERLAY --}}
            @auth
                <div
                    id="mobile-navigation-dialog"
                    x-show="mobileMenuOpen"
                    x-cloak
                    class="fixed inset-0 z-50 flex lg:hidden"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="mobile-navigation-title"
                    @keydown.escape.window="mobileMenuOpen = false"
                >
                    {{-- Backdrop blur --}}
                    <div
                        x-show="mobileMenuOpen"
                        x-transition:enter="transition-opacity ease-linear duration-200"
                        x-transition:enter-start="opacity-0"
                        x-transition:enter-end="opacity-100"
                        x-transition:leave="transition-opacity ease-linear duration-200"
                        x-transition:leave-start="opacity-100"
                        x-transition:leave-end="opacity-0"
                        @click="mobileMenuOpen = false"
                        class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs"
                    ></div>

                    {{-- Off-canvas Drawer Panel --}}
                    <div
                        x-show="mobileMenuOpen"
                        x-trap.inert.noscroll="mobileMenuOpen"
                        x-transition:enter="transition ease-in-out duration-300 transform"
                        x-transition:enter-start="-translate-x-full"
                        x-transition:enter-end="translate-x-0"
                        x-transition:leave="transition ease-in-out duration-300 transform"
                        x-transition:leave-start="translate-x-0"
                        x-transition:leave-end="-translate-x-full"
                        class="relative mr-16 flex w-full max-w-xs flex-1 flex-col bg-white p-4 shadow-xl dark:bg-slate-900"
                    >
                        <div class="flex items-center justify-between border-b border-slate-200 pb-3 dark:border-slate-800">
                            <div class="flex items-center gap-2">
                                <img
                                    src="{{ asset('images/novel-book-maker-logo.png') }}"
                                    alt="Logo"
                                    class="h-8 w-8 rounded-lg"
                                />
                                <span class="font-display text-sm font-bold">Novel Book Maker</span>
                                <span id="mobile-navigation-title" class="sr-only">Main navigation</span>
                            </div>
                            <button
                                type="button"
                                @click="mobileMenuOpen = false"
                                aria-label="Close navigation menu"
                                class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800"
                            >
                                <i class="fa-solid fa-xmark text-sm" aria-hidden="true"></i>
                            </button>
                        </div>

                        <div class="mt-4 flex-1 overflow-y-auto">
                            <x-molecules.sidebar-nav :items="$navItems" :active="$currentNav" />
                        </div>

                        <div class="border-t border-slate-200 pt-4 dark:border-slate-800">
                            <div class="flex items-center justify-between">
                                <a href="{{ route('profile.edit') }}" class="group block text-xs hover:opacity-80">
                                    <p class="font-bold text-slate-800 group-hover:text-primary-600 dark:text-slate-200 dark:group-hover:text-primary-400">{{ auth()->user()->name }}</p>
                                    <p class="max-w-[180px] truncate text-slate-400">{{ auth()->user()->email }}</p>
                                </a>
                                <form action="{{ route('logout') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="text-xs font-bold text-rose-600 hover:underline">
                                        Logout
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            @endauth
        </div>
        @livewireScripts
    </body>
</html>
