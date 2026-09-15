<div {{ $attributes->merge(['class' => 'flex items-center justify-center gap-3']) }}>
    <div class="rounded-2xl bg-teal-700 p-3 shadow-lg shadow-teal-900/20">
        <i class="fa-solid fa-feather-pointed text-2xl text-white"></i>
    </div>

    <span class="font-display text-3xl font-semibold tracking-tight text-black dark:text-white">
        {{ config('app.name', 'Novel Book Maker') }}
    </span>
</div>
