<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <meta name="csrf-token" content="{{ csrf_token() }}" />

        <title>{{ config('app.name', 'Novel Book Maker') }}</title>
        <link rel="icon" type="image/png" href="{{ asset('images/novel-book-maker-logo.png') }}" />

        <script>
            (function() {
                const saved = localStorage.getItem('novel-theme');
                const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                const isDark = saved === 'dark' || (!saved && prefersDark);
                document.documentElement.classList.toggle('dark', isDark);
            })();
        </script>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>

    <body class="min-h-screen font-sans text-slate-900 antialiased dark:text-slate-100">
        <div id="nprogress-bar" aria-hidden="true"></div>
        <x-atoms.toast />
        {{ $slot }}
    </body>
</html>
