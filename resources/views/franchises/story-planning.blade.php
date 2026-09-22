@extends('layouts.app', ['title' => $franchise->name . ' story planning'])

@section('content')
    <div class="mx-auto max-w-7xl px-4 py-8 lg:px-6">
        <header class="mb-8 rounded-3xl border border-slate-200 bg-white/80 p-5 shadow-sm shadow-slate-200/40 backdrop-blur dark:border-slate-800 dark:bg-slate-900/80 dark:shadow-none">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-teal-700 dark:text-teal-400">Story planner</p>
                    <h1 class="mt-2 font-display text-4xl font-semibold tracking-tight text-slate-900 dark:text-white">
                        {{ $franchise->name }} planning board
                    </h1>
                </div>

                <div class="flex items-center gap-3">
                    <a href="{{ route('franchises.show', $franchise) }}" class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                        <i class="fa-solid fa-arrow-left mr-2"></i>
                        Franchise
                    </a>

                    <button class="inline-flex items-center justify-center gap-2 rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-teal-900/20 transition hover:bg-teal-800">
                        <i class="fa-solid fa-plus"></i>
                        New plan
                    </button>
                </div>
            </div>
        </header>

        @php
            $storyArcs = $franchise->novels->flatMap(fn ($novel) => $novel->storyArcs)->filter();
            $plotPoints = $franchise->novels->flatMap(fn ($novel) => $novel->plotPoints)->filter();
            $themes = $franchise->themes;
            $genres = $franchise->genres;
            $timelines = $franchise->timelines;
        @endphp

        <div class="grid gap-5 xl:grid-cols-3">
            <section class="rounded-3xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-center justify-between">
                    <x-atoms.eyebrow>Story arcs</x-atoms.eyebrow>
                    <span class="text-sm text-slate-400">{{ $storyArcs->count() }}</span>
                </div>

                @if ($storyArcs->isEmpty())
                    <div class="mt-5">
                        <x-molecules.empty-state title="No story arcs yet" description="Map the main dramatic turns of each novel here." icon="fa-diagram-project" />
                    </div>
                @else
                    <div class="mt-5 space-y-3">
                        @foreach ($storyArcs as $storyArc)
                            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-800/80">
                                <div class="flex items-center justify-between gap-3">
                                    <p class="font-semibold text-slate-900 dark:text-white">{{ $storyArc->name }}</p>
                                    <span class="text-xs uppercase tracking-[0.18em] text-slate-400">{{ $storyArc->novel?->title ?? 'Novel' }}</span>
                                </div>
                                @if ($storyArc->description)
                                    <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">{{ $storyArc->description }}</p>
                                @endif
                                @if ($storyArc->characters->isNotEmpty())
                                    <div class="mt-3 flex flex-wrap gap-2">
                                        @foreach ($storyArc->characters as $character)
                                            <span class="rounded-full bg-teal-50 px-2.5 py-1 text-xs font-medium text-teal-800 dark:bg-teal-950/60 dark:text-teal-300">
                                                {{ $character->name }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="rounded-3xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-center justify-between">
                    <x-atoms.eyebrow>Plot points</x-atoms.eyebrow>
                    <span class="text-sm text-slate-400">{{ $plotPoints->count() }}</span>
                </div>

                @if ($plotPoints->isEmpty())
                    <div class="mt-5">
                        <x-molecules.empty-state title="No plot points yet" description="Break each novel into beats, revelations, and turning points." icon="fa-map-location-dot" />
                    </div>
                @else
                    <div class="mt-5 space-y-3">
                        @foreach ($plotPoints as $plotPoint)
                            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-800/80">
                                <div class="flex items-center justify-between gap-3">
                                    <p class="font-semibold text-slate-900 dark:text-white">{{ $plotPoint->title }}</p>
                                    <span class="text-xs uppercase tracking-[0.18em] text-slate-400">{{ $plotPoint->plot_point_type }}</span>
                                </div>
                                @if ($plotPoint->description)
                                    <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">{{ $plotPoint->description }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="rounded-3xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-center justify-between">
                    <x-atoms.eyebrow>Timelines</x-atoms.eyebrow>
                    <span class="text-sm text-slate-400">{{ $timelines->count() }}</span>
                </div>

                @if ($timelines->isEmpty())
                    <div class="mt-5">
                        <x-molecules.empty-state title="No timelines yet" description="Track historical progression and key dates." icon="fa-clock" />
                    </div>
                @else
                    <div class="mt-5 space-y-4">
                        @foreach ($timelines as $timeline)
                            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-800/80">
                                <p class="font-semibold text-slate-900 dark:text-white">{{ $timeline->name }}</p>
                                @if ($timeline->events->isNotEmpty())
                                    <ul class="mt-3 space-y-2">
                                        @foreach ($timeline->events as $event)
                                            <li class="text-sm text-slate-600 dark:text-slate-300">
                                                {{ $event->date_label ?: 'Undated' }} · {{ $event->event?->name ?? 'Event' }}
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>

        <div class="mt-6 grid gap-5 lg:grid-cols-2">
            <section class="rounded-3xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-center justify-between">
                    <x-atoms.eyebrow>Themes</x-atoms.eyebrow>
                    <span class="text-sm text-slate-400">{{ $themes->count() }}</span>
                </div>

                @if ($themes->isEmpty())
                    <div class="mt-5">
                        <x-molecules.empty-state title="No themes yet" description="Add the emotional and conceptual threads that shape the story." icon="fa-palette" />
                    </div>
                @else
                    <div class="mt-5 flex flex-wrap gap-2">
                        @foreach ($themes as $theme)
                            <span class="rounded-full bg-amber-50 px-3 py-1.5 text-sm font-medium text-amber-800 dark:bg-amber-950/60 dark:text-amber-300">
                                {{ $theme->name }}
                            </span>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="rounded-3xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-center justify-between">
                    <x-atoms.eyebrow>Genres</x-atoms.eyebrow>
                    <span class="text-sm text-slate-400">{{ $genres->count() }}</span>
                </div>

                @if ($genres->isEmpty())
                    <div class="mt-5">
                        <x-molecules.empty-state title="No genres yet" description="Define the expected tone and category of each story." icon="fa-tags" />
                    </div>
                @else
                    <div class="mt-5 flex flex-wrap gap-2">
                        @foreach ($genres as $genre)
                            <span class="rounded-full bg-violet-50 px-3 py-1.5 text-sm font-medium text-violet-800 dark:bg-violet-950/60 dark:text-violet-300">
                                {{ $genre->name }}
                            </span>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </div>
@endsection
