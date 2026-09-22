<!DOCTYPE html>
<html lang="{{ str(app()->getLocale())->replace('_', '-') }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ config('app.name', 'Novel Book Maker') }}</title>
        <link rel="icon" type="image/png" href="{{ asset('images/novel-book-maker-logo.png') }}">
        <script> document.documentElement.classList.toggle('dark', localStorage.getItem('novel-theme') === 'dark'); </script>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>

    <body class="min-h-screen font-sans antialiased text-slate-900 dark:text-slate-100">
        {{ $slot }}
    </body>
</html>
