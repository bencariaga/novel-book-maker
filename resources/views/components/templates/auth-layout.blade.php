<x-layouts.app>
    <div class="relative flex min-h-screen items-center justify-center overflow-hidden bg-[#f6f3ee] px-6 py-12 dark:bg-[#121518]">
        <div class="absolute inset-0 bg-cover bg-center opacity-100 mix-blend-multiply" style="background-image: url('{{ asset('images/book-shelves.png') }}');"></div>

        <div class="absolute inset-0 bg-gradient-to-br from-[#fff]/10 via-[#fff]/20 to-[#fff]/10 dark:from-[#fff]/10 dark:via-[#fff]/20 dark:to-[#fff]/10"></div>

        <div class="relative z-10 w-full max-w-md">
            {{ $slot }}
        </div>
    </div>
</x-layouts.app>
