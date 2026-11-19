@extends('layouts.app', ['title' => $franchise->name . ' story planning'])

@section('content')
    @php
        $storyArcs = $franchise->novels->flatMap(fn ($novel) => $novel->storyArcs)->filter();
        $plotPoints = $franchise->novels->flatMap(fn ($novel) => $novel->plotPoints)->filter();
        $themes = $franchise->themes;
        $genres = $franchise->genres;
        $timelines = $franchise->timelines;
    @endphp

    <div class="space-y-6">
        <header class="surface-panel p-5 sm:p-7">
            <div class="flex flex-col gap-5 xl:flex-row xl:items-end xl:justify-between">
                <div>
                    <p class="page-kicker">Story planner</p>
                    <h1 class="page-title mt-3">{{ $franchise->name }} planning board</h1>
                </div>

                <div class="flex items-center gap-3">
                    <a href="{{ route('franchises.show', $franchise) }}" class="secondary-button"
                        ><i class="fa-solid fa-arrow-left"></i> Franchise</a>
                    @if ($franchise->novels->isNotEmpty())
                        <a href="{{ route('novels.write', $franchise->novels->sortBy('title')->first()) }}?tab=storylines" wire:navigate class="primary-button">
                            <i class="fa-solid fa-diagram-project"></i> Open planning workspace
                        </a>
                    @else
                        <a href="{{ route('novels.index') }}" wire:navigate class="secondary-button">
                            <i class="fa-solid fa-plus"></i> Create a novel first
                        </a>
                    @endif
                </div>
            </div>
        </header>

        <div class="grid gap-5 xl:grid-cols-3">
            <section class="surface-card p-5">
                <div class="flex items-center justify-between">
                    <p class="page-kicker">Story arcs</p>
                    <span class="text-sm text-slate-400">{{ $storyArcs->count() }}</span>
                </div>

                @if ($storyArcs->isEmpty())
                    <div class="mt-5 rounded-2xl border border-dashed border-slate-300 p-4 text-sm text-slate-500 dark:border-slate-700 dark:text-slate-400">
                        No story arcs yet. Map the dramatic turns of each novel here.
                    </div>
                @else
                    <div class="mt-5 space-y-3">
                        @foreach ($storyArcs as $storyArc)
                            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-800/80">
                                <div class="flex items-center justify-between gap-3">
                                    <p class="font-semibold text-slate-900 dark:text-slate-100">
                                        {{ $storyArc->name }}
                                    </p>
                                    <span class="text-[11px] tracking-[0.18em] text-slate-400 uppercase">{{ $storyArc->novel?->title ?? 'Novel' }}</span>
                                </div>
                                @if ($storyArc->description)
                                    <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">
                                        {{ $storyArc->description }}
                                    </p>
                                @endif
                                @if ($storyArc->characters->isNotEmpty())
                                    <div class="mt-3 flex flex-wrap gap-2">
                                        @foreach ($storyArc->characters as $character)
                                            <span class="chip">{{ $character->name }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="surface-card p-5">
                <div class="flex items-center justify-between">
                    <p class="page-kicker">Plot points</p>
                    <span class="text-sm text-slate-400">{{ $plotPoints->count() }}</span>
                </div>

                @if ($plotPoints->isEmpty())
                    <div class="mt-5 rounded-2xl border border-dashed border-slate-300 p-4 text-sm text-slate-500 dark:border-slate-700 dark:text-slate-400">
                        No plot points yet. Break each novel into beats, revelations, and turning points.
                    </div>
                @else
                    <div class="mt-5 space-y-3">
                        @foreach ($plotPoints as $plotPoint)
                            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-800/80">
                                <div class="flex items-center justify-between gap-3">
                                    <p class="font-semibold text-slate-900 dark:text-slate-100">
                                        {{ $plotPoint->title }}
                                    </p>
                                    <span class="text-[11px] tracking-[0.18em] text-slate-400 uppercase">{{ $plotPoint->plot_point_type }}</span>
                                </div>
                                @if ($plotPoint->description)
                                    <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">
                                        {{ $plotPoint->description }}
                                    </p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="surface-card p-5">
                <div class="flex items-center justify-between">
                    <p class="page-kicker">Timelines</p>
                    <span class="text-sm text-slate-400">{{ $timelines->count() }}</span>
                </div>

                @if ($timelines->isEmpty())
                    <div class="mt-5 rounded-2xl border border-dashed border-slate-300 p-4 text-sm text-slate-500 dark:border-slate-700 dark:text-slate-400">
                        No timelines yet. Track the chronology of events and historical progression here.
                    </div>
                @else
                    <div class="mt-5 space-y-4">
                        @foreach ($timelines as $timeline)
                            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-800/80">
                                <p class="font-semibold text-slate-900 dark:text-slate-100">{{ $timeline->name }}</p>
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
            <section class="surface-card p-5">
                <div class="flex items-center justify-between">
                    <p class="page-kicker">Themes</p>
                    <span class="text-sm text-slate-400">{{ $themes->count() }}</span>
                </div>

                @if ($themes->isEmpty())
                    <div class="mt-5 rounded-2xl border border-dashed border-slate-300 p-4 text-sm text-slate-500 dark:border-slate-700 dark:text-slate-400">
                        No themes yet. Add the emotional and conceptual threads that shape the story.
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

            <section class="surface-card p-5">
                <div class="flex items-center justify-between">
                    <p class="page-kicker">Genres</p>
                    <span class="text-sm text-slate-400">{{ $genres->count() }}</span>
                </div>

                @if ($genres->isEmpty())
                    <div class="mt-5 rounded-2xl border border-dashed border-slate-300 p-4 text-sm text-slate-500 dark:border-slate-700 dark:text-slate-400">
                        No genres yet. Define the expected tone and category of each story.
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
