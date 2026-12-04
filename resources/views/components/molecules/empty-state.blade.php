@props (['title' => 'No items yet', 'description' => null, 'icon' => 'fa-book'])

<div {{ $attributes->merge(['class' => 'rounded-2xl border border-dashed border-slate-300 bg-white/60 p-10 text-center dark:border-slate-700 dark:bg-slate-900/60']) }}>
    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-300">
        <i class="fa-solid {{ $icon }}"></i>
    </div>

    <h3 class="font-display mt-5 text-xl font-semibold text-slate-900 dark:text-white">{{ $title }}</h3>

    @if ($description)
        <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">{{ $description }}</p>
    @endif
</div>
