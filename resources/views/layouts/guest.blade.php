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
        <script src="/livewire/livewire.js" data-livewire-auth-assets defer></script>
    </head>

    <body class="h-full bg-[#f6f3ee] text-slate-900 antialiased dark:bg-[#121518] dark:text-slate-100">
        <div id="nprogress-bar" aria-hidden="true"></div>
        <x-atoms.toast />
        @hasSection('content')
            @yield('content')
        @else
            {{ $slot ?? '' }}
        @endif
    </body>
</html>
