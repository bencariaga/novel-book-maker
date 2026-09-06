<!DOCTYPE html>
<html lang="{{ str(app()->getLocale())->replace('_', '-') }}" class="h-full bg-slate-950">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Novel Book Maker') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
        <link rel="stylesheet" href="node_modules/@fortawesome/fontawesome-free/css/all.min.css">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>

    <body class="h-full font-sans antialiased text-slate-100">
        <div class="relative min-h-screen flex flex-col justify-center py-12 sm:px-6 lg:px-8 bg-cover bg-center bg-no-repeat" style="background-image: url('{{ asset('images/book-shelves.png') }}');">
            <div class="absolute inset-0 bg-gradient-to-br from-slate-800/50 via-slate-800/50 to-slate-800/50 backdrop-blur-[1px]"></div>

            <div class="relative z-10 sm:mx-auto sm:w-full sm:max-w-md">
                <div class="flex justify-center items-center gap-3">
                    <div class="p-3 bg-indigo-600/20 rounded-xl border border-indigo-500/30 shadow-inner">
                        <i class="fa-solid fa-book-bookmark text-3xl text-indigo-400 drop-shadow"></i>
                    </div>

                    <span class="text-3xl font-extrabold text-white tracking-wide drop-shadow-lg">
                        Novel Book Maker
                    </span>
                </div>

                <h2 class="mt-4 text-center text-xl font-medium text-slate-200 drop-shadow">
                    Sign in to your account
                </h2>
            </div>

            <div class="relative z-10 mt-8 sm:mx-auto sm:w-full sm:max-w-md">
                <div class="bg-slate-900/80 backdrop-blur-xl py-8 px-4 shadow-2xl sm:rounded-2xl sm:px-10 border border-slate-700/50 ring-1 ring-white/10">
                    <form wire:submit.prevent="login" class="space-y-6">
                        <div>
                            <label for="email" class="block text-sm font-medium leading-6 text-slate-200">
                                Email address
                            </label>

                            <div class="relative mt-2 rounded-lg shadow-sm">
                                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5">
                                    <i class="fa-solid fa-envelope text-slate-400"></i>
                                </div>

                                <input wire:model.blur="email" id="email" name="email" type="email" autocomplete="email" required placeholder="you@example.com" class="block w-full rounded-lg border-0 bg-slate-950/60 py-2.5 pl-10 text-slate-100 shadow-sm ring-1 ring-inset ring-slate-700 placeholder:text-slate-500 focus:ring-2 focus:ring-inset focus:ring-indigo-500 sm:text-sm sm:leading-6 transition">
                            </div>

                            @error('email')
                                <p class="mt-2 text-sm text-red-400 flex items-center gap-1.5"><i class="fa-solid fa-circle-exclamation"></i> {{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password" class="block text-sm font-medium leading-6 text-slate-200">
                                Password
                            </label>

                            <div class="relative mt-2 rounded-lg shadow-sm">
                                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5">
                                    <i class="fa-solid fa-lock text-slate-400"></i>
                                </div>

                                <input wire:model.blur="password" id="password" name="password" type="password" autocomplete="current-password" required placeholder="••••••••" class="block w-full rounded-lg border-0 bg-slate-950/60 py-2.5 pl-10 text-slate-100 shadow-sm ring-1 ring-inset ring-slate-700 placeholder:text-slate-500 focus:ring-2 focus:ring-inset focus:ring-indigo-500 sm:text-sm sm:leading-6 transition">
                            </div>

                            @error('password')
                                <p class="mt-2 text-sm text-red-400 flex items-center gap-1.5"><i class="fa-solid fa-circle-exclamation"></i> {{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex items-center justify-between">
                            <div class="flex items-center">
                                <input wire:model="remember" id="remember" name="remember" type="checkbox" class="h-4 w-4 rounded border-slate-700 bg-slate-950/60 text-indigo-500 focus:ring-indigo-500 focus:ring-offset-slate-900">

                                <label for="remember" class="ml-2.5 block text-sm leading-6 text-slate-300">
                                    Remember me
                                </label>
                            </div>

                            <div class="text-sm leading-6">
                                <a href="#" class="font-semibold text-indigo-400 hover:text-indigo-300 transition-colors">
                                    Forgot password?
                                </a>
                            </div>
                        </div>

                        <div>
                            <button type="submit" class="flex w-full justify-center items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold leading-6 text-white shadow-lg shadow-indigo-600/30 hover:bg-indigo-500 active:scale-[0.99] transition-all focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-500">
                                <i class="fa-solid fa-right-to-bracket"></i>
                                <span>Sign in</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        @livewireScripts
    </body>
</html>
