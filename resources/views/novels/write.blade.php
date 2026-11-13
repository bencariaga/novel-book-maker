@extends('layouts.app', ['title' => 'Writing workspace · ' . $novel->title])

@section('content')
    @php
        $currentChapter = $novel->chapters->first();
        $currentScene = $currentChapter?->children->first();
        $wordCount = $novel->chapters->sum(fn ($chapter) => str_word_count(strip_tags($chapter->content ?? '')) + $chapter->children->sum(fn ($scene) => str_word_count(strip_tags($scene->content ?? ''))));
    @endphp

    <div class="space-y-6">
        <header class="surface-panel p-5 sm:p-6">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <a
                        href="{{ route('dashboard') }}"
                        class="inline-flex items-center gap-2 text-sm font-semibold text-teal-700 dark:text-teal-400"
                    >
                        <i class="fa-solid fa-arrow-left"></i>
                        Dashboard
                    </a>

                    <div class="mt-3 flex items-center gap-3">
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-teal-50 text-teal-700 dark:bg-teal-950/60 dark:text-teal-300">
                            <i class="fa-solid fa-pen-nib"></i>
                        </span>

                        <div>
                            <p class="page-kicker">{{ $novel->franchise?->name ?? 'Standalone novel' }}</p>
                            <h1 class="font-display mt-1 text-3xl font-semibold tracking-tight text-slate-900 dark:text-slate-100">
                                {{ $novel->title }}
                            </h1>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <a href="{{ route('novels.show', $novel) }}" class="secondary-button">
                        <i class="fa-solid fa-eye"></i>
                        Overview
                    </a>
                    <button type="button" class="primary-button">
                        <i class="fa-solid fa-floppy-disk"></i>
                        Save draft
                    </button>
                </div>
            </div>
        </header>

        <div class="grid gap-6 xl:grid-cols-[280px_minmax(0,1fr)_320px]">
            <aside class="surface-card p-4">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="font-display text-2xl font-semibold text-slate-900 dark:text-slate-100">Structure</h2>
                    <button
                        type="button"
                        class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-semibold text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"
                    >
                        + Add chapter
                    </button>
                </div>

                <div class="mt-5 space-y-3">
                    @forelse ($novel->chapters as $chapter)
                        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-3 dark:border-slate-700 dark:bg-slate-800/80">
                            <div class="flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-[11px] font-semibold tracking-[0.18em] text-slate-400 uppercase">
                                        Chapter {{ $chapter->chapter_number ?? $loop->iteration }}
                                    </p>
                                    <h3 class="mt-1 truncate font-semibold text-slate-900 dark:text-slate-100">
                                        {{ $chapter->title }}
                                    </h3>
                                </div>
                                <button
                                    type="button"
                                    class="text-slate-400 transition hover:text-teal-700 dark:hover:text-teal-400"
                                >
                                    <i class="fa-solid fa-ellipsis"></i>
                                </button>
                            </div>

                            @if ($chapter->scenes->isNotEmpty())
                                <div class="mt-3 space-y-2 border-l-2 border-slate-200 pl-3 dark:border-slate-700">
                                    @foreach ($chapter->scenes as $scene)
                                        <div class="flex items-center justify-between gap-3 rounded-xl bg-white px-2.5 py-2 dark:bg-slate-900">
                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-medium text-slate-700 dark:text-slate-200">
                                                    {{ $scene->title }}
                                                </p>
                                                <p class="mt-1 text-[11px] text-slate-400">
                                                    {{ $scene->povCharacter?->name ? 'POV: ' . $scene->povCharacter->name : 'Unassigned POV' }}
                                                </p>
                                            </div>
                                            <i class="fa-solid fa-file-lines text-slate-300"></i>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @empty
                        <x-molecules.empty-state
                            title="No manuscript sections yet"
                            description="Create your first chapter and scene structure to begin drafting."
                            icon="fa-book-open-reader"
                        />
                    @endforelse
                </div>
            </aside>

            <main class="surface-card p-5">
                <div class="flex items-center justify-between gap-3 border-b border-slate-200 pb-4 dark:border-slate-700">
                    <div>
                        <p class="text-[11px] font-semibold tracking-[0.2em] text-slate-400 uppercase">
                            Current chapter
                        </p>
                        <h2 class="font-display mt-2 text-2xl font-semibold text-slate-900 dark:text-slate-100">
                            {{ $currentChapter ? 'Chapter ' . ($currentChapter->chapter_number ?? 1) . ' · ' . $currentChapter->title : 'No chapter selected' }}
                        </h2>
                    </div>

                    <div class="flex items-center gap-2 text-sm text-slate-500 dark:text-slate-400">
                        <span class="chip">Draft</span>
                        <span>{{ number_format($wordCount) }} words</span>
                    </div>
                </div>

                <div class="mt-5 space-y-6">
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-800/80">
                        <label class="mb-2 block text-[11px] font-semibold tracking-[0.2em] text-slate-400 uppercase">Title</label>
                        <input type="text" value="{{ $currentChapter?->title ?? '' }}" class="field-input" />
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-800/80">
                        <label class="mb-2 block text-[11px] font-semibold tracking-[0.2em] text-slate-400 uppercase">Summary</label>
                        <textarea
                            rows="4"
                            class="field-input resize-none"
                        >{{ $currentChapter?->summary ?? '' }}</textarea>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-800/80">
                        <div class="mb-3 flex items-center justify-between gap-3">
                            <label class="text-[11px] font-semibold tracking-[0.2em] text-slate-400 uppercase">Manuscript</label>
                            <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                                <button
                                    type="button"
                                    class="rounded-lg border border-slate-200 bg-white px-2 py-1 dark:border-slate-700 dark:bg-slate-900"
                                >
                                    Heading
                                </button>
                                <button
                                    type="button"
                                    class="rounded-lg border border-slate-200 bg-white px-2 py-1 dark:border-slate-700 dark:bg-slate-900"
                                >
                                    Bold
                                </button>
                                <button
                                    type="button"
                                    class="rounded-lg border border-slate-200 bg-white px-2 py-1 dark:border-slate-700 dark:bg-slate-900"
                                >
                                    Quote
                                </button>
                            </div>
                        </div>

                        <div class="min-h-[420px] rounded-2xl bg-white p-5 text-[15px] leading-8 text-slate-700 shadow-inner shadow-slate-200 dark:bg-slate-900 dark:text-slate-200 dark:shadow-none">
                            @if ($currentChapter?->content)
                                {!! nl2br(e($currentChapter->content)) !!}
                            @else
                                <p class="text-slate-500 dark:text-slate-400">
                                    Begin writing here. Your chapter content will appear in this workspace.
                                </p>
                            @endif
                        </div>
                    </div>
                </div>
            </main>

            <aside class="space-y-6">
                <div class="surface-card p-4">
                    <h2 class="font-display text-2xl font-semibold text-slate-900 dark:text-slate-100">
                        Scene details
                    </h2>

                    <div class="mt-4 space-y-4">
                        <div>
                            <label class="mb-2 block text-[11px] font-semibold tracking-[0.2em] text-slate-400 uppercase">Scene</label>
                            <input type="text" value="{{ $currentScene?->title ?? '' }}" class="field-input" />
                        </div>

                        <div>
                            <label class="mb-2 block text-[11px] font-semibold tracking-[0.2em] text-slate-400 uppercase">POV character</label>
                            <select class="field-input">
                                <option value="">Unassigned</option>
                                @foreach ($novel->characters as $character)
                                    <option
                                        value="{{ $character->id }}"
                                        @selected($currentScene?->pov_character_id == $character->id)
                                    >
                                        {{ $character->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="mb-2 block text-[11px] font-semibold tracking-[0.2em] text-slate-400 uppercase">Location</label>
                            <select class="field-input">
                                <option value="">No location</option>
                                @foreach ($novel->settings as $setting)
                                    <option
                                        value="{{ $setting->id }}"
                                        @selected($currentScene?->setting_id == $setting->id)
                                    >
                                        {{ $setting->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <div class="surface-card p-4">
                    <h2 class="font-display text-2xl font-semibold text-slate-900 dark:text-slate-100">Notes</h2>

                    <ul class="mt-4 space-y-3 text-sm text-slate-600 dark:text-slate-300">
                        @forelse ($novel->characters->take(3) as $character)
                            <li class="rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-slate-700 dark:bg-slate-800/80">
                                {{ $character->name }} is connected to this novel and available for scene planning and
                                continuity checks.
                            </li>
                        @empty
                            <li class="rounded-xl border border-dashed border-slate-300 p-3 text-slate-500 dark:border-slate-700 dark:text-slate-400">
                                Add a character to begin building the cast around the manuscript.
                            </li>
                        @endforelse
                    </ul>
                </div>
            </aside>
        </div>
    </div>
@endsection
