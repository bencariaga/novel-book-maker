<div {{ $attributes->merge(['class' => 'flex items-center justify-center gap-3']) }}>
    <img
        src="{{ asset('images/novel-book-maker-logo.png') }}"
        alt="{{ config('app.name', 'Novel Book Maker') }} logo"
        class="h-12 w-12 rounded-xl object-cover shadow-lg ring-1 shadow-teal-900/10 ring-slate-200 dark:ring-slate-700"
    />

    <span class="font-display text-3xl font-semibold tracking-tight text-black dark:text-white">
        {{ config('app.name', 'Novel Book Maker') }}
    </span>
</div>
