@extends('layouts.app', ['title' => $franchise->name . ' worldbuilding'])

@section('content')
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

    <div class="space-y-6">
        <header class="surface-panel p-5 sm:p-7">
            <div class="flex flex-col gap-5 xl:flex-row xl:items-end xl:justify-between">
                <div>
                    <p class="page-kicker">Franchise atlas</p>
                    <h1 class="page-title mt-3">{{ $franchise->name }} worldbuilding</h1>
                </div>

                <div class="flex items-center gap-3">
                    <a href="{{ route('franchises.show', $franchise) }}" class="secondary-button"
                        ><i class="fa-solid fa-arrow-left"></i> Franchise</a>
                    @if ($franchise->novels->isNotEmpty())
                        <a href="{{ route('novels.write', $franchise->novels->sortBy('title')->first()) }}?tab=world" wire:navigate class="primary-button">
                            <i class="fa-solid fa-layer-group"></i> Manage worldbuilding
                        </a>
                    @else
                        <a href="{{ route('novels.index') }}" wire:navigate class="secondary-button">
                            <i class="fa-solid fa-plus"></i> Create a novel first
                        </a>
                    @endif
                </div>
            </div>
        </header>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($sections as $section)
                <div class="surface-card p-5">
                    <div class="flex items-center justify-between text-sm text-slate-500 dark:text-slate-400">
                        <span>{{ $section['label'] }}</span>
                        <i class="fa-solid {{ $section['icon'] }} text-teal-700 dark:text-teal-400"></i>
                    </div>
                    <p class="mt-4 text-3xl font-semibold tracking-tight text-slate-900 dark:text-slate-100">
                        {{ $section['items']->count() }}
                    </p>
                </div>
            @endforeach
        </div>

        <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($sections as $section)
                <section class="surface-card p-5">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="page-kicker">{{ $section['label'] }}</p>
                            <h2 class="font-display mt-2 text-2xl font-semibold text-slate-900 dark:text-slate-100">
                                {{ $section['items']->count() }}
                            </h2>
                        </div>
                        <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-teal-50 text-teal-700 dark:bg-teal-950/60 dark:text-teal-300">
                            <i class="fa-solid {{ $section['icon'] }}"></i>
                        </span>
                    </div>

                    <p class="mt-4 text-sm text-slate-500 dark:text-slate-400">{{ $section['description'] }}</p>

                    @if ($section['items']->isEmpty())
                        <div class="mt-5 rounded-2xl border border-dashed border-slate-300 p-4 text-sm text-slate-500 dark:border-slate-700 dark:text-slate-400">
                            No {{ strtolower($section['label']) }} yet. Add the next note, location, or faction to keep
                            the world growing.
                        </div>
                    @else
                        <ul class="mt-5 space-y-3">
                            @foreach ($section['items'] as $item)
                                <li class="rounded-2xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700 dark:border-slate-700 dark:bg-slate-800/80 dark:text-slate-200">
                                    <div class="flex items-center justify-between gap-3">
                                        <span class="font-medium">{{ $item->name }}</span>
                                        @if ($item->slug)
                                            <span class="text-[10px] tracking-[0.18em] text-slate-400 uppercase">{{ $item->slug }}</span>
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
