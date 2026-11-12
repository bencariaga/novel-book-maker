<div
    class="workspace-page-container min-h-screen text-slate-800 dark:text-slate-100 {{ $distractionFree ? 'bg-white dark:bg-slate-950 p-6' : 'p-4 sm:p-6 lg:p-8' }}"
    x-data="{ autosaveTimer: null }"
>
    @if (!$distractionFree)
        {{-- TOP NAVIGATION HEADER --}}
        <header class="surface-panel mb-6 flex flex-col gap-4 p-4 sm:p-5 md:flex-row md:items-center md:justify-between">
            <div class="flex items-center gap-4">
                <a
                    href="{{ route('dashboard') }}"
                    class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-slate-600 transition hover:bg-teal-50 hover:text-teal-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-teal-950 dark:hover:text-teal-400"
                    title="Return to Dashboard"
                >
                    <i class="fa-solid fa-arrow-left"></i>
                </a>

                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-semibold tracking-wider text-teal-700 uppercase dark:text-teal-400">
                            {{ $novel->franchise?->name ?? 'Standalone Project' }}
                        </span>
                        @if ($novel->genre)
                            <span class="text-xs text-slate-400">· {{ $novel->genre }}</span>
                        @endif
                    </div>
                    <h1 class="font-display text-2xl font-bold tracking-tight sm:text-3xl">{{ $novel->title }}</h1>
                </div>
            </div>

            {{-- Progress indicator & Action shortcuts --}}
            <div class="flex flex-wrap items-center gap-4">
                {{-- Word count progress pill --}}
                <div class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-white/70 px-4 py-2 shadow-xs dark:border-slate-800 dark:bg-slate-900/70">
                    <div class="relative flex h-9 w-9 items-center justify-center">
                        <svg class="h-9 w-9 -rotate-90" viewBox="0 0 36 36">
                            <path class="text-slate-200 dark:text-slate-800" stroke-width="3" stroke="currentColor" fill="none" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" />
                            <path
                                class="text-teal-600 transition-all duration-500 ease-out dark:text-teal-400"
                                stroke-dasharray="{{ $progressPercent }}, 100"
                                stroke-width="3"
                                stroke-linecap="round"
                                stroke="currentColor"
                                fill="none"
                                d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831"
                            />
                        </svg>
                        <span class="absolute text-[10px] font-bold">{{ $progressPercent }}%</span>
                    </div>
                    <div>
                        <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Words</div>
                        <div class="text-sm font-bold text-slate-900 dark:text-slate-100">
                            {{ number_format($totalWords) }}
                            <span class="text-xs font-normal text-slate-400">/ {{ number_format($novel->target_words) }}</span>
                        </div>
                    </div>
                </div>

                {{-- Status notification --}}
                @if ($saveNotification)
                    <div class="rounded-lg border border-teal-200 bg-teal-50 px-3 py-1.5 text-xs font-semibold text-teal-600 dark:border-teal-800 dark:bg-teal-950/60 dark:text-teal-400">
                        <i class="fa-solid fa-check mr-1"></i> {{ $saveNotification }}
                    </div>
                @endif

                {{-- Distraction-free mode toggle --}}
                <button
                    type="button"
                    wire:click="toggleDistractionFree"
                    class="secondary-button"
                    title="Full Screen Distraction Free"
                >
                    <i class="fa-solid fa-expand"></i> Focus
                </button>

                <a href="{{ route('novels.show', $novel) }}" class="secondary-button">
                    <i class="fa-solid fa-eye"></i> Details
                </a>
            </div>
        </header>

        {{-- WORKSPACE MODE TABS (Manuskript core tabs) --}}
        <div class="surface-card mb-6 flex flex-wrap gap-1 p-1.5">
            <button
                type="button"
                wire:click="setTab('editor')"
                class="flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-bold transition {{ $activeTab === 'editor' ? 'bg-teal-700 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800' }}"
            >
                <i class="fa-solid fa-feather-pointed"></i> Editor (Redaction)
            </button>
            <button
                type="button"
                wire:click="setTab('corkboard')"
                class="flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-bold transition {{ $activeTab === 'corkboard' ? 'bg-teal-700 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800' }}"
            >
                <i class="fa-solid fa-table-cells-large"></i> Corkboard / Cards
            </button>
            <button
                type="button"
                wire:click="setTab('outline')"
                class="flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-bold transition {{ $activeTab === 'outline' ? 'bg-teal-700 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800' }}"
            >
                <i class="fa-solid fa-list-tree"></i> Outline
            </button>
            <button
                type="button"
                wire:click="setTab('premise')"
                class="flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-bold transition {{ $activeTab === 'premise' ? 'bg-teal-700 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800' }}"
            >
                <i class="fa-solid fa-lightbulb"></i> Premise & Synopsis
            </button>
            <button
                type="button"
                wire:click="setTab('characters')"
                class="flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-bold transition {{ $activeTab === 'characters' ? 'bg-teal-700 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800' }}"
            >
                <i class="fa-solid fa-users"></i> Characters
            </button>
            <button
                type="button"
                wire:click="setTab('storylines')"
                class="flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-bold transition {{ $activeTab === 'storylines' ? 'bg-teal-700 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800' }}"
            >
                <i class="fa-solid fa-diagram-project"></i> Plots & Storylines
            </button>
            <button
                type="button"
                wire:click="setTab('world')"
                class="flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-bold transition {{ $activeTab === 'world' ? 'bg-teal-700 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800' }}"
            >
                <i class="fa-solid fa-earth-americas"></i> World & Settings
            </button>
            <button
                type="button"
                wire:click="setTab('infos')"
                class="flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-bold transition {{ $activeTab === 'infos' ? 'bg-teal-700 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800' }}"
            >
                <i class="fa-solid fa-book-open"></i> Metadata & Goals
            </button>
            <button
                type="button"
                wire:click="setTab('export')"
                class="flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-bold transition {{ $activeTab === 'export' ? 'bg-teal-700 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800' }}"
            >
                <i class="fa-solid fa-file-export"></i> Import / Export
            </button>
        </div>
    @endif

    {{-- TAB 1: EDITOR (REDACTION) WORKSPACE --}}
    @if ($activeTab === 'editor')
        <div class="grid gap-6 {{ $distractionFree ? 'max-w-4xl mx-auto' : 'xl:grid-cols-[280px_minmax(0,1fr)_320px]' }}">
            {{-- LEFT COLUMN: MANUSCRIPT TREE NAVIGATION (HIDDEN IN DISTRACTION FREE) --}}
            @if (!$distractionFree)
                <aside class="surface-card space-y-4 p-4">
                    <div class="flex items-center justify-between">
                        <h2 class="font-display text-xl font-bold">Structure</h2>
                        <button
                            type="button"
                            wire:click="$set('showNewChapterModal', true)"
                            class="rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 text-xs font-bold text-slate-700 hover:bg-teal-50 hover:text-teal-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                        >
                            + Chapter
                        </button>
                    </div>

                    <div class="max-h-[75vh] space-y-3 overflow-y-auto pr-1">
                        @forelse ($chapters as $chapter)
                            <div class="rounded-xl border {{ $selectedChapterId === $chapter->id && !$selectedSceneId ? 'border-teal-500 bg-teal-50/50 dark:bg-teal-950/30' : 'border-slate-200 bg-slate-50/80 dark:border-slate-800 dark:bg-slate-900/60' }} p-3 transition">
                                <div class="flex items-center justify-between gap-2">
                                    <button
                                        type="button"
                                        wire:click="selectChapter({{ $chapter->id }})"
                                        class="flex-1 truncate text-left text-sm font-semibold hover:text-teal-600"
                                    >
                                        <i class="fa-regular fa-folder mr-1.5 text-teal-600"></i>
                                        {{ $chapter->title }}
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="createScene({{ $chapter->id }})"
                                        title="Add scene to chapter"
                                        class="text-xs text-slate-400 hover:text-teal-600"
                                    >
                                        <i class="fa-solid fa-plus"></i>
                                    </button>
                                </div>

                                {{-- Chapter scenes list --}}
                                <div class="mt-2 space-y-1 border-l-2 border-slate-200 pl-3 dark:border-slate-700">
                                    @foreach ($chapter->scenes as $scene)
                                        <button
                                            type="button"
                                            wire:click="selectScene({{ $scene->id }})"
                                            class="w-full text-left flex items-center justify-between gap-1 px-2 py-1.5 rounded-lg text-xs transition {{ $selectedSceneId === $scene->id ? 'bg-teal-700 text-white font-bold' : 'hover:bg-slate-200/60 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-300' }}"
                                        >
                                            <span class="flex items-center gap-1.5 truncate">
                                                {{-- Storyline color pip if set --}}
                                                @if ($scene->storylines->first())
                                                    <span
                                                        class="inline-block h-2 w-2 rounded-full"
                                                        style="background-color: {{ $scene->storylines->first()->color }}"
                                                    ></span>
                                                @else
                                                    <i class="fa-regular fa-file-lines text-[10px]"></i>
                                                @endif
                                                {{ $scene->title }}
                                            </span>
                                            <span class="text-[10px] opacity-75">{{ $scene->word_count ?: str_word_count(strip_tags($scene->content ?? '')) }}w</span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @empty
                            <div class="py-8 text-center text-sm text-slate-400">
                                No chapters yet.<br />
                                <button
                                    type="button"
                                    wire:click="$set('showNewChapterModal', true)"
                                    class="mt-2 font-bold text-teal-600 hover:underline"
                                >
                                    + Add Chapter
                                </button>
                            </div>
                        @endforelse
                    </div>
                </aside>
            @endif

            {{-- CENTER COLUMN: ACTIVE WRITING SURFACE --}}
            <main class="space-y-4">
                <div class="surface-card p-5">
                    @if ($distractionFree)
                        <div class="mb-4 flex items-center justify-between">
                            <button
                                type="button"
                                wire:click="toggleDistractionFree"
                                class="text-xs font-bold text-slate-500 hover:text-slate-800 dark:hover:text-slate-100"
                            >
                                <i class="fa-solid fa-compress mr-1"></i> Exit Focus Mode
                            </button>
                            <span class="text-xs text-slate-400">
                                {{ str_word_count(strip_tags($editorContent)) }} words
                            </span>
                        </div>
                    @endif

                    {{-- Title row and status --}}
                    <div class="mb-4 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                        <input
                            type="text"
                            wire:model.live.debounce.600ms="editorTitle"
                            placeholder="Title..."
                            class="font-display w-full border-0 bg-transparent p-0 text-2xl font-bold text-slate-900 placeholder:text-slate-400 focus:ring-0 dark:text-slate-100"
                        />

                        <div class="flex items-center gap-2">
                            <span class="text-xs font-semibold px-2.5 py-1 rounded-full uppercase tracking-wider {{ match($editorStatus) { 'finished' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300', 'revised' => 'bg-blue-100 text-blue-800 dark:bg-blue-950/60 dark:text-blue-300', 'draft' => 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300', default => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300' } }}">
                                {{ $editorStatus }}
                            </span>
                            <button type="button" wire:click="saveEditor" class="primary-button px-3 py-1.5 text-xs">
                                <i class="fa-solid fa-floppy-disk"></i> Save
                            </button>
                        </div>
                    </div>

                    {{-- Main Editor Textarea with Alpine autosave debounce --}}
                    <div class="relative">
                        <textarea
                            wire:model.live.debounce.800ms="editorContent"
                            rows="22"
                            placeholder="Begin writing your story here..."
                            class="w-full resize-y rounded-xl border-0 bg-white/90 p-5 font-serif text-base leading-relaxed text-slate-800 shadow-inner ring-1 ring-slate-200/70 focus:ring-2 focus:ring-teal-700 focus:outline-none sm:text-lg dark:bg-slate-900/90 dark:text-slate-100 dark:ring-slate-800"
                        ></textarea>
                    </div>

                    <div class="mt-3 flex items-center justify-between text-xs text-slate-400">
                        <span>
                            Words:
                            <strong class="text-slate-700 dark:text-slate-200">{{ str_word_count(strip_tags($editorContent)) }}</strong>
                            · Chars: {{ strlen($editorContent) }}
                            @if ($editorTargetWords)
                                · Target: {{ $editorTargetWords }}
                            @endif
                        </span>
                        <span>Auto-saved to cloud/local</span>
                    </div>
                </div>
            </main>

            {{-- RIGHT COLUMN: SCENE INSPECTOR & METADATA (HIDDEN IN DISTRACTION FREE) --}}
            @if (!$distractionFree)
                <aside class="space-y-4">
                    <div class="surface-card space-y-4 p-4">
                        <h2 class="font-display text-lg font-bold">Metadata & Continuity</h2>

                        {{-- Status & Importance --}}
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="mb-1 block text-[11px] font-bold tracking-wider text-slate-400 uppercase">Status</label>
                                <select wire:model.live="editorStatus" class="field-input text-xs">
                                    <option value="idea">Idea</option>
                                    <option value="outline">Outline</option>
                                    <option value="draft">Draft</option>
                                    <option value="revised">Revised</option>
                                    <option value="finished">Finished</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-1 block text-[11px] font-bold tracking-wider text-slate-400 uppercase">Importance</label>
                                <select wire:model.live="editorImportance" class="field-input text-xs">
                                    <option value="1">1 - Minor</option>
                                    <option value="2">2 - Supporting</option>
                                    <option value="3">3 - Standard</option>
                                    <option value="4">4 - Crucial</option>
                                    <option value="5">5 - Climax / Peak</option>
                                </select>
                            </div>
                        </div>

                        {{-- POV Character --}}
                        <div>
                            <label class="mb-1 block text-[11px] font-bold tracking-wider text-slate-400 uppercase">POV Character</label>
                            <select wire:model.live="editorPovCharacterId" class="field-input text-xs">
                                <option value="">No POV Assigned</option>
                                @foreach ($characters as $char)
                                    <option value="{{ $char->id }}">{{ $char->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Setting / Location --}}
                        <div>
                            <label class="mb-1 block text-[11px] font-bold tracking-wider text-slate-400 uppercase">Setting / Location</label>
                            <select wire:model.live="editorSettingId" class="field-input text-xs">
                                <option value="">No Location Assigned</option>
                                @foreach ($settings as $st)
                                    <option value="{{ $st->id }}">{{ $st->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Storylines Assignment --}}
                        <div>
                            <label class="mb-1 block text-[11px] font-bold tracking-wider text-slate-400 uppercase">Storylines / Subplots</label>
                            <div class="max-h-36 space-y-1.5 overflow-y-auto">
                                @forelse ($storylines as $sl)
                                    <label class="flex cursor-pointer items-center gap-2 text-xs text-slate-700 dark:text-slate-300">
                                        <input
                                            type="checkbox"
                                            wire:model.live="editorStorylineIds"
                                            value="{{ $sl->id }}"
                                            class="rounded text-teal-600 focus:ring-teal-500"
                                        />
                                        <span
                                            class="h-2.5 w-2.5 rounded-full"
                                            style="background-color: {{ $sl->color }}"
                                        ></span>
                                        {{ $sl->title }}
                                    </label>
                                @empty
                                    <span class="text-xs text-slate-400">No storylines created.</span>
                                @endforelse
                            </div>
                        </div>

                        {{-- Scene Summary --}}
                        <div>
                            <label class="mb-1 block text-[11px] font-bold tracking-wider text-slate-400 uppercase">Scene Summary</label>
                            <textarea
                                wire:model.live.debounce.500ms="editorSummary"
                                rows="3"
                                placeholder="Brief synopsis of what happens in this scene..."
                                class="field-input text-xs"
                            ></textarea>
                        </div>

                        {{-- Scene Notes --}}
                        <div>
                            <label class="mb-1 block text-[11px] font-bold tracking-wider text-slate-400 uppercase">Research & Notes</label>
                            <textarea
                                wire:model.live.debounce.500ms="editorNotes"
                                rows="3"
                                placeholder="Drafting notes, reminders, foreshadowing..."
                                class="field-input text-xs"
                            ></textarea>
                        </div>

                        {{-- Delete scene button --}}
                        @if ($selectedSceneId)
                            <div class="border-t border-slate-200 pt-2 dark:border-slate-800">
                                <button
                                    type="button"
                                    wire:click="deleteSelectedScene({{ $selectedSceneId }})"
                                    wire:confirm="Are you sure you want to delete this scene?"
                                    class="text-xs font-semibold text-rose-600 hover:text-rose-800"
                                >
                                    <i class="fa-regular fa-trash-can mr-1"></i> Delete this scene
                                </button>
                            </div>
                        @elseif ($selectedChapterId)
                            <div class="border-t border-slate-200 pt-2 dark:border-slate-800">
                                <button
                                    type="button"
                                    wire:click="deleteSelectedChapter({{ $selectedChapterId }})"
                                    wire:confirm="Delete this chapter and all of its scenes?"
                                    class="text-xs font-semibold text-rose-600 hover:text-rose-800"
                                >
                                    <i class="fa-regular fa-trash-can mr-1"></i> Delete this chapter
                                </button>
                            </div>
                        @endif
                    </div>
                </aside>
            @endif
        </div>
    @endif

    {{-- TAB 2: CORKBOARD / INDEX CARDS VIEW (MANUSKRIPT SIGNATURE WORKFLOW) --}}
    @if ($activeTab === 'corkboard')
        <div class="space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="font-display text-2xl font-bold">Corkboard / Index Cards</h2>
                    <p class="text-xs text-slate-500">
                        Visual index cards for rapid scene drafting, summaries, and storyline tracking.
                    </p>
                </div>

                <button type="button" wire:click="$set('showNewChapterModal', true)" class="primary-button text-xs">
                    + Add Chapter
                </button>
            </div>

            @foreach ($chapters as $chapter)
                <div class="surface-card space-y-4 p-5">
                    <div class="flex items-center justify-between border-b border-slate-200 pb-3 dark:border-slate-800">
                        <div class="flex items-center gap-3">
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-teal-100 text-xs font-bold text-teal-800 dark:bg-teal-950 dark:text-teal-300">
                                {{ $loop->iteration }}
                            </span>
                            <h3 class="font-display text-lg font-bold">{{ $chapter->title }}</h3>
                        </div>

                        <button
                            type="button"
                            wire:click="createScene({{ $chapter->id }})"
                            class="secondary-button px-3 py-1 text-xs"
                        >
                            + Add Card
                        </button>
                    </div>

                    {{-- Cards Grid --}}
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                        @forelse ($chapter->scenes as $scene)
                            <div
                                wire:click="selectScene({{ $scene->id }}); setTab('editor');"
                                class="group flex min-h-[190px] cursor-pointer flex-col justify-between rounded-xl border border-amber-200/80 bg-amber-50/40 p-4 shadow-xs transition hover:-translate-y-0.5 hover:shadow-md dark:border-amber-900/40 dark:bg-slate-900/80"
                            >
                                <div>
                                    <div class="mb-2 flex items-center justify-between gap-2">
                                        <h4 class="truncate text-sm font-bold text-slate-800 group-hover:text-teal-600 dark:text-slate-100">
                                            {{ $scene->title }}
                                        </h4>
                                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full uppercase {{ match($scene->status) { 'finished' => 'bg-emerald-100 text-emerald-800', 'draft' => 'bg-amber-100 text-amber-800', default => 'bg-slate-100 text-slate-700' } }}">
                                            {{ $scene->status }}
                                        </span>
                                    </div>

                                    <p class="line-clamp-4 font-serif text-xs leading-relaxed text-slate-600 dark:text-slate-300">
                                        {{ $scene->summary ?: 'No summary written yet. Click to inspect and write.' }}
                                    </p>
                                </div>

                                <div class="mt-4 flex items-center justify-between border-t border-amber-200/60 pt-3 text-[11px] text-slate-500 dark:border-slate-800">
                                    <span>POV: {{ $scene->povCharacter?->name ?? 'None' }}</span>
                                    <span>{{ $scene->word_count ?: str_word_count(strip_tags($scene->content ?? '')) }} words</span>
                                </div>
                            </div>
                        @empty
                            <div class="col-span-full rounded-xl border-2 border-dashed border-slate-200 py-6 text-center dark:border-slate-800">
                                <p class="text-xs text-slate-400">No scenes in this chapter yet.</p>
                                <button
                                    type="button"
                                    wire:click="createScene({{ $chapter->id }})"
                                    class="mt-2 text-xs font-bold text-teal-600 hover:underline"
                                >
                                    + Create first scene card
                                </button>
                            </div>
                        @endforelse
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- TAB 3: HIERARCHICAL OUTLINE VIEW --}}
    @if ($activeTab === 'outline')
        <div class="surface-card space-y-6 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="font-display text-2xl font-bold">Manuscript Outline</h2>
                    <p class="text-xs text-slate-500">
                        Complete story structure table with status, word counts, and POV tracking.
                    </p>
                </div>

                <div class="flex items-center gap-2">
                    <button type="button" wire:click="$set('showNewChapterModal', true)" class="primary-button text-xs">
                        + New Chapter
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 tracking-wider text-slate-500 uppercase dark:bg-slate-800/60">
                        <tr>
                            <th class="p-3">Item / Title</th>
                            <th class="p-3">Status</th>
                            <th class="p-3">POV Character</th>
                            <th class="p-3">Location</th>
                            <th class="p-3">Words</th>
                            <th class="p-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 font-sans dark:divide-slate-800">
                        @foreach ($chapters as $chapter)
                            {{-- Chapter Header Row --}}
                            <tr class="bg-slate-100/70 font-bold dark:bg-slate-900">
                                <td class="flex items-center gap-2 p-3">
                                    <i class="fa-regular fa-folder-open text-teal-600"></i>
                                    {{ $chapter->title }}
                                </td>
                                <td class="p-3">{{ $chapter->status }}</td>
                                <td class="p-3 text-slate-400">—</td>
                                <td class="p-3 text-slate-400">—</td>
                                <td class="p-3">
                                    {{ $chapter->scenes->sum(fn ($s) => $s->word_count ?: str_word_count(strip_tags($s->content ?? ''))) }}
                                </td>
                                <td class="p-3 text-right">
                                    <button
                                        type="button"
                                        wire:click="createScene({{ $chapter->id }})"
                                        class="mr-2 font-semibold text-teal-600 hover:underline"
                                    >
                                        + Scene
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="selectChapter({{ $chapter->id }}); setTab('editor');"
                                        class="text-slate-600 hover:text-slate-900 dark:text-slate-300"
                                    >
                                        Edit
                                    </button>
                                </td>
                            </tr>

                            {{-- Scene Rows --}}
                            @foreach ($chapter->scenes as $scene)
                                <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                                    <td class="flex items-center gap-2 p-3 pl-8">
                                        @if ($scene->storylines->first())
                                            <span
                                                class="h-2 w-2 rounded-full"
                                                style="background-color: {{ $scene->storylines->first()->color }}"
                                            ></span>
                                        @else
                                            <i class="fa-regular fa-file text-slate-400"></i>
                                        @endif
                                        <button
                                            type="button"
                                            wire:click="selectScene({{ $scene->id }}); setTab('editor');"
                                            class="font-medium hover:text-teal-600"
                                        >
                                            {{ $scene->title }}
                                        </button>
                                    </td>
                                    <td class="p-3">
                                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full uppercase {{ match($scene->status) { 'finished' => 'bg-emerald-100 text-emerald-800', 'draft' => 'bg-amber-100 text-amber-800', default => 'bg-slate-100 text-slate-700' } }}">
                                            {{ $scene->status }}
                                        </span>
                                    </td>
                                    <td class="p-3">{{ $scene->povCharacter?->name ?? '—' }}</td>
                                    <td class="p-3">{{ $scene->setting?->name ?? '—' }}</td>
                                    <td class="p-3">
                                        {{ $scene->word_count ?: str_word_count(strip_tags($scene->content ?? '')) }}
                                    </td>
                                    <td class="p-3 text-right">
                                        <button
                                            type="button"
                                            wire:click="selectScene({{ $scene->id }}); setTab('editor');"
                                            class="text-teal-600 hover:underline"
                                        >
                                            Open in Editor
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- TAB 4: PREMISE & STORY DEVELOPMENT (MANUSKRIPT STEP-BY-STEP METHOD) --}}
    @if ($activeTab === 'premise')
        <div class="surface-card mx-auto max-w-4xl space-y-6 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="font-display text-2xl font-bold">Premise & Story Development</h2>
                    <p class="text-xs text-slate-500">
                        Progressively develop your narrative concept from a single sentence into a full synopsis.
                    </p>
                </div>
                <button type="button" wire:click="savePremise" class="primary-button text-xs">
                    <i class="fa-solid fa-floppy-disk"></i> Save Premise
                </button>
            </div>

            {{-- Step 1: 1-Sentence Premise --}}
            <div class="space-y-2 rounded-xl border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-900/60">
                <div class="flex items-center justify-between">
                    <label class="text-sm font-bold text-teal-800 dark:text-teal-300"> 1. One-Sentence Premise </label>
                    <span class="text-[11px] text-slate-400">Core hook / logline</span>
                </div>
                <p class="text-xs text-slate-500">
                    Summarize who the protagonist is, the inciting crisis, and what is at stake in one single compelling
                    sentence.
                </p>
                <textarea
                    wire:model.defer="premiseOneSentence"
                    rows="2"
                    placeholder="When [Protagonist] faces [Inciting Incident], they must [Goal] or risk [Stakes]..."
                    class="field-input text-sm"
                ></textarea>
            </div>

            {{-- Step 2: 1-Paragraph Summary --}}
            <div class="space-y-2 rounded-xl border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-900/60">
                <div class="flex items-center justify-between">
                    <label class="text-sm font-bold text-teal-800 dark:text-teal-300"> 2. One-Paragraph Summary </label>
                    <span class="text-[11px] text-slate-400">Act 1, 2, 3 progression</span>
                </div>
                <p class="text-xs text-slate-500">
                    Expand the premise to cover the setup, major turning points, the central conflict, and the climax
                    resolution.
                </p>
                <textarea
                    wire:model.defer="premiseOneParagraph"
                    rows="5"
                    placeholder="Expand your premise into a five-sentence story arc..."
                    class="field-input text-sm"
                ></textarea>
            </div>

            {{-- Step 3: 1-Page Synopsis --}}
            <div class="space-y-2 rounded-xl border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-900/60">
                <div class="flex items-center justify-between">
                    <label class="text-sm font-bold text-teal-800 dark:text-teal-300"> 3. One-Page Synopsis </label>
                    <span class="text-[11px] text-slate-400">Comprehensive overview</span>
                </div>
                <p class="text-xs text-slate-500">
                    A full narrative summary touching on character motivations, secondary storylines, and key
                    revelations.
                </p>
                <textarea
                    wire:model.defer="premiseOnePage"
                    rows="8"
                    placeholder="Detailed one-page overview of the novel..."
                    class="field-input text-sm"
                ></textarea>
            </div>

            {{-- Step 4: Full Synopsis / Master Notes --}}
            <div class="space-y-2 rounded-xl border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-900/60">
                <div class="flex items-center justify-between">
                    <label class="text-sm font-bold text-teal-800 dark:text-teal-300">
                        4. Master Plot Structure & Notes
                    </label>
                    <span class="text-[11px] text-slate-400">Themes, motifs, world logic</span>
                </div>
                <textarea
                    wire:model.defer="fullSynopsis"
                    rows="8"
                    placeholder="Thematic notes, character journeys, plot rules..."
                    class="field-input text-sm"
                ></textarea>
            </div>
        </div>
    @endif

    {{-- TAB 5: CHARACTERS (MANUSKRIPT CAST DIRECTORY) --}}
    @if ($activeTab === 'characters')
        <div class="space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="font-display text-2xl font-bold">Characters & Cast</h2>
                    <p class="text-xs text-slate-500">Track character arcs, roles, conflicts, and scene appearances.</p>
                </div>
                <button type="button" wire:click="$set('showNewCharacterModal', true)" class="primary-button text-xs">
                    + Add Character
                </button>
            </div>

            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @forelse ($characters as $character)
                    <div class="surface-card space-y-4 p-5">
                        <div class="flex items-start justify-between">
                            <div>
                                <h3 class="font-display text-lg font-bold">{{ $character->name }}</h3>
                                <span class="inline-block rounded-full bg-teal-100 px-2.5 py-0.5 text-[11px] font-bold text-teal-800 dark:bg-teal-950 dark:text-teal-300">
                                    {{ $character->pivot->role ?? 'Cast Member' }}
                                </span>
                            </div>
                            <a
                                href="{{ route('characters.show', $character) }}"
                                class="text-slate-400 hover:text-teal-600"
                            >
                                <i class="fa-solid fa-arrow-up-right-from-square text-xs"></i>
                            </a>
                        </div>

                        <p class="text-xs leading-relaxed text-slate-600 dark:text-slate-300">
                            {{ $character->summary ?: 'No character profile summary provided yet.' }}
                        </p>

                        @if ($character->pivot?->significance)
                            <div class="rounded-lg bg-slate-50 p-2.5 text-xs dark:bg-slate-900">
                                <strong class="text-teal-700 dark:text-teal-400">Arc:</strong>
                                {{ $character->pivot->significance }}
                            </div>
                        @endif

                        <div class="flex items-center justify-between border-t border-slate-200 pt-3 text-xs text-slate-400 dark:border-slate-800">
                            <span>Scenes with POV: {{ $novel->chapters->sum(fn ($ch) => $ch->scenes->where('pov_character_id', $character->id)->count()) }}</span>
                        </div>
                    </div>
                @empty
                    <div class="surface-card col-span-full py-12 text-center">
                        <i class="fa-solid fa-users mb-3 text-4xl text-slate-300 dark:text-slate-700"></i>
                        <p class="text-sm font-semibold">No characters connected to this novel yet.</p>
                        <button
                            type="button"
                            wire:click="$set('showNewCharacterModal', true)"
                            class="primary-button mt-3 text-xs"
                        >
                            Add First Character
                        </button>
                    </div>
                @endforelse
            </div>
        </div>
    @endif

    {{-- TAB 6: PLOTS & STORYLINES (MANUSKRIPT STORYLINE MATRIX) --}}
    @if ($activeTab === 'storylines')
        <div class="space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="font-display text-2xl font-bold">Plots & Parallel Storylines</h2>
                    <p class="text-xs text-slate-500">
                        Color-coded plot threads (Main plot, Romance, Mystery, Secondary arc) assigned across scenes.
                    </p>
                </div>
                <button type="button" wire:click="$set('showNewStorylineModal', true)" class="primary-button text-xs">
                    + New Storyline
                </button>
            </div>

            <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @forelse ($storylines as $storyline)
                    <div
                        class="surface-card space-y-3 border-t-4 p-5"
                        style="border-top-color: {{ $storyline->color }}"
                    >
                        <div class="flex items-center justify-between">
                            <h3 class="font-display flex items-center gap-2 text-lg font-bold">
                                <span
                                    class="h-3 w-3 rounded-full"
                                    style="background-color: {{ $storyline->color }}"
                                ></span>
                                {{ $storyline->title }}
                            </h3>
                            <span class="text-xs font-bold text-slate-500">{{ $storyline->scenes_count }} scenes</span>
                        </div>

                        <p class="text-xs leading-relaxed text-slate-600 dark:text-slate-300">
                            {{ $storyline->description ?: 'No plotline description entered.' }}
                        </p>
                    </div>
                @empty
                    <div class="surface-card col-span-full py-12 text-center">
                        <i class="fa-solid fa-diagram-project mb-3 text-4xl text-slate-300 dark:text-slate-700"></i>
                        <p class="text-sm font-semibold">No storylines created yet.</p>
                        <p class="mt-1 text-xs text-slate-400">
                            Create parallel plot threads to track recurring conflicts through the novel.
                        </p>
                        <button
                            type="button"
                            wire:click="$set('showNewStorylineModal', true)"
                            class="primary-button mt-3 text-xs"
                        >
                            + Create Storyline
                        </button>
                    </div>
                @endforelse
            </div>
        </div>
    @endif

    {{-- TAB 7: WORLD & SETTINGS --}}
    @if ($activeTab === 'world')
        <div class="space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="font-display text-2xl font-bold">Worldbuilding & Locations</h2>
                    <p class="text-xs text-slate-500">
                        Encyclopedic reference points linked to scenes and narrative settings.
                    </p>
                </div>
                @if ($novel->franchise)
                    <a
                        href="{{ route('franchises.worldbuilding', $novel->franchise) }}"
                        class="secondary-button text-xs"
                    >
                        Open Franchise Lore
                    </a>
                @endif
            </div>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @forelse ($settings as $setting)
                    <div class="surface-card space-y-2 p-5">
                        <div class="flex items-center justify-between">
                            <h3 class="text-base font-bold">{{ $setting->name }}</h3>
                            <span class="text-[10px] font-bold text-slate-400 uppercase">{{ $setting->setting_type ?? 'Location' }}</span>
                        </div>
                        <p class="text-xs text-slate-600 dark:text-slate-300">
                            {{ $setting->description ?: 'No location description recorded.' }}
                        </p>
                    </div>
                @empty
                    <div class="surface-card col-span-full py-10 text-center">
                        <p class="text-sm text-slate-400">No specific locations linked to this novel yet.</p>
                    </div>
                @endforelse
            </div>
        </div>
    @endif

    {{-- TAB 8: METADATA & GOALS --}}
    @if ($activeTab === 'infos')
        <div class="surface-card mx-auto max-w-3xl space-y-6 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="font-display text-2xl font-bold">Book Metadata & Goals</h2>
                    <p class="text-xs text-slate-500">
                        Configure book details, series sequence, and word count targets.
                    </p>
                </div>
                <button type="button" wire:click="saveBookInfo" class="primary-button text-xs">
                    <i class="fa-solid fa-floppy-disk"></i> Save Info
                </button>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-xs font-bold tracking-wider text-slate-500 uppercase">Book Title</label>
                    <input type="text" wire:model.defer="novelTitle" class="field-input" />
                </div>

                <div>
                    <label class="mb-1 block text-xs font-bold tracking-wider text-slate-500 uppercase">Subtitle</label>
                    <input type="text" wire:model.defer="novelSubtitle" class="field-input" />
                </div>

                <div>
                    <label class="mb-1 block text-xs font-bold tracking-wider text-slate-500 uppercase">Author Name</label>
                    <input type="text" wire:model.defer="novelAuthor" class="field-input" />
                </div>

                <div>
                    <label class="mb-1 block text-xs font-bold tracking-wider text-slate-500 uppercase">Series Name</label>
                    <input type="text" wire:model.defer="novelSeries" class="field-input" />
                </div>

                <div>
                    <label class="mb-1 block text-xs font-bold tracking-wider text-slate-500 uppercase">Volume #</label>
                    <input type="number" wire:model.defer="novelVolume" class="field-input" />
                </div>

                <div>
                    <label class="mb-1 block text-xs font-bold tracking-wider text-slate-500 uppercase">Genre</label>
                    <input type="text" wire:model.defer="novelGenre" class="field-input" />
                </div>

                <div>
                    <label class="mb-1 block text-xs font-bold tracking-wider text-slate-500 uppercase">Target Word Count</label>
                    <input type="number" wire:model.defer="novelTargetWords" class="field-input" />
                </div>

                <div class="sm:col-span-2">
                    <label class="mb-1 block text-xs font-bold tracking-wider text-slate-500 uppercase">Backcover Blurb</label>
                    <textarea wire:model.defer="novelBlurb" rows="4" class="field-input"></textarea>
                </div>
            </div>
        </div>
    @endif

    {{-- TAB 9: IMPORT / EXPORT ENGINE --}}
    @if ($activeTab === 'export')
        <div class="mx-auto grid max-w-5xl gap-6 lg:grid-cols-2">
            {{-- EXPORT CARD --}}
            <div class="surface-card space-y-6 p-6">
                <div>
                    <h2 class="font-display flex items-center gap-2 text-2xl font-bold">
                        <i class="fa-solid fa-file-export text-teal-600"></i> Export Manuscript
                    </h2>
                    <p class="mt-1 text-xs text-slate-500">
                        Compile and download your completed manuscript in standard publishing formats.
                    </p>
                </div>

                <div class="space-y-4">
                    <div>
                        <label class="mb-2 block text-xs font-bold tracking-wider text-slate-500 uppercase">Export Format</label>
                        <div class="grid grid-cols-2 gap-3">
                            <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 p-3 hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-900">
                                <input
                                    type="radio"
                                    wire:model.live="exportFormat"
                                    value="markdown"
                                    class="text-teal-600"
                                />
                                <span class="text-xs font-bold">Markdown (.md)</span>
                            </label>
                            <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 p-3 hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-900">
                                <input type="radio" wire:model.live="exportFormat" value="txt" class="text-teal-600" />
                                <span class="text-xs font-bold">Plain Text (.txt)</span>
                            </label>
                            <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 p-3 hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-900">
                                <input type="radio" wire:model.live="exportFormat" value="html" class="text-teal-600" />
                                <span class="text-xs font-bold">HTML Book (.html)</span>
                            </label>
                            <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 p-3 hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-900">
                                <input type="radio" wire:model.live="exportFormat" value="docx" class="text-teal-600" />
                                <span class="text-xs font-bold">MS Word (.doc)</span>
                            </label>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label class="flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300">
                            <input
                                type="checkbox"
                                wire:model.live="exportIncludeTitles"
                                class="rounded text-teal-600"
                            />
                            Include individual scene titles as sub-headings
                        </label>
                        <label class="flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300">
                            <input
                                type="checkbox"
                                wire:model.live="exportIncludeSummary"
                                class="rounded text-teal-600"
                            />
                            Include novel blurb / synopsis header
                        </label>
                    </div>

                    <button type="button" wire:click="handleExport" class="primary-button w-full justify-center">
                        <i class="fa-solid fa-download"></i> Download Export
                    </button>
                </div>
            </div>

            {{-- IMPORT CARD --}}
            <div class="surface-card space-y-6 p-6">
                <div>
                    <h2 class="font-display flex items-center gap-2 text-2xl font-bold">
                        <i class="fa-solid fa-file-import text-teal-600"></i> Import Manuscript
                    </h2>
                    <p class="mt-1 text-xs text-slate-500">
                        Import chapters and scenes from existing Markdown (.md) or Text (.txt) files.
                    </p>
                </div>

                <div class="space-y-4">
                    <div class="rounded-xl border-2 border-dashed border-slate-300 p-6 text-center dark:border-slate-700">
                        <input type="file" wire:model="importFile" accept=".txt,.md" class="text-xs" />
                        <p class="mt-2 text-xs text-slate-400">
                            Recognizes <code class="font-mono"># Chapter</code> headings and
                            <code class="font-mono">* * *</code> scene dividers automatically.
                        </p>
                    </div>

                    @error('importFile')
                        <span class="text-xs font-bold text-rose-600">{{ $message }}</span>
                    @enderror

                    <button
                        type="button"
                        wire:click="handleImport"
                        wire:loading.attr="disabled"
                        class="secondary-button w-full justify-center"
                    >
                        <i class="fa-solid fa-upload"></i> Run Importer
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL: NEW CHAPTER --}}
    @if ($showNewChapterModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
            <div class="surface-panel w-full max-w-md space-y-4 p-6">
                <h3 class="font-display text-xl font-bold">Create New Chapter</h3>
                <div>
                    <label class="mb-1 block text-xs font-bold text-slate-500 uppercase">Chapter Title</label>
                    <input
                        type="text"
                        wire:model.defer="newChapterTitle"
                        wire:keydown.enter="createChapter"
                        placeholder="e.g. Chapter 1: The First Step"
                        class="field-input"
                        autofocus
                    />
                    @error('newChapterTitle')
                        <span class="text-xs text-rose-600">{{ $message }}</span>
                    @enderror
                </div>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <button
                        type="button"
                        wire:click="$set('showNewChapterModal', false)"
                        class="secondary-button text-xs"
                    >
                        Cancel
                    </button>
                    <button type="button" wire:click="createChapter" class="primary-button text-xs">Add Chapter</button>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL: NEW STORYLINE --}}
    @if ($showNewStorylineModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
            <div class="surface-panel w-full max-w-md space-y-4 p-6">
                <h3 class="font-display text-xl font-bold">New Storyline / Plot Thread</h3>
                <div>
                    <label class="mb-1 block text-xs font-bold text-slate-500 uppercase">Title</label>
                    <input
                        type="text"
                        wire:model.defer="newStorylineTitle"
                        placeholder="e.g. Main Plot: Finding the Relic"
                        class="field-input"
                    />
                </div>
                <div>
                    <label class="mb-1 block text-xs font-bold text-slate-500 uppercase">Color Badge</label>
                    <input
                        type="color"
                        wire:model.defer="newStorylineColor"
                        class="h-10 w-full cursor-pointer rounded-lg"
                    />
                </div>
                <div>
                    <label class="mb-1 block text-xs font-bold text-slate-500 uppercase">Description / Goal</label>
                    <textarea
                        wire:model.defer="newStorylineDescription"
                        rows="3"
                        class="field-input text-xs"
                        placeholder="What is the conflict or progression of this plot thread?"
                    ></textarea>
                </div>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <button
                        type="button"
                        wire:click="$set('showNewStorylineModal', false)"
                        class="secondary-button text-xs"
                    >
                        Cancel
                    </button>
                    <button type="button" wire:click="createStoryline" class="primary-button text-xs">
                        Create Storyline
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL: NEW CHARACTER --}}
    @if ($showNewCharacterModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
            <div class="surface-panel w-full max-w-md space-y-4 p-6">
                <h3 class="font-display text-xl font-bold">Add Character to Novel</h3>
                <div>
                    <label class="mb-1 block text-xs font-bold text-slate-500 uppercase">Name</label>
                    <input
                        type="text"
                        wire:model.defer="newCharacterName"
                        class="field-input"
                        placeholder="Character Name"
                    />
                </div>
                <div>
                    <label class="mb-1 block text-xs font-bold text-slate-500 uppercase">Role</label>
                    <select wire:model.defer="newCharacterRole" class="field-input text-xs">
                        <option value="Protagonist">Protagonist</option>
                        <option value="Antagonist">Antagonist</option>
                        <option value="Supporting">Supporting Cast</option>
                        <option value="Mentor">Mentor</option>
                        <option value="Minor">Minor / Background</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-bold text-slate-500 uppercase">Short Description</label>
                    <textarea
                        wire:model.defer="newCharacterSummary"
                        rows="3"
                        class="field-input text-xs"
                        placeholder="Core motivation, traits..."
                    ></textarea>
                </div>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <button
                        type="button"
                        wire:click="$set('showNewCharacterModal', false)"
                        class="secondary-button text-xs"
                    >
                        Cancel
                    </button>
                    <button type="button" wire:click="createCharacter" class="primary-button text-xs">
                        Save Character
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
