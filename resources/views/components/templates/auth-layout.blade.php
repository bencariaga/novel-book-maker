<x-layouts.app>
    <div class="relative flex min-h-screen items-center justify-center overflow-hidden bg-[var(--color-page)] px-4 py-6 sm:px-6 lg:px-8">
        <div class="absolute inset-0 bg-cover bg-center bg-no-repeat opacity-100" style="background-image: url('{{ asset('images/book-shelves.png') }}');"></div>
        <div class="absolute inset-0 bg-[radial-gradient(circle_at_center,_rgba(18,24,32,0.18),_rgba(8,12,16,0.52))]"></div>

        <div class="relative z-10 w-full max-h-[90vh] max-w-[780px] overflow-hidden">
            {{ $slot }}
        </div>
    </div>
</x-layouts.app>
