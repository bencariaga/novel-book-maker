@props(['eyebrow' => null, 'title' => 'Page title', 'description' => null, 'actions' => null])

<div {{ $attributes->merge(['class' => 'flex flex-col justify-between gap-5 sm:flex-row sm:items-end']) }}>
    <div>
        @if ($eyebrow)
            <x-atoms.eyebrow>{{ $eyebrow }}</x-atoms.eyebrow>
        @endif

        <h1 class="font-display mt-2 text-4xl font-semibold tracking-tight text-slate-900 sm:text-5xl dark:text-white">
            {{ $title }}
        </h1>

        @if ($description)
            <p class="mt-3 max-w-xl text-slate-500 dark:text-slate-400">{{ $description }}</p>
        @endif
    </div>

    @if ($actions)
        <div class="flex items-center gap-3">{{ $actions }}</div>
    @endif
</div>
