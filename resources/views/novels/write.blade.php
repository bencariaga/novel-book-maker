@extends('layouts.app', ['title' => 'Writing workspace · ' . $novel->title])

@section('content')
    <div class="min-h-screen bg-[#f6f3ee] dark:bg-[#121518]">
        <div class="mx-auto max-w-[1600px] px-4 py-6 lg:px-6">
            <header class="mb-6 flex flex-col gap-4 rounded-3xl border border-slate-200 bg-white/80 p-5 shadow-sm shadow-slate-200/40 backdrop-blur dark:border-slate-800 dark:bg-slate-900/80 dark:shadow-none lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-teal-700 dark:text-teal-400">
                        <i class="fa-solid fa-arrow-left"></i>
                        Dashboard
                    </a>

                    <div class="mt-3 flex items-center gap-3">
                        <x-atoms.icon-badge icon="fa-pen-nib" />

                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-teal-700 dark:text-teal-400">
                                {{ $novel->franchise?->name ?? 'Standalone novel' }}
                            </p>
                            <h1 class="mt-1 font-display text-3xl font-semibold tracking-tight text-slate-900 dark:text-white">
                                {{ $novel->title }}
                            </h1>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <a href="{{ route('novels.show', $novel) }}" class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                        <i class="fa-solid fa-eye mr-2"></i>
                        Overview
                    </a>

                    <button class="inline-flex items-center justify-center gap-2 rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-teal-900/20 transition hover:bg-teal-800">
                        <i class="fa-solid fa-floppy-disk"></i>
                        Save draft
                    </button>
                </div>
            </header>

            <div class="grid gap-6 xl:grid-cols-[280px_minmax(0,1fr)_320px]">
                <aside class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm shadow-slate-200/40 dark:border-slate-800 dark:bg-slate-900 dark:shadow-none">
                    <div class="flex items-center justify-between">
                        <h2 class="font-display text-2xl font-semibold text-slate-900 dark:text-white">Structure</h2>
                        <button class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-semibold text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            + Add chapter
                        </button>
                    </div>

                    <div class="mt-5 space-y-3">
                        @forelse ($novel->chapters as $chapter)
                            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-3 dark:border-slate-700 dark:bg-slate-800/80">
                                <div class="flex items-center justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Chapter {{ $chapter->chapter_number ?? $loop->iteration }}</p>
                                        <h3 class="mt-1 truncate font-semibold text-slate-900 dark:text-white">{{ $chapter->title }}</h3>
                                    </div>
                                    <button class="text-slate-400 transition hover:text-teal-700 dark:hover:text-teal-400">
                                        <i class="fa-solid fa-ellipsis"></i>
                                    </button>
                                </div>

                                @if ($chapter->children->isNotEmpty())
                                    <div class="mt-3 space-y-2 border-l-2 border-slate-200 pl-3 dark:border-slate-700">
                                        @foreach ($chapter->children as $scene)
                                            <div class="flex items-center justify-between gap-3 rounded-xl bg-white px-2.5 py-2 dark:bg-slate-900">
                                                <div class="min-w-0">
                                                    <p class="truncate text-sm font-medium text-slate-700 dark:text-slate-200">{{ $scene->title }}</p>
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

                <main class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-200/40 dark:border-slate-800 dark:bg-slate-900 dark:shadow-none">
                    <div class="flex items-center justify-between border-b border-slate-200 pb-4 dark:border-slate-800">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-400">Current chapter</p>
                            <h2 class="mt-2 font-display text-2xl font-semibold text-slate-900 dark:text-white">Chapter 01 · The Quiet Ember</h2>
                        </div>

                        <div class="flex items-center gap-2 text-sm text-slate-500 dark:text-slate-400">
                            <span class="rounded-full bg-teal-50 px-2.5 py-1 font-medium text-teal-700 dark:bg-teal-950/60 dark:text-teal-300">Draft</span>
                            <span>3,420 words</span>
                        </div>
                    </div>

                    <div class="mt-5 space-y-6">
                        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-800/80">
                            <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.2em] text-slate-400">Title</label>
                            <input type="text" value="The Quiet Ember" class="field-input" />
                        </div>

                        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-800/80">
                            <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.2em] text-slate-400">Summary</label>
                            <textarea rows="4" class="field-input resize-none">A weary apprentice reconciles the last surviving ember of an old order with the uncertain promise of a new beginning.</textarea>
                        </div>

                        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-800/80">
                            <div class="mb-3 flex items-center justify-between">
                                <label class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-400">Manuscript</label>
                                <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                                    <button class="rounded-lg border border-slate-200 bg-white px-2 py-1 dark:border-slate-700 dark:bg-slate-900">Heading</button>
                                    <button class="rounded-lg border border-slate-200 bg-white px-2 py-1 dark:border-slate-700 dark:bg-slate-900">Bold</button>
                                    <button class="rounded-lg border border-slate-200 bg-white px-2 py-1 dark:border-slate-700 dark:bg-slate-900">Quote</button>
                                </div>
                            </div>

                            <div class="min-h-[420px] rounded-2xl bg-white p-5 text-[15px] leading-8 text-slate-700 shadow-inner shadow-slate-200 dark:bg-slate-900 dark:text-slate-200 dark:shadow-none">
                                <p class="mb-4">The first light of morning reached the window in a thin ribbon of amber, the kind that never warmed the room completely. Outside, the valley still slept beneath a haze of pale mist, while inside the old archive the last ember of the order glimmered in a brass brazier and refused to die.</p>
                                <p class="mb-4">Ari had spent seven winters learning the names of forgotten things—how the stars moved, how kings lied, and how grief could harden into ritual. Yet nothing in those lessons had prepared her for the silence that followed the oath.</p>
                                <p>She set the final page down and listened for the answer buried in the ash.</p>
                            </div>
                        </div>
                    </div>
                </main>

                <aside class="space-y-6">
                    <div class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm shadow-slate-200/40 dark:border-slate-800 dark:bg-slate-900 dark:shadow-none">
                        <h2 class="font-display text-2xl font-semibold text-slate-900 dark:text-white">Scene details</h2>

                        <div class="mt-4 space-y-4">
                            <div>
                                <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.2em] text-slate-400">Scene</label>
                                <input type="text" value="The Archive Halls" class="field-input" />
                            </div>

                            <div>
                                <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.2em] text-slate-400">POV character</label>
                                <select class="field-input">
                                    <option selected>Ari Thorne</option>
                                    <option>Selene Vale</option>
                                    <option>Kael Voss</option>
                                </select>
                            </div>

                            <div>
                                <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.2em] text-slate-400">Location</label>
                                <select class="field-input">
                                    <option selected>Archive of Ash</option>
                                    <option>River Keep</option>
                                    <option>Old Observatory</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-3xl border border-slate-200 bg-white p-4 shadow-sm shadow-slate-200/40 dark:border-slate-800 dark:bg-slate-900 dark:shadow-none">
                        <h2 class="font-display text-2xl font-semibold text-slate-900 dark:text-white">Quick notes</h2>

                        <ul class="mt-4 space-y-3 text-sm text-slate-600 dark:text-slate-300">
                            <li class="rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-slate-700 dark:bg-slate-800/80">
                                Ari should hesitate before breaking the seal, dramatizing the cost of memory.
                            </li>
                            <li class="rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-slate-700 dark:bg-slate-800/80">
                                The brazier should mirror the emotional arc: dim at first, then bright.
                            </li>
                            <li class="rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-slate-700 dark:bg-slate-800/80">
                                Keep the sense of old order fading without making it sentimental.
                            </li>
                        </ul>
                    </div>
                </aside>
            </div>
        </div>
    </div>
@endsection
