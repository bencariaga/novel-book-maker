<!DOCTYPE html>
<html lang="{{ str(app()->getLocale())->replace('_', '-') }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Novel Book Maker' }} · Novel Book Maker</title>
    <script>
        (() => {
            const theme = localStorage.getItem('novel-theme');
            document.documentElement.classList.toggle('dark', theme === 'dark');
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bodoni+Moda:opsz,wght@6..96,500;6..96,600&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full">
<div class="min-h-screen lg:flex">
    <aside class="border-b border-slate-200 bg-white/80 px-5 py-4 backdrop-blur dark:border-slate-800 dark:bg-slate-900/80 lg:flex lg:w-72 lg:flex-col lg:border-b-0 lg:border-r lg:px-6 lg:py-7">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-teal-700 text-white shadow-lg shadow-teal-900/15"><i class="fa-solid fa-feather-pointed"></i></span>
            <span class="font-display text-xl font-semibold tracking-tight">Novel Book Maker</span>
        </a>
        <nav class="mt-8 flex gap-2 overflow-x-auto lg:block lg:space-y-1">
            <a href="{{ route('dashboard') }}" class="nav-link nav-link-active"><i class="fa-solid fa-grid-2 w-4"></i> Dashboard</a>
            <a href="{{ route('dashboard') }}#novels" class="nav-link"><i class="fa-solid fa-book-open w-4"></i> Novels</a>
            <span class="nav-link"><i class="fa-solid fa-users w-4"></i> Characters</span>
            <span class="nav-link"><i class="fa-solid fa-map-location-dot w-4"></i> World-building</span>
        </nav>
        <div class="mt-auto hidden border-t border-slate-200 pt-5 dark:border-slate-800 lg:block">
            <button type="button" data-theme-toggle aria-label="Toggle dark mode" aria-pressed="false" class="nav-link w-full"><i class="fa-solid fa-circle-half-stroke w-4"></i> Appearance</button>
            <form method="POST" action="{{ route('logout') }}" class="mt-1">@csrf<button class="nav-link w-full"><i class="fa-solid fa-arrow-right-from-bracket w-4"></i> Sign out</button></form>
        </div>
    </aside>
    <main class="min-w-0 flex-1 px-5 py-7 sm:px-8 lg:px-12 lg:py-10">
        <div class="mx-auto max-w-7xl">@yield('content')</div>
    </main>
</div>
</body>
</html>
