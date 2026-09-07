<!DOCTYPE html>
<html lang="{{ str(app()->getLocale())->replace('_', '-') }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Novel Book Maker') }}</title>

        <script>
            (() => {
                const theme = localStorage.getItem('novel-theme');
                document.documentElement.classList.toggle('dark', theme === 'dark');
            })();
        </script>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>

    <body class="min-h-screen font-sans antialiased text-slate-900 dark:text-slate-100">
        <div class="relative flex min-h-screen items-center justify-center overflow-hidden bg-[#f6f3ee] px-6 py-12 dark:bg-[#121518]">
            <div class="absolute inset-0 bg-cover bg-center opacity-20 mix-blend-multiply dark:opacity-15" style="background-image: url('{{ asset('images/book-shelves.png') }}');"></div>
            <div class="absolute inset-0 bg-gradient-to-br from-[#f6f3ee]/95 via-[#f6f3ee]/80 to-[#dbe7e4]/90 dark:from-[#121518]/95 dark:via-[#121518]/85 dark:to-[#18282a]/90"></div>

            <div class="relative z-10 w-full max-w-md">
                <div class="mb-5 flex justify-end">
                    <button type="button" data-theme-toggle aria-label="Toggle dark mode" aria-pressed="false" class="nav-link w-auto bg-white/60 dark:bg-slate-900/60"><i class="fa-solid fa-circle-half-stroke w-4"></i><span>Appearance</span></button>
                </div>
                <div class="mb-8 flex items-center justify-center gap-3">
                    <div class="rounded-2xl bg-teal-700 p-3 shadow-lg shadow-teal-900/20">
                        <i class="fa-solid fa-feather-pointed text-2xl text-white"></i>
                    </div>

                    <span class="font-display text-3xl font-semibold tracking-tight text-slate-950 dark:text-white">
                        Novel Book Maker
                    </span>
                </div>

                <h2 class="text-center font-display text-2xl font-semibold text-slate-950 dark:text-white">
                    Sign in to your account
                </h2>
                <p class="mt-2 text-center text-sm text-slate-600 dark:text-slate-400">A calm workspace for building worlds and finishing books.</p>
                <div class="mt-8 rounded-3xl border border-slate-200/80 bg-white/90 p-7 shadow-2xl shadow-slate-900/10 backdrop-blur dark:border-slate-700 dark:bg-slate-900/90 sm:p-9">
                    <form method="POST" action="{{ route('login.store') }}" class="space-y-6">
                        @csrf
                        <div>
                            <label for="email" class="block text-sm font-semibold leading-6 text-slate-700 dark:text-slate-200">
                                Email address
                            </label>

                            <div class="relative mt-2 rounded-xl shadow-sm">
                                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5">
                                    <i class="fa-solid fa-envelope text-slate-400"></i>
                                </div>

                                <input value="{{ old('email') }}" id="email" name="email" type="email" autocomplete="email" required placeholder="you@example.com" class="field-input pl-10">
                            </div>

                            @error('email')
                                <p class="mt-2 flex items-center gap-1.5 text-sm text-rose-600"><i class="fa-solid fa-circle-exclamation"></i> {{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password" class="block text-sm font-semibold leading-6 text-slate-700 dark:text-slate-200">
                                Password
                            </label>

                            <div class="relative mt-2 rounded-xl shadow-sm">
                                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5">
                                    <i class="fa-solid fa-lock text-slate-400"></i>
                                </div>

                                <input id="password" name="password" type="password" autocomplete="current-password" required placeholder="Your password" class="field-input pl-10">
                            </div>

                            @error('password')
                                <p class="mt-2 flex items-center gap-1.5 text-sm text-rose-600"><i class="fa-solid fa-circle-exclamation"></i> {{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex items-center justify-between">
                            <div class="flex items-center">
                                <input id="remember" name="remember" type="checkbox" value="1" class="h-4 w-4 rounded border-slate-300 text-teal-700 focus:ring-teal-600">

                                <label for="remember" class="ml-2.5 block text-sm leading-6 text-slate-300">
                                    <span class="text-slate-600 dark:text-slate-300">Remember me</span>
                                </label>
                            </div>

                            <div class="text-sm leading-6">
                                <span class="text-sm text-slate-400">Need help signing in?</span>
                            </div>
                        </div>

                        <div>
                            <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl bg-teal-700 px-4 py-3 text-sm font-semibold leading-6 text-white shadow-lg shadow-teal-900/20 transition hover:bg-teal-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700">
                                <i class="fa-solid fa-right-to-bracket"></i>
                                <span>Sign in</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </body>
</html>
