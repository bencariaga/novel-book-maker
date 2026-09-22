@extends('layouts.app', ['title' => $franchise->name . ' worldbuilding'])

@section('content')
    <div class="mx-auto max-w-7xl px-4 py-8 lg:px-6">
        <header class="mb-8 rounded-3xl border border-slate-200 bg-white/80 p-5 shadow-sm shadow-slate-200/40 backdrop-blur dark:border-slate-800 dark:bg-slate-900/80 dark:shadow-none">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-teal-700 dark:text-teal-400">Franchise atlas</p>
                    <h1 class="mt-2 font-display text-4xl font-semibold tracking-tight text-slate-900 dark:text-white">
                        {{ $franchise->name }} worldbuilding
                    </h1>
                </div>

                <div class="flex items-center gap-3">
                    <a href="{{ route('franchises.show', $franchise) }}" class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                        <i class="fa-solid fa-arrow-left mr-2"></i>
                        Franchise
                    </a>

                    <button class="inline-flex items-center justify-center gap-2 rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-teal-900/20 transition hover:bg-teal-800">
                        <i class="fa-solid fa-plus"></i>
                        New record
                    </button>
                </div>
            </div>
        </header>

        @php
            $sections = [
                ['key' => 'settings', 'label' => 'Settings', 'description' => 'Places, worlds, and geography.', 'icon' => 'fa-location-dot', 'items' => $franchise->settings],
                ['key' => 'species', 'label' => 'Species', 'description' => 'Peoples, lineages, and beings.', 'icon' => 'fa-dna', 'items' => $franchise->species],
                ['key' => 'cultures', 'label' => 'Cultures', 'description' => 'Customs, traditions, and groups.', 'icon' => 'fa-users', 'items' => $franchise->cultures],
                ['key' => 'languages', 'label' => 'Languages', 'description' => 'Speech, scripts, and dialects.', 'icon' => 'fa-language', 'items' => $franchise->languages],
                ['key' => 'religions', 'label' => 'Religions', 'description' => 'Belief systems and cosmology.', 'icon' => 'fa-star-and-crescent', 'items' => $franchise->religions],
                ['key' => 'organizations', 'label' => 'Organizations', 'description' => 'Factions, guilds, and institutions.', 'icon' => 'fa-shield-halved', 'items' => $franchise->organizations],
                ['key' => 'items', 'label' => 'Items', 'description' => 'Artifacts, objects, and relics.', 'icon' => 'fa-gem', 'items' => $franchise->items],
                ['key' => 'events', 'label' => 'Events', 'description' => 'Turning points and history.', 'icon' => 'fa-history', 'items' => $franchise->events],
                ['key' => 'technologies', 'label' => 'Technologies', 'description' => 'Tools, systems, and innovation.', 'icon' => 'fa-microchip', 'items' => $franchise->technologies],
                ['key' => 'magicSystems', 'label' => 'Magic systems', 'description' => 'Mystical structures and powers.', 'icon' => 'fa-wand-sparkles', 'items' => $franchise->magicSystems],
            ];
        @endphp

        <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($sections as $section)
                <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-200/40 dark:border-slate-800 dark:bg-slate-900 dark:shadow-none">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">{{ $section['label'] }}</p>
                            <h2 class="mt-2 font-display text-2xl font-semibold text-slate-900 dark:text-white">{{ $section['items']->count() }}</h2>
                        </div>
                        <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-teal-50 text-teal-700 dark:bg-teal-950/60 dark:text-teal-300">
                            <i class="fa-solid {{ $section['icon'] }}"></i>
                        </span>
                    </div>

                    <p class="mt-4 text-sm text-slate-500 dark:text-slate-400">{{ $section['description'] }}</p>

                    @if ($section['items']->isEmpty())
                        <div class="mt-5">
                            <x-molecules.empty-state
                                title="No {{ strtolower($section['label']) }} yet"
                                description="This section is ready for the next worldbuilding addition."
                                icon="{{ $section['icon'] }}"
                            />
                        </div>
                    @else
                        <ul class="mt-5 space-y-3">
                            @foreach ($section['items'] as $item)
                                <li class="rounded-2xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700 dark:border-slate-700 dark:bg-slate-800/80 dark:text-slate-200">
                                    <div class="flex items-center justify-between gap-3">
                                        <span class="font-medium">{{ $item->name }}</span>
                                        @if ($item->slug)
                                            <span class="text-[10px] uppercase tracking-[0.18em] text-slate-400">{{ $item->slug }}</span>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endforeach
        </div>
    </div>
@endsection
