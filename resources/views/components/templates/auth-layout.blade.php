<x-layouts.app>
    <div class="relative flex min-h-screen items-center justify-center overflow-hidden bg-[var(--color-page)] px-6 py-12">
        <div class="absolute inset-0 bg-cover bg-center opacity-100" style="background-image: url('{{ asset('images/book-shelves.png') }}');"></div>
        <div class="absolute inset-0 bg-[radial-gradient(circle_at_top,_rgba(255,255,255,0.30),_rgba(15,23,42,0.08))]"></div>

        <div class="relative z-10 w-full max-w-md">
            {{ $slot }}
        </div>
    </div>
</x-layouts.app>
