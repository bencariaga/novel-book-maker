@extends('layouts.app', ['title' => $novel->title])

@section('content')
    @php
        $metadata = $novel->metadata->pluck('meta_value', 'meta_key')->all();
        $stats = [
            ['label' => 'Characters', 'value' => $novel->characters->count(), 'icon' => 'fa-user-group'],
            ['label' => 'Settings', 'value' => $novel->settings->count(), 'icon' => 'fa-map-location-dot'],
            ['label' => 'Inspirations', 'value' => $novel->inspirations->count(), 'icon' => 'fa-lightbulb'],
            ['label' => 'Metadata', 'value' => $novel->metadata->count(), 'icon' => 'fa-tags'],
        ];
    @endphp

    <div class="space-y-8">
        <section class="surface-panel p-5 sm:p-7">
            <div class="flex flex-col justify-between gap-5 xl:flex-row xl:items-end">
                <div>
                    <p class="page-kicker">{{ $novel->franchise?->name ?? 'Standalone novel' }}</p>
                    <h1 class="page-title mt-3 max-w-3xl">{{ $novel->title }}</h1>
                    <p class="mt-3 max-w-2xl text-sm text-slate-500 dark:text-slate-400">
                        {{ $novel->blurb ?: 'A new story, waiting for its next chapter.' }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <a href="{{ route('dashboard') }}" class="secondary-button"
                        ><i class="fa-solid fa-arrow-left"></i> Dashboard</a>
                    <a href="{{ route('novels.write', $novel) }}" class="primary-button"
                        ><i class="fa-solid fa-pen"></i> Continue writing</a>
                </div>
            </div>
        </section>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($stats as $stat)
                <div class="surface-card p-5">
                    <div class="flex items-center justify-between text-sm text-slate-500 dark:text-slate-400">
                        <span>{{ $stat['label'] }}</span>
                        <i class="fa-solid {{ $stat['icon'] }} text-teal-700 dark:text-teal-400"></i>
                    </div>
                    <p class="mt-4 text-3xl font-semibold tracking-tight text-slate-900 dark:text-slate-100">
                        {{ $stat['value'] }}
                    </p>
                </div>
            @endforeach
        </div>

        <div class="grid gap-8 xl:grid-cols-[minmax(0,1.5fr)_340px]">
            <section class="space-y-5">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="page-kicker">Manuscript</p>
                        <h2 class="font-display mt-2 text-3xl font-semibold text-slate-900 dark:text-slate-100">
                            Story structure
                        </h2>
                    </div>
                    <span class="text-sm text-slate-400">{{ $novel->chapters->count() }} sections</span>
                </div>

                <div class="space-y-4">
                    @forelse ($novel->chapters as $chapter)
                        <article class="surface-card p-5">
                            <div class="flex items-start gap-4">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-teal-50 text-sm font-bold text-teal-700 dark:bg-teal-950/60 dark:text-teal-300">
                                    {{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}
                                </span>

                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <h3 class="font-display text-2xl font-semibold text-slate-900 dark:text-slate-100">
                                            {{ $chapter->title }}
                                        </h3>
                                        <span class="text-[11px] font-semibold tracking-[0.18em] text-slate-400 uppercase">
                                            {{ $chapter->children->count() }} scenes
                                        </span>
                                    </div>

                                    @if ($chapter->summary)
                                        <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">
                                            {{ $chapter->summary }}
                                        </p>
                                    @endif

                                    @if ($chapter->content)
                                        <p class="mt-3 text-sm leading-6 text-slate-600 dark:text-slate-300">
                                            {{ \Illuminate\Support\Str::limit(strip_tags($chapter->content), 180) }}
                                        </p>
                                    @endif

                                    @if ($chapter->children->isNotEmpty())
                                        <div class="mt-4 space-y-2 border-l-2 border-slate-200 pl-4 dark:border-slate-700">
                                            @foreach ($chapter->children as $scene)
                                                <div class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 px-3 py-2 dark:bg-slate-800/80">
                                                    <span class="truncate text-sm font-medium text-slate-700 dark:text-slate-200">{{ $scene->title }}</span>
                                                    <span class="shrink-0 text-[11px] text-slate-400">
                                                        {{ $scene->povCharacter?->name ? 'POV: ' . $scene->povCharacter->name : 'Unassigned POV' }}
                                                    </span>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @empty
                        <div class="surface-card p-10 text-center text-slate-500 dark:text-slate-400">
                            No manuscript sections yet. Start with a chapter and build the structure from there.
                        </div>
                    @endforelse
                </div>
            </section>

            <aside class="space-y-5">
                <div class="surface-card p-5">
                    <p class="page-kicker">Story desk</p>
                    <h2 class="font-display mt-2 text-2xl font-semibold text-slate-900 dark:text-slate-100">
                        At a glance
                    </h2>

                    <dl class="mt-4 space-y-3 text-sm">
                        @foreach ($metadata as $key => $value)
                            <div class="rounded-xl border border-slate-200 bg-slate-50/80 px-3 py-2 dark:border-slate-700 dark:bg-slate-800/80">
                                <dt class="text-[11px] font-semibold tracking-[0.18em] text-slate-400 uppercase">
                                    {{ ucfirst(str_replace('_', ' ', $key)) }}
                                </dt>
                                <dd class="mt-1 font-medium text-slate-700 dark:text-slate-200">{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>

                <div class="surface-card p-5">
                    <p class="page-kicker">Cast</p>
                    <h2 class="font-display mt-2 text-2xl font-semibold text-slate-900 dark:text-slate-100">
                        Key characters
                    </h2>

                    <div class="mt-4 space-y-3">
                        @forelse ($novel->characters as $character)
                            <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50/80 px-3 py-2 dark:border-slate-700 dark:bg-slate-800/80">
                                <div>
                                    <p class="font-medium text-slate-800 dark:text-slate-200">{{ $character->name }}</p>
                                    <p class="text-xs text-slate-400">
                                        {{ $character->pivot->role ?? 'Featured character' }}
                                    </p>
                                </div>
                                <span class="chip">{{ $character->status?->value ?? 'active' }}</span>
                            </div>
                        @empty
                            <p class="text-sm text-slate-500 dark:text-slate-400">
                                No characters connected to this novel yet.
                            </p>
                        @endforelse
                    </div>
                </div>
            </aside>
        </div>
    </div>
@endsection
