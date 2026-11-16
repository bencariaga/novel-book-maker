<x-layouts.app>
    <div class="relative flex min-h-screen items-center justify-center overflow-x-hidden bg-[var(--color-page)] px-4 py-8 sm:px-6 lg:px-8">
        {{-- Atmospheric Bookshelf Background --}}
        <div
            class="absolute inset-0 bg-cover bg-center bg-no-repeat"
            style="background-image: url('{{ asset('images/book-shelves.png') }}');"
            aria-hidden="true"
        ></div>
        {{-- Deep Atmospheric Overlay for Readability --}}
        <div class="absolute inset-0 bg-slate-950/65 backdrop-blur-[3px] dark:bg-slate-950/80" aria-hidden="true"></div>

        {{-- Theme Switcher in top right --}}
        <div class="absolute top-4 right-4 z-20 sm:top-6 sm:right-6">
            <x-atoms.theme-toggle />
        </div>

        {{-- Center Authentication Container --}}
        <div class="relative z-10 w-full max-w-[520px]">{{ $slot }}</div>
    </div>
</x-layouts.app>
