<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />

    <title>
        {{ isset($title) ? $title . ' | ' . config('app.name', 'Novel Book Maker') : config('app.name', 'Novel Book Maker') }}
    </title>
    <link rel="icon" type="image/png" href="{{ asset('images/novel-book-maker-logo.png') }}" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="h-full">
    @php
        $currentNav = match (true) {
            request()->routeIs('dashboard') => 'dashboard',
            request()->routeIs('novels.*') => 'novels',
            request()->routeIs('franchises.*') => 'franchises',
            request()->routeIs('characters.*') => 'characters',
            request()->routeIs('search.index') => 'search',
            default => 'dashboard',
        };

        $navItems = [
            ['label' => 'Dashboard', 'href' => route('dashboard'), 'icon' => 'fa-house', 'pattern' => 'dashboard'],
            ['label' => 'Novels', 'href' => route('dashboard') . '#novels', 'icon' => 'fa-book-open', 'pattern' => 'novels'],
            ['label' => 'Characters', 'href' => route('characters.index'), 'icon' => 'fa-user-group', 'pattern' => 'characters'],
            ['label' => 'Franchises', 'href' => route('dashboard'), 'icon' => 'fa-earth-americas', 'pattern' => 'franchises'],
            ['label' => 'Search', 'href' => route('search.index'), 'icon' => 'fa-magnifying-glass', 'pattern' => 'search'],
        ];
    @endphp

    <div class="min-h-full px-3 py-4 lg:px-6">
        <div class="mx-auto flex min-h-[calc(100vh-2rem)] max-w-[1600px] gap-4 xl:gap-6">
            @auth
                <aside class="workspace-sidebar hidden w-72 shrink-0 p-5 lg:flex lg:flex-col">
                    <div class="flex items-center gap-3">
                        <img
                            src="{{ asset('images/novel-book-maker-logo.png') }}"
                            alt="Novel Book Maker"
                            class="h-11 w-11 rounded-xl border border-slate-200 bg-white p-1.5 shadow-sm"
                        />
                        <div>
                            <p class="page-kicker">Workspace</p>
                            <h2 class="text-base font-semibold text-slate-900 dark:text-slate-100">Novel Book Maker</h2>
                        </div>
                    </div>

                    <div class="mt-7">
                        <p class="px-3 text-[0.68rem] font-semibold tracking-[0.18em] text-slate-400 uppercase">
                            Navigation
                        </p>
                        <x-molecules.sidebar-nav :items="$navItems" :active="$currentNav" class="mt-3" />
                    </div>

                    <div class="mt-auto rounded-2xl border border-slate-200 bg-white/65 p-4 dark:border-slate-800 dark:bg-slate-900/60">
                        <p class="text-xs font-semibold tracking-[0.16em] text-slate-400 uppercase">Signed in</p>
                        <p class="mt-2 text-sm font-semibold text-slate-900 dark:text-slate-100">
                            {{ auth()->user()->name }}
                        </p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ auth()->user()->email }}</p>
                    </div>
                </aside>
            @endauth

            <div class="flex min-w-0 flex-1 flex-col gap-4">
                <header class="workspace-topbar p-4 lg:p-5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <img
                                src="{{ asset('images/novel-book-maker-logo.png') }}"
                                alt="Novel Book Maker"
                                class="h-10 w-10 rounded-xl border border-slate-200 bg-white p-1.5 shadow-sm lg:hidden"
                            />
                            <div>
                                <p class="page-kicker">Creative workspace</p>
                                <h1 class="mt-1 text-lg font-semibold text-slate-900 dark:text-slate-100">
                                    {{ isset($title) ? $title : config('app.name', 'Novel Book Maker') }}
                                </h1>
                            </div>
                        </div>

                        <div class="flex items-center gap-2.5">
                            <div class="header-crest" aria-hidden="true">
                                <i class="fa-solid fa-book-open-reader text-[0.8rem]"></i>
                            </div>

                            <button
                                type="button"
                                class="theme-toggle theme-toggle-small"
                                data-theme-toggle
                                aria-label="Toggle dark mode"
                                aria-pressed="false"
                            >
                                <span class="theme-toggle-track">
                                    <span class="theme-toggle-indicator"></span>
                                    <span
                                        class="theme-toggle-option sun is-active"
                                        data-theme-option="sun"
                                        aria-hidden="true"
                                    >
                                        <i class="fa-solid fa-sun"></i>
                                    </span>
                                    <span class="theme-toggle-option moon" data-theme-option="moon" aria-hidden="true">
                                        <i class="fa-solid fa-moon"></i>
                                    </span>
                                </span>
                            </button>

                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="ghost-button">Logout</button>
                            </form>
                        </div>
                    </div>

                    <div class="mt-4 flex gap-2 overflow-x-auto pb-1 lg:hidden">
                        @foreach ($navItems as $item)
                            <a
                                href="{{ $item['href'] }}"
                                class="nav-link {{ $item['pattern'] === $currentNav ? 'nav-link-active' : '' }} whitespace-nowrap"
                            >
                                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                    <i class="fa-solid {{ $item['icon'] ?? 'fa-circle' }} text-xs"></i>
                                </span>
                                {{ $item['label'] }}
                            </a>
                        @endforeach
                    </div>
                </header>

                <main class="workspace-main">
                    @hasSection('content')
                        @yield('content')
                    @else
                        {{ $slot ?? '' }}
                    @endif
                </main>
            </div>
        </div>
    </div>
</body>
</html>
