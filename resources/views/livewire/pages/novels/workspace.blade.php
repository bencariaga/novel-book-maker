<div
    class="workspace-page-container min-h-screen text-slate-800 dark:text-slate-100 {{ $distractionFree ? 'bg-white dark:bg-slate-950 p-4 sm:p-6 lg:p-8 max-w-4xl mx-auto' : 'space-y-4 sm:space-y-6' }}"
    x-data="{
        leftSidebarOpen: window.matchMedia('(min-width: 1024px)').matches,
        rightInspectorOpen: window.matchMedia('(min-width: 1024px)').matches,
        collapsedChapters: {},
        draggedSceneId: null,
        draggedChapterId: null,
        toggleChapter(id) {
            this.collapsedChapters[id] = ! this.collapsedChapters[id];
        },
    }"
>
    @if (!$distractionFree)
        {{-- TOP WORKSPACE STATUS BAR & GOAL PROGRESS --}}
        <header class="surface-panel flex flex-col gap-4 p-4 sm:p-5 md:flex-row md:items-center md:justify-between">
            <div class="flex min-w-0 items-center gap-3 sm:gap-4">
                <a
                    href="{{ route('dashboard') }}"
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600 transition hover:bg-teal-50 hover:text-teal-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-teal-950 dark:hover:text-teal-400"
                    title="Return to Dashboard"
                >
                    <i class="fa-solid fa-arrow-left text-sm"></i>
                </a>

                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-[10px] font-bold tracking-wider text-teal-700 uppercase sm:text-xs dark:text-teal-400">
                            {{ $novel->franchise?->name ?? 'Standalone Project' }}
                        </span>
                        @if ($novel->genre)
                            <span class="text-xs text-slate-400">· {{ $novel->genre }}</span>
                        @endif
                    </div>
                    <h1 class="font-display truncate text-xl font-bold tracking-tight text-slate-900 sm:text-2xl lg:text-3xl dark:text-slate-100">
                        {{ $novel->title }}
                    </h1>
                </div>
            </div>

            {{-- Progress indicator & Action shortcuts --}}
            <div class="flex flex-wrap items-center gap-3">
                {{-- Word count progress pill --}}
                <div class="flex items-center gap-3 rounded-2xl border border-slate-200/80 bg-white/80 px-3.5 py-1.5 shadow-xs dark:border-slate-800 dark:bg-slate-900/80">
                    <div class="relative flex h-8 w-8 items-center justify-center">
                        <svg class="h-8 w-8 -rotate-90" viewBox="0 0 36 36">
                            <path class="text-slate-200 dark:text-slate-800" stroke-width="3.2" stroke="currentColor" fill="none" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" />
                            <path
                                class="text-teal-600 transition-all duration-500 ease-out dark:text-teal-400"
                                stroke-dasharray="{{ $progressPercent }}, 100"
                                stroke-width="3.2"
                                stroke-linecap="round"
                                stroke="currentColor"
                                fill="none"
                                d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831"
                            />
                        </svg>
                        <span class="absolute text-[9px] font-bold">{{ $progressPercent }}%</span>
                    </div>
                    <div>
                        <div class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">Total Words</div>
                        <div class="text-xs font-bold text-slate-900 dark:text-slate-100">
                            {{ number_format($totalWords) }}
                            <span class="text-[10px] font-normal text-slate-400">/ {{ number_format($novel->target_words) }}</span>
                        </div>
                    </div>
                </div>

                {{-- Save status indicator --}}
                <div
                    role="status"
                    aria-live="polite"
                    aria-atomic="true"
                    class="flex items-center gap-1.5 text-xs font-semibold px-2.5 py-1 rounded-lg border {{
                        match ($saveStatus) {
                            'saving' => 'border-amber-300 bg-amber-50 text-amber-700 dark:border-amber-800 dark:bg-amber-950/60 dark:text-amber-300',
                            'error' => 'border-rose-300 bg-rose-50 text-rose-700 dark:border-rose-800 dark:bg-rose-950/60 dark:text-rose-300',
                            default => 'border-teal-200 bg-teal-50 text-teal-700 dark:border-teal-800 dark:bg-teal-950/60 dark:text-teal-300',
                        }
                    }}"
                >
                    @if ($saveStatus === 'saving')
                        <i class="fa-solid fa-circle-notch fa-spin text-[10px]"></i>
                        <span>Saving...</span>
                    @elseif ($saveStatus === 'error')
                        <i class="fa-solid fa-triangle-exclamation text-[10px]"></i>
                        <span>Save Error</span>
                    @else
                        <i class="fa-solid fa-check text-[10px]"></i>
                        <span>{{ $saveNotification ?: 'All changes saved' }}</span>
                    @endif
                </div>

                {{-- Distraction-free focus toggle --}}
                <x-atoms.button type="button" wire:click="toggleDistractionFree" variant="secondary" icon="fa-expand">
                    Focus
                </x-atoms.button>

                <a href="{{ route('novels.show', $novel) }}" class="secondary-button px-3 py-2 text-xs">
                    <i class="fa-solid fa-eye text-xs"></i> Overview
                </a>
            </div>
        </header>

        {{-- MANUSKRIPT-INSPIRED WORKSPACE TABS --}}
        <div class="surface-card flex scrollbar-none gap-1 overflow-x-auto p-1.5">
            @php
                $tabs = [
                    ['id' => 'editor', 'label' => 'Editor (Redaction)', 'icon' => 'fa-feather-pointed'],
                    ['id' => 'corkboard', 'label' => 'Corkboard / Cards', 'icon' => 'fa-table-cells-large'],
                    ['id' => 'outline', 'label' => 'Outline', 'icon' => 'fa-list-tree'],
                    ['id' => 'premise', 'label' => 'Premise & Synopsis', 'icon' => 'fa-lightbulb'],
                    ['id' => 'characters', 'label' => 'Characters', 'icon' => 'fa-users'],
                    ['id' => 'storylines', 'label' => 'Plots & Storylines', 'icon' => 'fa-diagram-project'],
                    ['id' => 'matrix', 'label' => 'Progression Matrix', 'icon' => 'fa-table-cells'],
                    ['id' => 'timeline', 'label' => 'Timeline & Chronology', 'icon' => 'fa-clock-rotate-left'],
                    ['id' => 'world', 'label' => 'World & Settings', 'icon' => 'fa-earth-americas'],
                    ['id' => 'infos', 'label' => 'Metadata & Goals', 'icon' => 'fa-book-open'],
                    ['id' => 'export', 'label' => 'Import / Export', 'icon' => 'fa-file-export'],
                ];
            @endphp

            @foreach ($tabs as $tab)
                <button
                    type="button"
                    wire:click="setTab('{{ $tab['id'] }}')"
                    aria-pressed="{{ $activeTab === $tab['id'] ? 'true' : 'false' }}"
                    class="flex items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-bold whitespace-nowrap transition-all duration-150 {{ $activeTab === $tab['id'] ? 'bg-teal-700 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-200' }}"
                >
                    <i class="fa-solid {{ $tab['icon'] }} text-xs"></i>
                    <span>{{ $tab['label'] }}</span>
                </button>
            @endforeach
        </div>
    @endif

    {{-- TAB 1: MANUSCRIPT EDITOR (REDACTION) --}}
    @if ($activeTab === 'editor')
        @if (!$distractionFree)
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="text-xs font-semibold text-slate-500">Writing workspace panels</p>
                <div class="flex flex-wrap gap-2">
                    <button
                        type="button"
                        @click="leftSidebarOpen = ! leftSidebarOpen"
                        :aria-expanded="leftSidebarOpen"
                        aria-controls="structure-panel"
                        aria-label="Toggle structure panel"
                        class="secondary-button px-3 py-2 text-xs"
                    >
                        <i class="fa-solid fa-folder-tree" aria-hidden="true"></i>
                        Structure
                    </button>
                    <button
                        type="button"
                        @click="rightInspectorOpen = ! rightInspectorOpen"
                        :aria-expanded="rightInspectorOpen"
                        aria-controls="scene-inspector-panel"
                        aria-label="Toggle scene inspector panel"
                        class="secondary-button px-3 py-2 text-xs"
                    >
                        <i class="fa-solid fa-sliders" aria-hidden="true"></i>
                        Inspector
                    </button>
                </div>
            </div>
        @endif

        <div
            class="{{ $distractionFree ? 'grid' : 'workspace-editor-grid grid' }} gap-4 sm:gap-6"
            :data-left-sidebar-open="leftSidebarOpen ? 'true' : 'false'"
            :data-right-inspector-open="rightInspectorOpen ? 'true' : 'false'"
        >
            {{-- LEFT TREE STRUCTURE --}}
            @if (!$distractionFree)
                <aside
                    id="structure-panel"
                    x-show="leftSidebarOpen"
                    x-cloak
                    class="surface-card space-y-4 self-start p-4"
                >
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-folder-tree text-xs text-teal-600"></i>
                            <h2 class="font-display text-base font-bold text-slate-900 dark:text-slate-100">
                                Structure
                            </h2>
                        </div>
                        <button
                            type="button"
                            wire:click="$set('showNewChapterModal', true)"
                            class="rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 text-xs font-bold text-slate-700 transition hover:bg-teal-50 hover:text-teal-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                        >
                            + Chapter
                        </button>
                    </div>

                    <div class="max-h-[72vh] space-y-2.5 overflow-y-auto pr-1">
                        @forelse ($chapters as $chapter)
                            <div class="rounded-xl border {{ $selectedChapterId === $chapter->id && !$selectedSceneId ? 'border-teal-500 bg-teal-50/50 dark:bg-teal-950/40' : 'border-slate-200/90 bg-slate-50/70 dark:border-slate-800 dark:bg-slate-900/60' }} p-2.5 transition">
                                <div class="flex items-center justify-between gap-1.5">
                                    <button
                                        type="button"
                                        wire:click="selectChapter({{ $chapter->id }})"
                                        class="flex flex-1 items-center gap-2 truncate text-left text-xs font-bold hover:text-teal-600"
                                    >
                                        <i class="fa-regular fa-folder text-teal-600"></i>
                                        <span class="truncate">{{ $chapter->title }}</span>
                                    </button>

                                    <div class="flex shrink-0 items-center gap-1">
                                        <button
                                            type="button"
                                            wire:click="moveChapter({{ $chapter->id }}, 'up')"
                                            title="Move chapter up"
                                            class="flex h-6 w-5 items-center justify-center rounded text-slate-400 hover:bg-slate-200 hover:text-slate-700 dark:hover:bg-slate-800"
                                        >
                                            <i class="fa-solid fa-chevron-up text-[9px]"></i>
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="moveChapter({{ $chapter->id }}, 'down')"
                                            title="Move chapter down"
                                            class="flex h-6 w-5 items-center justify-center rounded text-slate-400 hover:bg-slate-200 hover:text-slate-700 dark:hover:bg-slate-800"
                                        >
                                            <i class="fa-solid fa-chevron-down text-[9px]"></i>
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="editChapter({{ $chapter->id }})"
                                            title="Rename chapter"
                                            class="flex h-6 w-6 items-center justify-center rounded text-slate-400 hover:bg-slate-200 hover:text-slate-700 dark:hover:bg-slate-800"
                                        >
                                            <i class="fa-solid fa-pen text-[9px]"></i>
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="createScene({{ $chapter->id }})"
                                            title="Add scene"
                                            class="flex h-6 w-6 items-center justify-center rounded text-slate-400 hover:bg-slate-200 hover:text-teal-700 dark:hover:bg-slate-800"
                                        >
                                            <i class="fa-solid fa-plus text-[10px]"></i>
                                        </button>
                                    </div>
                                </div>

                                {{-- Chapter scenes list --}}
                                @if ($chapter->scenes->isNotEmpty())
                                    <div class="mt-2 space-y-1 border-l-2 border-slate-200 pl-2.5 dark:border-slate-700">
                                        @foreach ($chapter->scenes as $scene)
                                            <div class="group flex items-center justify-between gap-1 px-2 py-1.5 rounded-lg text-xs transition {{ $selectedSceneId === $scene->id ? 'bg-teal-700 text-white font-bold' : 'hover:bg-slate-200/70 text-slate-700 dark:text-slate-300 dark:hover:bg-slate-800' }}">
                                                <button
                                                    type="button"
                                                    wire:click="selectScene({{ $scene->id }})"
                                                    class="flex flex-1 items-center gap-1.5 truncate text-left"
                                                >
                                                    @if ($scene->storylines->first())
                                                        <span
                                                            class="inline-block h-2 w-2 shrink-0 rounded-full"
                                                            style="background-color: {{ $scene->storylines->first()->color }}"
                                                        ></span>
                                                    @else
                                                        <i class="fa-regular fa-file-lines text-[10px] opacity-70"></i>
                                                    @endif
                                                    <span class="truncate">{{ $scene->title }}</span>
                                                </button>

                                                <div class="flex shrink-0 items-center gap-1">
                                                    <span class="mr-0.5 text-[10px] opacity-75">{{ $scene->word_count ?: $this->calculateWordCount($scene->content ?? '') }}w</span>
                                                    {{-- Move up / down --}}
                                                    <button
                                                        type="button"
                                                        wire:click.stop="moveScene({{ $scene->id }}, 'up')"
                                                        class="p-0.5 text-[9px] opacity-0 group-hover:opacity-100 hover:text-teal-400"
                                                        title="Move scene up"
                                                    >
                                                        <i class="fa-solid fa-chevron-up"></i>
                                                    </button>
                                                    <button
                                                        type="button"
                                                        wire:click.stop="moveScene({{ $scene->id }}, 'down')"
                                                        class="p-0.5 text-[9px] opacity-0 group-hover:opacity-100 hover:text-teal-400"
                                                        title="Move scene down"
                                                    >
                                                        <i class="fa-solid fa-chevron-down"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @empty
                            <x-molecules.empty-state
                                title="No chapters yet"
                                description="Start by creating your novel's first chapter or act."
                                icon="fa-book-bookmark"
                                class="p-6"
                            />
                        @endforelse
                    </div>
                </aside>
            @endif

            {{-- CENTER WRITING SURFACE --}}
            <section class="space-y-4">
                <div class="surface-card p-5 sm:p-7">
                    @if ($distractionFree)
                        <div class="mb-4 flex items-center justify-between border-b border-slate-200 pb-3 dark:border-slate-800">
                            <x-atoms.button
                                type="button"
                                wire:click="toggleDistractionFree"
                                variant="secondary"
                                icon="fa-compress"
                            >
                                Exit Focus
                            </x-atoms.button>
                            <span class="text-xs text-slate-400">
                                Words:
                                <strong class="text-slate-800 dark:text-slate-200">{{ $currentSceneWordCount }}</strong>
                            </span>
                        </div>
                    @endif

                    {{-- Title row & actions --}}
                    <div class="mb-5 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                        <div class="min-w-0 flex-1">
                            <input
                                type="text"
                                wire:model.live.debounce.500ms="editorTitle"
                                placeholder="Scene or Chapter Title..."
                                class="font-display w-full border-0 bg-transparent p-0 text-2xl font-bold text-slate-900 placeholder:text-slate-300 focus:ring-0 sm:text-3xl dark:text-slate-100 dark:placeholder:text-slate-600"
                            />
                            @error('editorTitle')
                                <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex shrink-0 items-center gap-2">
                            <x-atoms.badge :variant="$editorStatus" size="sm"> {{ $editorStatus }} </x-atoms.badge>

                            <x-atoms.button
                                type="button"
                                wire:click="saveEditor"
                                variant="primary"
                                icon="fa-floppy-disk"
                            >
                                Save
                            </x-atoms.button>
                        </div>
                    </div>

                    {{-- Writing Surface Textarea with reliable debounced auto-save --}}
                    <div class="relative">
                        <textarea
                            wire:model.live.debounce.800ms="editorContent"
                            rows="22"
                            placeholder="Begin writing your narrative here..."
                            class="w-full resize-y rounded-2xl border-0 bg-white/95 p-5 font-serif text-base leading-relaxed text-slate-800 shadow-inner ring-1 ring-slate-200/80 focus:ring-2 focus:ring-teal-700 focus:outline-none sm:p-7 sm:text-lg dark:bg-slate-900/95 dark:text-slate-100 dark:ring-slate-800"
                        ></textarea>
                    </div>

                    {{-- Metrics and word goal footer --}}
                    <div class="mt-4 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-400">
                        <div class="flex items-center gap-3">
                            <span
                                >Scene Words:
                                <strong
                                    class="text-slate-700 dark:text-slate-200"
                                    >{{ $currentSceneWordCount }}</strong
                                ></span>
                            <span>Chars: {{ $currentSceneCharCount }}</span>
                            @if ($editorTargetWords)
                                <span>Target: {{ $editorTargetWords }} words ({{ min(100, round(($currentSceneWordCount / max(1, $editorTargetWords)) * 100)) }}%)</span>
                            @endif
                        </div>
                        <span class="flex items-center gap-1.5 text-teal-600 dark:text-teal-400">
                            <i class="fa-solid fa-bolt text-[11px]"></i> Live persistence active
                        </span>
                    </div>
                </div>
            </section>

            {{-- RIGHT CONTEXTUAL INSPECTOR --}}
            @if (!$distractionFree)
                <aside id="scene-inspector-panel" x-show="rightInspectorOpen" x-cloak class="space-y-4 self-start">
                    <div class="surface-card space-y-4 p-4">
                        <div class="flex items-center gap-2 border-b border-slate-200/80 pb-3 dark:border-slate-800">
                            <i class="fa-solid fa-sliders text-xs text-teal-600"></i>
                            <h2 class="font-display text-base font-bold text-slate-900 dark:text-slate-100">
                                Scene Inspector
                            </h2>
                        </div>

                        {{-- Status & Importance --}}
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <x-atoms.label class="mb-1 text-[11px] font-bold tracking-wider text-slate-400 uppercase">
                                    Status</x-atoms.label>
                                <select wire:model.live="editorStatus" class="field-input py-2 text-xs">
                                    <option value="idea">Idea</option>
                                    <option value="outline">Outline</option>
                                    <option value="draft">Draft</option>
                                    <option value="revised">Revised</option>
                                    <option value="finished">Finished</option>
                                </select>
                            </div>
                            <div>
                                <x-atoms.label class="mb-1 text-[11px] font-bold tracking-wider text-slate-400 uppercase">
                                    Importance</x-atoms.label>
                                <select wire:model.live="editorImportance" class="field-input py-2 text-xs">
                                    <option value="1">1 - Minor</option>
                                    <option value="2">2 - Supporting</option>
                                    <option value="3">3 - Standard</option>
                                    <option value="4">4 - Crucial</option>
                                    <option value="5">5 - Climax</option>
                                </select>
                            </div>
                        </div>

                        {{-- POV Character --}}
                        <div>
                            <x-atoms.label class="mb-1 text-[11px] font-bold tracking-wider text-slate-400 uppercase">
                                POV Character</x-atoms.label>
                            <select wire:model.live="editorPovCharacterId" class="field-input py-2 text-xs">
                                <option value="">No POV Assigned</option>
                                @foreach ($characters as $char)
                                    <option value="{{ $char->id }}">{{ $char->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Setting / Location --}}
                        <div>
                            <x-atoms.label class="mb-1 text-[11px] font-bold tracking-wider text-slate-400 uppercase">
                                Setting / Location</x-atoms.label>
                            <select wire:model.live="editorSettingId" class="field-input py-2 text-xs">
                                <option value="">No Location Assigned</option>
                                @foreach ($settings as $st)
                                    <option value="{{ $st->id }}">{{ $st->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Historical / Timeline Event --}}
                        <div>
                            <x-atoms.label class="mb-1 text-[11px] font-bold tracking-wider text-slate-400 uppercase">
                                Linked Timeline Event</x-atoms.label>
                            <select wire:model.live="editorEventId" class="field-input py-2 text-xs">
                                <option value="">No Event Linked</option>
                                @foreach ($franchiseEvents as $evt)
                                    <option value="{{ $evt->id }}">{{ $evt->title }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Target Words --}}
                        <div>
                            <x-atoms.label class="mb-1 text-[11px] font-bold tracking-wider text-slate-400 uppercase">
                                Target Word Count</x-atoms.label>
                            <input
                                type="number"
                                wire:model.live.debounce.500ms="editorTargetWords"
                                placeholder="e.g. 1500"
                                class="field-input py-2 text-xs"
                            />
                        </div>

                        {{-- Storylines Assignment --}}
                        <div>
                            <x-atoms.label class="mb-1 text-[11px] font-bold tracking-wider text-slate-400 uppercase">
                                Storylines & Plots</x-atoms.label>
                            <div class="max-h-36 space-y-1.5 overflow-y-auto pr-1">
                                @forelse ($storylines as $sl)
                                    <label class="flex cursor-pointer items-center gap-2 text-xs text-slate-700 dark:text-slate-300">
                                        <input
                                            type="checkbox"
                                            wire:model.live="editorStorylineIds"
                                            value="{{ $sl->id }}"
                                            class="rounded text-teal-600 focus:ring-teal-500"
                                        />
                                        <span
                                            class="h-2.5 w-2.5 shrink-0 rounded-full"
                                            style="background-color: {{ $sl->color }}"
                                        ></span>
                                        <span class="truncate">{{ $sl->title }}</span>
                                    </label>
                                @empty
                                    <span class="text-xs text-slate-400">No storylines yet.</span>
                                @endforelse
                            </div>
                        </div>

                        {{-- Scene Summary --}}
                        <div>
                            <x-atoms.label class="mb-1 text-[11px] font-bold tracking-wider text-slate-400 uppercase">
                                Summary / Logline</x-atoms.label>
                            <textarea
                                wire:model.live.debounce.500ms="editorSummary"
                                rows="3"
                                placeholder="What happens in this scene..."
                                class="field-input text-xs"
                            ></textarea>
                        </div>

                        {{-- Scene Notes --}}
                        <div>
                            <x-atoms.label class="mb-1 text-[11px] font-bold tracking-wider text-slate-400 uppercase">
                                Notes & Reminders</x-atoms.label>
                            <textarea
                                wire:model.live.debounce.500ms="editorNotes"
                                rows="3"
                                placeholder="Continuity reminders, revisions..."
                                class="field-input text-xs"
                            ></textarea>
                        </div>

                        {{-- Delete button --}}
                        @if ($selectedSceneId)
                            <div class="border-t border-slate-200 pt-2 dark:border-slate-800">
                                <button
                                    type="button"
                                    wire:click="deleteSelectedScene({{ $selectedSceneId }})"
                                    wire:confirm="Are you sure you want to delete this scene?"
                                    class="text-xs font-semibold text-rose-600 transition hover:text-rose-800"
                                >
                                    <i class="fa-regular fa-trash-can mr-1"></i> Delete this scene
                                </button>
                            </div>
                        @elseif ($selectedChapterId)
                            <div class="border-t border-slate-200 pt-2 dark:border-slate-800">
                                <button
                                    type="button"
                                    wire:click="deleteSelectedChapter({{ $selectedChapterId }})"
                                    wire:confirm="Delete this chapter and all associated scenes?"
                                    class="text-xs font-semibold text-rose-600 transition hover:text-rose-800"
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

    {{-- TAB 2: CORKBOARD / INDEX CARDS VIEW --}}
    @if ($activeTab === 'corkboard')
        <div class="space-y-6">
            {{-- Toolbar: Filters, Search & Actions --}}
            <div class="surface-panel flex flex-col gap-4 p-4 md:flex-row md:items-center md:justify-between">
                <div>
                    <h2 class="font-display text-2xl font-bold">Corkboard / Index Cards</h2>
                    <p class="text-xs text-slate-500">
                        Visual index cards for rapid scene drafting, plot planning, and reordering.
                    </p>
                </div>

                {{-- Filters & Search Controls --}}
                <div class="flex flex-wrap items-center gap-2.5">
                    {{-- Search Input --}}
                    <div class="relative w-44 sm:w-56">
                        <i class="fa-solid fa-magnifying-glass absolute top-2.5 left-3 text-xs text-slate-400"></i>
                        <input
                            type="search"
                            wire:model.live.debounce.300ms="outlineSearch"
                            placeholder="Search cards..."
                            class="w-full rounded-xl border border-slate-200 bg-white/80 py-1.5 pr-3 pl-8 text-xs text-slate-800 placeholder:text-slate-400 focus:border-teal-600 focus:outline-none dark:border-slate-800 dark:bg-slate-900/80 dark:text-slate-100"
                        />
                    </div>

                    {{-- Chapter Filter --}}
                    <select wire:model.live="filterChapterId" class="field-input w-auto px-2.5 py-1.5 text-xs">
                        <option value="">All Chapters</option>
                        @foreach ($allChapters as $ch)
                            <option value="{{ $ch->id }}">{{ $ch->title }}</option>
                        @endforeach
                    </select>

                    {{-- Status Filter --}}
                    <select wire:model.live="filterStatus" class="field-input w-auto px-2.5 py-1.5 text-xs">
                        <option value="all">All Statuses</option>
                        <option value="idea">Idea</option>
                        <option value="outline">Outline</option>
                        <option value="draft">Draft</option>
                        <option value="revised">Revised</option>
                        <option value="finished">Finished</option>
                    </select>

                    {{-- Storyline Filter --}}
                    @if ($storylines->isNotEmpty())
                        <select wire:model.live="filterStorylineId" class="field-input w-auto px-2.5 py-1.5 text-xs">
                            <option value="">All Storylines</option>
                            @foreach ($storylines as $sl)
                                <option value="{{ $sl->id }}">{{ $sl->title }}</option>
                            @endforeach
                        </select>
                    @endif

                    <x-atoms.button
                        type="button"
                        wire:click="$set('showNewChapterModal', true)"
                        variant="primary"
                        icon="fa-plus"
                    >
                        New Chapter
                    </x-atoms.button>
                </div>
            </div>

            {{-- Chapters & Cards Grid --}}
            @forelse ($chapters as $chapter)
                <div
                    class="surface-card space-y-4 p-5"
                    @dragover.prevent
                    @drop.prevent="
                         if (draggedSceneId) {
                             $wire.moveSceneToChapter(draggedSceneId, {{ $chapter->id }});
                             draggedSceneId = null;
                         }
                     "
                >
                    <div class="flex items-center justify-between border-b border-slate-200 pb-3 dark:border-slate-800">
                        <div class="flex items-center gap-3">
                            <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-teal-100 text-xs font-bold text-teal-800 dark:bg-teal-950 dark:text-teal-300">
                                {{ $loop->iteration }}
                            </span>
                            <h3 class="font-display text-lg font-bold">{{ $chapter->title }}</h3>
                            <span class="text-xs text-slate-400">({{ $chapter->scenes->count() }} scenes)</span>
                        </div>

                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                wire:click="moveChapter({{ $chapter->id }}, 'up')"
                                title="Move chapter up"
                                class="flex h-7 w-7 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-slate-500 hover:bg-slate-100 dark:border-slate-800 dark:bg-slate-800"
                            >
                                <i class="fa-solid fa-arrow-up text-xs"></i>
                            </button>
                            <button
                                type="button"
                                wire:click="moveChapter({{ $chapter->id }}, 'down')"
                                title="Move chapter down"
                                class="flex h-7 w-7 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-slate-500 hover:bg-slate-100 dark:border-slate-800 dark:bg-slate-800"
                            >
                                <i class="fa-solid fa-arrow-down text-xs"></i>
                            </button>
                            <x-atoms.button
                                type="button"
                                wire:click="createScene({{ $chapter->id }})"
                                variant="secondary"
                                icon="fa-plus"
                            >
                                Add Card
                            </x-atoms.button>
                        </div>
                    </div>

                    {{-- Cards Grid with Drag and Drop Support --}}
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                        @forelse ($chapter->scenes as $scene)
                            <div
                                draggable="true"
                                @dragstart="draggedSceneId = {{ $scene->id }}"
                                @dragend="draggedSceneId = null"
                                class="group relative flex min-h-[220px] flex-col justify-between rounded-xl border border-amber-200/90 bg-amber-50/50 p-4 shadow-xs transition hover:-translate-y-1 hover:shadow-md dark:border-amber-900/40 dark:bg-slate-900/80"
                            >
                                <div>
                                    {{-- Drag handle & badges --}}
                                    <div class="mb-2 flex items-center justify-between gap-2">
                                        <div class="flex min-w-0 items-center gap-2">
                                            <span
                                                class="cursor-grab text-slate-300 transition group-hover:text-amber-500 active:cursor-grabbing"
                                                title="Drag to reorder"
                                            >
                                                <i class="fa-solid fa-grip-vertical text-xs"></i>
                                            </span>
                                            <h4 class="truncate text-sm font-bold text-slate-800 dark:text-slate-100">
                                                {{ $scene->title }}
                                            </h4>
                                        </div>
                                        <x-atoms.badge :variant="$scene->status" size="sm">
                                            {{ $scene->status }}
                                        </x-atoms.badge>
                                    </div>

                                    {{-- Storylines badges if assigned --}}
                                    @if ($scene->storylines->isNotEmpty())
                                        <div class="mb-2 flex flex-wrap gap-1">
                                            @foreach ($scene->storylines as $sl)
                                                <span
                                                    class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[9px] font-bold text-white"
                                                    style="background-color: {{ $sl->color }}"
                                                >
                                                    {{ $sl->title }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif

                                    {{-- Summary --}}
                                    <p class="line-clamp-4 font-serif text-xs leading-relaxed text-slate-600 dark:text-slate-300">
                                        {{ $scene->summary ?: 'No summary written yet. Click Edit Card to add notes.' }}
                                    </p>
                                </div>

                                {{-- Card Footer & Quick Actions --}}
                                <div class="mt-4 space-y-2 border-t border-amber-200/70 pt-3 dark:border-slate-800">
                                    <div class="flex items-center justify-between text-[11px] text-slate-500">
                                        <span class="truncate">POV: {{ $scene->povCharacter?->name ?? 'None' }}</span>
                                        <span class="shrink-0 font-medium">{{ $scene->word_count ?: $this->calculateWordCount($scene->content ?? '') }}w</span>
                                    </div>

                                    <div class="flex items-center justify-between gap-1 pt-1">
                                        <div class="flex items-center gap-1">
                                            <button
                                                type="button"
                                                wire:click="moveScene({{ $scene->id }}, 'up')"
                                                title="Move left/up"
                                                class="flex h-6 w-6 items-center justify-center rounded bg-amber-100/70 text-[10px] text-slate-600 hover:bg-amber-200 dark:bg-slate-800 dark:text-slate-300"
                                            >
                                                <i class="fa-solid fa-arrow-left"></i>
                                            </button>
                                            <button
                                                type="button"
                                                wire:click="moveScene({{ $scene->id }}, 'down')"
                                                title="Move right/down"
                                                class="flex h-6 w-6 items-center justify-center rounded bg-amber-100/70 text-[10px] text-slate-600 hover:bg-amber-200 dark:bg-slate-800 dark:text-slate-300"
                                            >
                                                <i class="fa-solid fa-arrow-right"></i>
                                            </button>
                                        </div>

                                        <div class="flex items-center gap-1">
                                            <button
                                                type="button"
                                                wire:click="openQuickEditCard({{ $scene->id }})"
                                                class="px-1.5 py-0.5 text-xs font-bold text-slate-600 hover:text-slate-900 hover:underline dark:text-slate-300"
                                            >
                                                <i class="fa-solid fa-pen-to-square mr-1"></i> Edit
                                            </button>
                                            <button
                                                type="button"
                                                wire:click="selectScene({{ $scene->id }}); setTab('editor');"
                                                class="px-1.5 py-0.5 text-xs font-bold text-teal-700 hover:text-teal-900 hover:underline dark:text-teal-400"
                                            >
                                                <i class="fa-solid fa-feather-pointed mr-1"></i> Write
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="col-span-full rounded-xl border-2 border-dashed border-slate-200 py-8 text-center dark:border-slate-800">
                                <p class="text-xs text-slate-400">No scenes matching the current filter.</p>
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
            @empty
                <x-molecules.empty-state
                    title="No chapters found"
                    description="Clear search or create a new chapter to begin organizing index cards."
                    icon="fa-table-cells-large"
                />
            @endforelse
        </div>
    @endif

    {{-- TAB 3: HIERARCHICAL OUTLINE VIEW --}}
    @if ($activeTab === 'outline')
        <div class="surface-card space-y-6 p-5 sm:p-6">
            {{-- Outline Toolbar --}}
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h2 class="font-display text-2xl font-bold">Manuscript Outline</h2>
                    <p class="text-xs text-slate-500">
                        Complete story structure table with status, word counts, POV tracking, and hierarchy ordering.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    {{-- Search Input --}}
                    <div class="relative w-44 sm:w-56">
                        <i class="fa-solid fa-magnifying-glass absolute top-2.5 left-3 text-xs text-slate-400"></i>
                        <input
                            type="search"
                            wire:model.live.debounce.300ms="outlineSearch"
                            placeholder="Filter outline..."
                            class="w-full rounded-xl border border-slate-200 bg-white/80 py-1.5 pr-3 pl-8 text-xs text-slate-800 placeholder:text-slate-400 focus:border-teal-600 focus:outline-none dark:border-slate-800 dark:bg-slate-900/80 dark:text-slate-100"
                        />
                    </div>

                    <x-atoms.button
                        type="button"
                        wire:click="$set('showNewChapterModal', true)"
                        variant="primary"
                        icon="fa-plus"
                    >
                        New Chapter
                    </x-atoms.button>
                </div>
            </div>

            <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 tracking-wider text-slate-500 uppercase dark:bg-slate-800/60">
                        <tr>
                            <th class="w-8 p-3">#</th>
                            <th class="p-3">Title / Summary</th>
                            <th class="p-3">Status</th>
                            <th class="p-3">POV Character</th>
                            <th class="p-3">Location</th>
                            <th class="p-3">Storylines</th>
                            <th class="p-3">Words</th>
                            <th class="p-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 font-sans dark:divide-slate-800">
                        @forelse ($chapters as $chapter)
                            {{-- Chapter Header Row --}}
                            <tr class="bg-slate-100/80 font-bold dark:bg-slate-900">
                                <td class="p-3 text-slate-400">
                                    <button
                                        type="button"
                                        @click="toggleChapter({{ $chapter->id }})"
                                        class="text-slate-500 hover:text-teal-600"
                                    >
                                        <i
                                            class="fa-solid text-[10px]"
                                            :class="collapsedChapters[{{ $chapter->id }}] ? 'fa-chevron-right' : 'fa-chevron-down'"
                                        ></i>
                                    </button>
                                </td>
                                <td class="flex items-center gap-2 p-3">
                                    <i class="fa-regular fa-folder-open text-teal-600"></i>
                                    <span>{{ $chapter->title }}</span>
                                    <span class="text-[10px] font-normal text-slate-400">({{ $chapter->scenes->count() }} scenes)</span>
                                </td>
                                <td class="p-3">
                                    <x-atoms.badge :variant="$chapter->status" size="sm">
                                        {{ $chapter->status }}</x-atoms.badge>
                                </td>
                                <td class="p-3 text-slate-400">—</td>
                                <td class="p-3 text-slate-400">—</td>
                                <td class="p-3 text-slate-400">—</td>
                                <td class="p-3">
                                    {{ $chapter->scenes->sum(fn ($s) => $s->word_count ?: $this->calculateWordCount($s->content ?? '')) }}w
                                </td>
                                <td class="space-x-2 p-3 text-right">
                                    <button
                                        type="button"
                                        wire:click="moveChapter({{ $chapter->id }}, 'up')"
                                        title="Move up"
                                        class="text-slate-400 hover:text-slate-700"
                                    >
                                        <i class="fa-solid fa-arrow-up text-[10px]"></i>
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="moveChapter({{ $chapter->id }}, 'down')"
                                        title="Move down"
                                        class="text-slate-400 hover:text-slate-700"
                                    >
                                        <i class="fa-solid fa-arrow-down text-[10px]"></i>
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="editChapter({{ $chapter->id }})"
                                        class="text-slate-600 hover:underline"
                                    >
                                        Rename
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="createScene({{ $chapter->id }})"
                                        class="font-semibold text-teal-600 hover:underline"
                                    >
                                        + Scene
                                    </button>
                                </td>
                            </tr>

                            {{-- Scene Rows --}}
                            @foreach ($chapter->scenes as $scene)
                                <tr
                                    x-show="! collapsedChapters[{{ $chapter->id }}]"
                                    class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40"
                                >
                                    <td class="p-3 pl-4 text-slate-400">
                                        <span class="text-[10px]">{{ $loop->iteration }}</span>
                                    </td>
                                    <td class="p-3 pl-8">
                                        <div class="flex items-center gap-2">
                                            @if ($scene->storylines->first())
                                                <span
                                                    class="h-2 w-2 shrink-0 rounded-full"
                                                    style="background-color: {{ $scene->storylines->first()->color }}"
                                                ></span>
                                            @else
                                                <i class="fa-regular fa-file text-slate-400"></i>
                                            @endif
                                            <button
                                                type="button"
                                                wire:click="selectScene({{ $scene->id }}); setTab('editor');"
                                                class="truncate font-medium hover:text-teal-600"
                                            >
                                                {{ $scene->title }}
                                            </button>
                                        </div>
                                        @if ($scene->summary)
                                            <p class="mt-0.5 line-clamp-1 pl-4 text-[11px] text-slate-500">
                                                {{ $scene->summary }}
                                            </p>
                                        @endif
                                    </td>
                                    <td class="p-3">
                                        <x-atoms.badge :variant="$scene->status" size="sm">
                                            {{ $scene->status }}
                                        </x-atoms.badge>
                                    </td>
                                    <td class="p-3">{{ $scene->povCharacter?->name ?? '—' }}</td>
                                    <td class="p-3">{{ $scene->setting?->name ?? '—' }}</td>
                                    <td class="p-3">
                                        @foreach ($scene->storylines as $sl)
                                            <span
                                                class="mr-1 inline-block h-2.5 w-2.5 rounded-full"
                                                style="background-color: {{ $sl->color }}"
                                                title="{{ $sl->title }}"
                                            ></span>
                                        @endforeach
                                    </td>
                                    <td class="p-3">
                                        {{ $scene->word_count ?: $this->calculateWordCount($scene->content ?? '') }}w
                                    </td>
                                    <td class="space-x-2 p-3 text-right">
                                        <button
                                            type="button"
                                            wire:click="moveScene({{ $scene->id }}, 'up')"
                                            title="Move up"
                                            class="text-slate-400 hover:text-slate-700"
                                        >
                                            <i class="fa-solid fa-arrow-up text-[10px]"></i>
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="moveScene({{ $scene->id }}, 'down')"
                                            title="Move down"
                                            class="text-slate-400 hover:text-slate-700"
                                        >
                                            <i class="fa-solid fa-arrow-down text-[10px]"></i>
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="openQuickEditCard({{ $scene->id }})"
                                            class="text-slate-600 hover:underline"
                                        >
                                            Edit
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="selectScene({{ $scene->id }}); setTab('editor');"
                                            class="font-bold text-teal-600 hover:underline"
                                        >
                                            Write
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        @empty
                            <tr>
                                <td colspan="8" class="p-6 text-center text-slate-400">
                                    No outline records match your current filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- TAB 4: PREMISE & STORY DEVELOPMENT --}}
    @if ($activeTab === 'premise')
        <div class="mx-auto max-w-5xl space-y-6">
            {{-- Header & Controls --}}
            <div class="surface-card p-5 sm:p-6">
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-teal-100 text-teal-700 dark:bg-teal-900/50 dark:text-teal-300">
                                <i class="fa-solid fa-lightbulb text-sm"></i>
                            </span>
                            <h2 class="font-display text-2xl font-bold">Premise & Story Development</h2>
                        </div>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                            Progressive narrative architecture inspired by the Snowflake Method. From a single spark to
                            an exhaustive story breakdown.
                        </p>
                    </div>

                    <div class="flex items-center gap-3">
                        <span
                            wire:loading
                            wire:target="autoSavePremise, savePremise, setPremiseStage"
                            class="inline-flex items-center gap-1.5 text-xs text-slate-400"
                        >
                            <i class="fa-solid fa-circle-notch fa-spin text-teal-500"></i>
                            <span>Saving...</span>
                        </span>
                        <x-atoms.button type="button" wire:click="savePremise" variant="primary" icon="fa-floppy-disk">
                            Save All Stages
                        </x-atoms.button>
                    </div>
                </div>

                {{-- Stage Stepper / Navigation Tabs --}}
                <div class="mt-6 border-t border-slate-200/80 pt-4 dark:border-slate-800">
                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            wire:click="setPremiseStage('1')"
                            class="group inline-flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-medium transition {{ $premiseStage === '1' ? 'bg-teal-600 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700' }}"
                        >
                            <span class="inline-flex h-5 w-5 items-center justify-center rounded-full text-[10px] font-bold {{ $premiseStage === '1' ? 'bg-white/25 text-white' : 'bg-slate-200 text-slate-700 dark:bg-slate-700 dark:text-slate-300' }}">1</span>
                            <span>Logline</span>
                            <span class="text-[10px] opacity-75">({{ $premiseWords['1'] }}w)</span>
                        </button>

                        <button
                            type="button"
                            wire:click="setPremiseStage('2')"
                            class="group inline-flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-medium transition {{ $premiseStage === '2' ? 'bg-teal-600 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700' }}"
                        >
                            <span class="inline-flex h-5 w-5 items-center justify-center rounded-full text-[10px] font-bold {{ $premiseStage === '2' ? 'bg-white/25 text-white' : 'bg-slate-200 text-slate-700 dark:bg-slate-700 dark:text-slate-300' }}">2</span>
                            <span>Story Summary</span>
                            <span class="text-[10px] opacity-75">({{ $premiseWords['2'] }}w)</span>
                        </button>

                        <button
                            type="button"
                            wire:click="setPremiseStage('3')"
                            class="group inline-flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-medium transition {{ $premiseStage === '3' ? 'bg-teal-600 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700' }}"
                        >
                            <span class="inline-flex h-5 w-5 items-center justify-center rounded-full text-[10px] font-bold {{ $premiseStage === '3' ? 'bg-white/25 text-white' : 'bg-slate-200 text-slate-700 dark:bg-slate-700 dark:text-slate-300' }}">3</span>
                            <span>1-Page Synopsis</span>
                            <span class="text-[10px] opacity-75">({{ $premiseWords['3'] }}w)</span>
                        </button>

                        <button
                            type="button"
                            wire:click="setPremiseStage('4')"
                            class="group inline-flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-medium transition {{ $premiseStage === '4' ? 'bg-teal-600 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700' }}"
                        >
                            <span class="inline-flex h-5 w-5 items-center justify-center rounded-full text-[10px] font-bold {{ $premiseStage === '4' ? 'bg-white/25 text-white' : 'bg-slate-200 text-slate-700 dark:bg-slate-700 dark:text-slate-300' }}">4</span>
                            <span>Full Story Breakdown</span>
                            <span class="text-[10px] opacity-75">({{ $premiseWords['4'] }}w)</span>
                        </button>

                        <button
                            type="button"
                            wire:click="setPremiseStage('all')"
                            class="group inline-flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-medium transition {{ $premiseStage === 'all' ? 'bg-teal-600 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700' }}"
                        >
                            <i class="fa-solid fa-layer-group text-xs"></i>
                            <span>All Stages</span>
                            <span class="text-[10px] opacity-75">({{ $premiseWords['total'] }}w total)</span>
                        </button>
                    </div>
                </div>
            </div>

            {{-- Main Content Grid: Active Stage vs Context / Cast Sidebar --}}
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                {{-- Left / Center: Active Stage Editor --}}
                <div class="space-y-6 lg:col-span-2">
                    {{-- STAGE 1: LOGLINE --}}
                    @if ($premiseStage === '1' || $premiseStage === 'all')
                        <div class="surface-card space-y-3 p-5 sm:p-6">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-teal-600 text-xs font-bold text-white">1</span>
                                    <h3 class="font-display text-base font-bold text-slate-900 dark:text-slate-100">
                                        Stage 1: Logline & One-Sentence Premise
                                    </h3>
                                </div>
                                <span class="text-xs font-medium text-slate-500">
                                    {{ $premiseWords['1'] }} words
                                    <span class="text-[10px] text-slate-400">(target: ~25-50)</span>
                                </span>
                            </div>

                            <div class="rounded-lg bg-teal-50/70 p-3 text-xs text-teal-900 dark:bg-teal-950/30 dark:text-teal-200">
                                <p class="font-medium"><i class="fa-solid fa-compass mr-1.5"></i>Formula:</p>
                                <p class="mt-0.5 text-slate-600 dark:text-slate-300">
                                    When <strong>[Protagonist]</strong> faces <strong>[Inciting Incident]</strong>, they
                                    must <strong>[Goal]</strong> or risk <strong>[Catastrophic Stakes]</strong>.
                                </p>
                            </div>

                            <div class="space-y-1">
                                <textarea
                                    wire:model.live.debounce.1000ms="premiseOneSentence"
                                    wire:blur="autoSavePremise"
                                    rows="3"
                                    placeholder="Write your sharp, single-sentence story hook here..."
                                    class="field-input text-sm leading-relaxed"
                                ></textarea>
                                @error('premiseOneSentence')
                                    <p class="text-xs text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    @endif

                    {{-- STAGE 2: ONE-PARAGRAPH SUMMARY --}}
                    @if ($premiseStage === '2' || $premiseStage === 'all')
                        <div class="surface-card space-y-3 p-5 sm:p-6">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-teal-600 text-xs font-bold text-white">2</span>
                                    <h3 class="font-display text-base font-bold text-slate-900 dark:text-slate-100">
                                        Stage 2: One-Paragraph Story Summary
                                    </h3>
                                </div>
                                <span class="text-xs font-medium text-slate-500">
                                    {{ $premiseWords['2'] }} words
                                    <span class="text-[10px] text-slate-400">(target: ~150-250)</span>
                                </span>
                            </div>

                            {{-- Pinned Stage 1 Reference (when in Stage 2 view) --}}
                            @if ($premiseStage === '2' && !empty($premiseOneSentence))
                                <div class="rounded-lg border border-slate-200/80 bg-slate-50/70 p-3 text-xs dark:border-slate-800 dark:bg-slate-900/60">
                                    <span class="font-bold text-teal-700 dark:text-teal-300"><i class="fa-solid fa-quote-left mr-1.5"></i>Stage 1 Foundation:</span>
                                    <p class="mt-1 text-slate-600 italic dark:text-slate-300">
                                        {{ $premiseOneSentence }}
                                    </p>
                                </div>
                            @endif

                            <div class="rounded-lg bg-teal-50/70 p-3 text-xs text-teal-900 dark:bg-teal-950/30 dark:text-teal-200">
                                <p class="font-medium">
                                    <i class="fa-solid fa-compass mr-1.5"></i>Structure (Five-Sentence Arc):
                                </p>
                                <p class="mt-0.5 text-slate-600 dark:text-slate-300">
                                    1. Story setup & world &bull; 2. First disaster / turning point &bull; 3. Midpoint
                                    crisis &bull; 4. Dark night of the soul &bull; 5. Climax and final resolution.
                                </p>
                            </div>

                            <div class="space-y-1">
                                <textarea
                                    wire:model.live.debounce.1000ms="premiseOneParagraph"
                                    wire:blur="autoSavePremise"
                                    rows="6"
                                    placeholder="Expand your premise into a five-sentence narrative arc..."
                                    class="field-input text-sm leading-relaxed"
                                ></textarea>
                                @error('premiseOneParagraph')
                                    <p class="text-xs text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    @endif

                    {{-- STAGE 3: ONE-PAGE SYNOPSIS --}}
                    @if ($premiseStage === '3' || $premiseStage === 'all')
                        <div class="surface-card space-y-3 p-5 sm:p-6">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-teal-600 text-xs font-bold text-white">3</span>
                                    <h3 class="font-display text-base font-bold text-slate-900 dark:text-slate-100">
                                        Stage 3: One-Page Narrative Synopsis
                                    </h3>
                                </div>
                                <span class="text-xs font-medium text-slate-500">
                                    {{ $premiseWords['3'] }} words
                                    <span class="text-[10px] text-slate-400">(target: ~500-1000)</span>
                                </span>
                            </div>

                            {{-- Pinned References when in Stage 3 view --}}
                            @if ($premiseStage === '3')
                                <div class="space-y-2">
                                    @if (!empty($premiseOneSentence))
                                        <div class="rounded-lg border border-slate-200/80 bg-slate-50/70 p-3 text-xs dark:border-slate-800 dark:bg-slate-900/60">
                                            <span class="font-bold text-teal-700 dark:text-teal-300"><i class="fa-solid fa-quote-left mr-1.5"></i>Logline:</span>
                                            <p class="mt-0.5 text-slate-600 italic dark:text-slate-300">
                                                {{ $premiseOneSentence }}
                                            </p>
                                        </div>
                                    @endif
                                    @if (!empty($premiseOneParagraph))
                                        <div class="rounded-lg border border-slate-200/80 bg-slate-50/70 p-3 text-xs dark:border-slate-800 dark:bg-slate-900/60">
                                            <span class="font-bold text-teal-700 dark:text-teal-300"><i class="fa-solid fa-align-left mr-1.5"></i>Summary:</span>
                                            <p class="mt-0.5 line-clamp-3 text-slate-600 dark:text-slate-300">
                                                {{ $premiseOneParagraph }}
                                            </p>
                                        </div>
                                    @endif
                                </div>
                            @endif

                            <div class="rounded-lg bg-teal-50/70 p-3 text-xs text-teal-900 dark:bg-teal-950/30 dark:text-teal-200">
                                <p class="font-medium"><i class="fa-solid fa-compass mr-1.5"></i>Guidance:</p>
                                <p class="mt-0.5 text-slate-600 dark:text-slate-300">
                                    Expand each sentence of your Stage 2 summary into a full narrative paragraph
                                    covering beginning, middle, ending, character decisions, major turning points, and
                                    thematic arcs.
                                </p>
                            </div>

                            <div class="space-y-1">
                                <textarea
                                    wire:model.live.debounce.1000ms="premiseOnePage"
                                    wire:blur="autoSavePremise"
                                    rows="10"
                                    placeholder="Write your complete one-page synopsis here..."
                                    class="field-input text-sm leading-relaxed"
                                ></textarea>
                                @error('premiseOnePage')
                                    <p class="text-xs text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    @endif

                    {{-- STAGE 4: FULL STORY BREAKDOWN --}}
                    @if ($premiseStage === '4' || $premiseStage === 'all')
                        <div class="surface-card space-y-3 p-5 sm:p-6">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-teal-600 text-xs font-bold text-white">4</span>
                                    <h3 class="font-display text-base font-bold text-slate-900 dark:text-slate-100">
                                        Stage 4: Full Story Breakdown & Master Plot
                                    </h3>
                                </div>
                                <span class="text-xs font-medium text-slate-500">
                                    {{ $premiseWords['4'] }} words
                                    <span class="text-[10px] text-slate-400">(target: comprehensive)</span>
                                </span>
                            </div>

                            {{-- Pinned References when in Stage 4 view --}}
                            @if ($premiseStage === '4')
                                <div class="space-y-2">
                                    @if (!empty($premiseOneSentence))
                                        <div class="rounded-lg border border-slate-200/80 bg-slate-50/70 p-3 text-xs dark:border-slate-800 dark:bg-slate-900/60">
                                            <span class="font-bold text-teal-700 dark:text-teal-300"><i class="fa-solid fa-quote-left mr-1.5"></i>Logline:</span>
                                            <p class="mt-0.5 text-slate-600 italic dark:text-slate-300">
                                                {{ $premiseOneSentence }}
                                            </p>
                                        </div>
                                    @endif
                                </div>
                            @endif

                            <div class="rounded-lg bg-teal-50/70 p-3 text-xs text-teal-900 dark:bg-teal-950/30 dark:text-teal-200">
                                <p class="font-medium"><i class="fa-solid fa-compass mr-1.5"></i>Guidance:</p>
                                <p class="mt-0.5 text-slate-600 dark:text-slate-300">
                                    Full narrative treatment covering subplots, multiple character perspectives, major
                                    reveals, emotional shifts, world rules, and resolution.
                                </p>
                            </div>

                            <div class="space-y-1">
                                <textarea
                                    wire:model.live.debounce.1000ms="fullSynopsis"
                                    wire:blur="autoSavePremise"
                                    rows="12"
                                    placeholder="Write your comprehensive master plot breakdown and narrative notes..."
                                    class="field-input text-sm leading-relaxed"
                                ></textarea>
                                @error('fullSynopsis')
                                    <p class="text-xs text-rose-500">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Right Column: Narrative Reference & Character Cast Links --}}
                <div class="space-y-6">
                    {{-- Summary Overview Widget --}}
                    <div class="surface-card space-y-3 p-5">
                        <h4 class="font-display text-sm font-bold text-slate-800 dark:text-slate-200">
                            <i class="fa-solid fa-chart-simple mr-1.5 text-teal-600"></i>Narrative Progress
                        </h4>
                        <div class="space-y-2 text-xs">
                            <div class="flex items-center justify-between">
                                <span class="text-slate-500">Stage 1: Logline</span>
                                <span class="font-semibold {{ $premiseWords['1'] > 0 ? 'text-teal-600 dark:text-teal-400' : 'text-slate-400' }}">
                                    {{ $premiseWords['1'] }} w
                                </span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-slate-500">Stage 2: Summary</span>
                                <span class="font-semibold {{ $premiseWords['2'] > 0 ? 'text-teal-600 dark:text-teal-400' : 'text-slate-400' }}">
                                    {{ $premiseWords['2'] }} w
                                </span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-slate-500">Stage 3: 1-Page Synopsis</span>
                                <span class="font-semibold {{ $premiseWords['3'] > 0 ? 'text-teal-600 dark:text-teal-400' : 'text-slate-400' }}">
                                    {{ $premiseWords['3'] }} w
                                </span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-slate-500">Stage 4: Full Breakdown</span>
                                <span class="font-semibold {{ $premiseWords['4'] > 0 ? 'text-teal-600 dark:text-teal-400' : 'text-slate-400' }}">
                                    {{ $premiseWords['4'] }} w
                                </span>
                            </div>
                            <div class="flex items-center justify-between border-t border-slate-200 pt-2 font-bold dark:border-slate-800">
                                <span>Total Premise Words</span>
                                <span class="text-teal-600 dark:text-teal-400">{{ $premiseWords['total'] }} w</span>
                            </div>
                        </div>
                    </div>

                    {{-- Cast & Character Connections --}}
                    <div class="surface-card space-y-3 p-5">
                        <div class="flex items-center justify-between">
                            <h4 class="font-display text-sm font-bold text-slate-800 dark:text-slate-200">
                                <i class="fa-solid fa-users mr-1.5 text-teal-600"></i>Cast & Core Characters
                            </h4>
                            <button
                                type="button"
                                wire:click="$set('activeTab', 'characters')"
                                class="text-xs text-teal-600 hover:underline dark:text-teal-400"
                            >
                                View Cast &rarr;
                            </button>
                        </div>
                        <p class="text-[11px] text-slate-500">
                            Keep these core characters in mind as you develop motivations, turning points, and story
                            stakes.
                        </p>

                        @if ($novel->characters->isNotEmpty())
                            <div class="space-y-2">
                                @foreach ($novel->characters->take(6) as $character)
                                    <div class="flex items-center justify-between rounded-lg border border-slate-200/80 p-2.5 text-xs dark:border-slate-800 dark:bg-slate-900/40">
                                        <div>
                                            <p class="font-bold text-slate-800 dark:text-slate-200">
                                                {{ $character->full_name }}
                                            </p>
                                            <p class="text-[11px] text-slate-500">
                                                {{ $character->role ?? 'Role unspecified' }}
                                            </p>
                                        </div>
                                        @if ($character->importance)
                                            <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-400">
                                                {{ ucfirst($character->importance) }}
                                            </span>
                                        @endif
                                    </div>
                                @endforeach
                                @if ($novel->characters->count() > 6)
                                    <p class="text-center text-[11px] text-slate-400">
                                        + {{ $novel->characters->count() - 6 }} more characters
                                    </p>
                                @endif
                            </div>
                        @else
                            <div class="rounded-lg border border-dashed border-slate-300 p-4 text-center text-xs text-slate-500 dark:border-slate-700">
                                <p>No characters created yet.</p>
                                <button
                                    type="button"
                                    wire:click="$set('activeTab', 'characters')"
                                    class="mt-2 text-xs font-medium text-teal-600 hover:underline dark:text-teal-400"
                                >
                                    Add your protagonist &rarr;
                                </button>
                            </div>
                        @endif
                    </div>

                    {{-- Snowflake Method Quick Tips --}}
                    <div class="surface-card space-y-2 p-5 text-xs text-slate-500">
                        <h4 class="font-display text-sm font-bold text-slate-800 dark:text-slate-200">
                            <i class="fa-solid fa-snowflake mr-1.5 text-teal-600"></i>Snowflake Methodology
                        </h4>
                        <p class="leading-relaxed">
                            Good stories grow organically from simple seeds. If you feel stuck, step back to Stage 1 or
                            2 to clarify who wants what and what stops them.
                        </p>
                        <p class="leading-relaxed">
                            Editing an earlier stage will never overwrite your later stages—it simply anchors your
                            evolving draft.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- TAB 5: CHARACTERS (OVERHAULED MASTER-DETAIL DEVELOPMENT WORKSPACE) --}}
    @if ($activeTab === 'characters')
        <div class="space-y-6">
            {{-- Header Actions --}}
            <div class="surface-card flex flex-col justify-between gap-4 p-5 sm:flex-row sm:items-center">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-teal-100 text-teal-700 dark:bg-teal-900/50 dark:text-teal-300">
                            <i class="fa-solid fa-users text-sm"></i>
                        </span>
                        <h2 class="font-display text-2xl font-bold">Character Development Workspace</h2>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">
                        Develop multidimensional characters, track behavioral motivations, map narrative arcs, and
                        monitor POV scenes.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($franchiseCharacters->isNotEmpty())
                        <x-atoms.button
                            type="button"
                            wire:click="$set('showAttachCharacterModal', true)"
                            variant="secondary"
                            icon="fa-link"
                        >
                            Link Franchise Character
                        </x-atoms.button>
                    @endif

                    <x-atoms.button
                        type="button"
                        wire:click="$set('showNewCharacterModal', true)"
                        variant="primary"
                        icon="fa-plus"
                    >
                        New Character
                    </x-atoms.button>
                </div>
            </div>

            {{-- Main Split View: Roster (Left) vs Character Dossier (Right) --}}
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                {{-- Left: Character Roster & Filters (4 Cols) --}}
                <div class="space-y-4 lg:col-span-4">
                    <div class="surface-card space-y-3 p-4">
                        {{-- Search & Significance Filter --}}
                        <div class="space-y-2">
                            <div class="relative">
                                <i class="fa-solid fa-magnifying-glass absolute top-2.5 left-3 text-xs text-slate-400"></i>
                                <input
                                    type="text"
                                    wire:model.live.debounce.300ms="characterSearch"
                                    placeholder="Filter cast by name..."
                                    class="field-input pl-8 text-xs"
                                />
                            </div>

                            <div class="flex items-center gap-2">
                                <span class="text-[11px] font-medium text-slate-400">Significance:</span>
                                <select wire:model.live="characterSignificanceFilter" class="field-input py-1 text-xs">
                                    <option value="all">All Roles</option>
                                    <option value="Main">Main Cast</option>
                                    <option value="Supporting">Supporting</option>
                                    <option value="Minor">Minor</option>
                                    <option value="Background">Background</option>
                                </select>
                            </div>
                        </div>

                        {{-- Character List --}}
                        <div class="max-h-[650px] divide-y divide-slate-100 overflow-y-auto dark:divide-slate-800">
                            @forelse ($characters as $charItem)
                                @php
                                    $isSelected = $selectedCharacterId === $charItem->id;
                                    $povCount = $novel->chapters->sum(fn ($ch) => $ch->scenes->where('pov_character_id', $charItem->id)->count());
                                @endphp
                                <div
                                    wire:click="selectCharacter({{ $charItem->id }})"
                                    class="cursor-pointer p-3 transition rounded-xl my-1 flex items-start justify-between gap-3 {{ $isSelected ? 'bg-teal-50/80 border border-teal-200 dark:bg-teal-950/40 dark:border-teal-800' : 'hover:bg-slate-50 dark:hover:bg-slate-900/60' }}"
                                >
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-1.5">
                                            <h4 class="truncate text-sm font-bold text-slate-900 dark:text-slate-100">
                                                {{ $charItem->name }}
                                            </h4>
                                            @if ($charItem->alias)
                                                <span class="truncate text-[11px] text-slate-400">"{{ $charItem->alias }}"</span>
                                            @endif
                                        </div>
                                        <div class="mt-1 flex items-center gap-2">
                                            <span class="inline-flex items-center rounded px-1.5 py-0.5 text-[10px] font-semibold {{ $charItem->pivot->significance === 'Main' ? 'bg-teal-100 text-teal-800 dark:bg-teal-900/60 dark:text-teal-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400' }}">
                                                {{ $charItem->pivot->role ?: 'Cast Member' }}
                                            </span>
                                            <span class="text-[10px] text-slate-400">
                                                {{ $povCount }} POV {{ Str::plural('scene', $povCount) }}
                                            </span>
                                        </div>
                                    </div>
                                    <div class="shrink-0 text-right">
                                        <span class="inline-flex h-2 w-2 rounded-full {{ $charItem->status === 'active' || $charItem->status?->value === 'active' ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                    </div>
                                </div>
                            @empty
                                <div class="py-8 text-center text-xs text-slate-500">
                                    <i class="fa-solid fa-user-slash mb-2 text-2xl text-slate-300"></i>
                                    <p>No characters found.</p>
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                {{-- Right: Comprehensive Character Dossier (8 Cols) --}}
                <div class="lg:col-span-8">
                    @if ($selectedCharacter)
                        <div class="surface-card space-y-6 p-5 sm:p-7">
                            {{-- Header & Sub-tab navigation --}}
                            <div class="flex flex-col justify-between gap-4 border-b border-slate-200/80 pb-5 sm:flex-row sm:items-center dark:border-slate-800">
                                <div>
                                    <div class="flex items-center gap-3">
                                        <h3 class="font-display text-2xl font-bold text-slate-900 dark:text-slate-100">
                                            {{ $selectedCharacter->name }}
                                        </h3>
                                        <span class="rounded-full bg-teal-100 px-2.5 py-0.5 text-xs font-semibold text-teal-800 dark:bg-teal-900/50 dark:text-teal-300">
                                            {{ $selectedCharacter->pivot->role }}
                                        </span>
                                    </div>
                                    <p class="mt-0.5 text-xs text-slate-400">
                                        Significance:
                                        <strong>{{ $selectedCharacter->pivot->significance }}</strong> &bull; Status:
                                        <span class="capitalize">{{ is_object($selectedCharacter->status) ? $selectedCharacter->status->value : $selectedCharacter->status }}</span>
                                    </p>
                                </div>

                                <div class="flex items-center gap-2">
                                    <a
                                        href="{{ route('characters.show', $selectedCharacter) }}"
                                        target="_blank"
                                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-600 transition hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                                        title="Open full franchise character profile"
                                    >
                                        <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                                        <span>Full Profile</span>
                                    </a>

                                    <button
                                        type="button"
                                        wire:click="detachCharacter({{ $selectedCharacter->id }})"
                                        wire:confirm="Remove {{ $selectedCharacter->name }} from this novel? The franchise character profile will remain preserved."
                                        class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-medium text-rose-600 transition hover:bg-rose-50 dark:border-rose-900 dark:text-rose-400 dark:hover:bg-rose-950/40"
                                    >
                                        <i class="fa-solid fa-user-minus text-[10px]"></i>
                                        <span>Remove from Novel</span>
                                    </button>
                                </div>
                            </div>

                            {{-- Sub-tab Bar --}}
                            <div class="flex flex-wrap items-center gap-1.5 border-b border-slate-200/80 pb-3 dark:border-slate-800">
                                @php
                                    $cTabs = [
                                        ['id' => 'identity', 'label' => 'Identity & Bio', 'icon' => 'fa-id-badge'],
                                        ['id' => 'personality', 'label' => 'Personality', 'icon' => 'fa-masks-theater'],
                                        ['id' => 'motivations', 'label' => 'Internal Motivations', 'icon' => 'fa-bullseye'],
                                        ['id' => 'arcs', 'label' => 'Character Arcs', 'icon' => 'fa-route'],
                                        ['id' => 'relationships', 'label' => 'Relationships', 'icon' => 'fa-heart-circle-bolt'],
                                        ['id' => 'appearances', 'label' => 'Scene POV & Log', 'icon' => 'fa-clapperboard'],
                                    ];
                                @endphp
                                @foreach ($cTabs as $ct)
                                    <button
                                        type="button"
                                        wire:click="setCharacterSubTab('{{ $ct['id'] }}')"
                                        class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-medium transition {{ $characterSubTab === $ct['id'] ? 'bg-teal-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700' }}"
                                    >
                                        <i class="fa-solid {{ $ct['icon'] }} text-[11px]"></i>
                                        <span>{{ $ct['label'] }}</span>
                                    </button>
                                @endforeach
                            </div>

                            {{-- SUB-TAB 1: IDENTITY & BIO --}}
                            @if ($characterSubTab === 'identity')
                                <div class="space-y-4">
                                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                        <div class="space-y-1">
                                            <x-atoms.label>Display Name</x-atoms.label>
                                            <input
                                                type="text"
                                                wire:model.defer="charEditName"
                                                class="field-input text-sm"
                                            />
                                            @error('charEditName')
                                                <p class="text-xs text-rose-500">{{ $message }}</p>
                                            @enderror
                                        </div>

                                        <div class="space-y-1">
                                            <x-atoms.label>Full Legal / Canon Name</x-atoms.label>
                                            <input
                                                type="text"
                                                wire:model.defer="charEditFullName"
                                                class="field-input text-sm"
                                            />
                                        </div>

                                        <div class="space-y-1">
                                            <x-atoms.label>Alias / Moniker</x-atoms.label>
                                            <input
                                                type="text"
                                                wire:model.defer="charEditAlias"
                                                class="field-input text-sm"
                                            />
                                        </div>

                                        <div class="space-y-1">
                                            <x-atoms.label>Status</x-atoms.label>
                                            <select wire:model.defer="charEditStatus" class="field-input text-sm">
                                                <option value="active">Active</option>
                                                <option value="inactive">Inactive</option>
                                                <option value="deceased">Deceased</option>
                                                <option value="unknown">Unknown</option>
                                            </select>
                                        </div>

                                        <div class="space-y-1">
                                            <x-atoms.label>Role in this Novel</x-atoms.label>
                                            <input
                                                type="text"
                                                wire:model.defer="charEditRole"
                                                class="field-input text-sm"
                                                placeholder="e.g. Protagonist, Detective, Mentor"
                                            />
                                            @error('charEditRole')
                                                <p class="text-xs text-rose-500">{{ $message }}</p>
                                            @enderror
                                        </div>

                                        <div class="space-y-1">
                                            <x-atoms.label>Narrative Significance</x-atoms.label>
                                            <select wire:model.defer="charEditSignificance" class="field-input text-sm">
                                                <option value="Main">Main Cast</option>
                                                <option value="Supporting">Supporting</option>
                                                <option value="Minor">Minor</option>
                                                <option value="Background">Background</option>
                                            </select>
                                        </div>

                                        <div class="space-y-1">
                                            <x-atoms.label>Age</x-atoms.label>
                                            <input
                                                type="text"
                                                wire:model.defer="charEditAge"
                                                class="field-input text-sm"
                                                placeholder="e.g. 29, Ageless"
                                            />
                                        </div>

                                        <div class="space-y-1">
                                            <x-atoms.label>Gender / Expression</x-atoms.label>
                                            <input
                                                type="text"
                                                wire:model.defer="charEditGender"
                                                class="field-input text-sm"
                                                placeholder="e.g. Female, Male, Non-binary"
                                            />
                                        </div>
                                    </div>

                                    <div class="space-y-1">
                                        <x-atoms.label>Core Hook / Character Summary</x-atoms.label>
                                        <textarea
                                            wire:model.defer="charEditSummary"
                                            rows="3"
                                            class="field-input text-sm"
                                            placeholder="Short description of who this character is and why they matter..."
                                        ></textarea>
                                    </div>

                                    <div class="space-y-1">
                                        <x-atoms.label>Backstory & History</x-atoms.label>
                                        <textarea
                                            wire:model.defer="charEditBio"
                                            rows="4"
                                            class="field-input text-sm"
                                            placeholder="Comprehensive background history, origin, formative wounds..."
                                        ></textarea>
                                    </div>

                                    <div class="flex justify-end pt-2">
                                        <x-atoms.button
                                            type="button"
                                            wire:click="saveCharacterIdentity"
                                            variant="primary"
                                            icon="fa-floppy-disk"
                                        >
                                            Save Identity & Bio
                                        </x-atoms.button>
                                    </div>
                                </div>
                            @endif

                            {{-- SUB-TAB 2: PERSONALITY --}}
                            @if ($characterSubTab === 'personality')
                                <div class="space-y-4">
                                    <div class="rounded-lg bg-teal-50/70 p-3 text-xs text-teal-900 dark:bg-teal-950/30 dark:text-teal-200">
                                        <i class="fa-solid fa-brain mr-1.5"></i>
                                        Capture how {{ $selectedCharacter->name }} thinks, acts under pressure, and
                                        presents to the world.
                                    </div>

                                    <div class="space-y-1">
                                        <x-atoms.label>Personality Overview</x-atoms.label>
                                        <textarea
                                            wire:model.defer="charPersonalityOverview"
                                            rows="3"
                                            class="field-input text-sm"
                                            placeholder="General temperament, behavioral tendencies, social posture..."
                                        ></textarea>
                                    </div>

                                    <div class="space-y-1">
                                        <x-atoms.label>Temperament & Emotional Patterns</x-atoms.label>
                                        <textarea
                                            wire:model.defer="charPersonalityTemperament"
                                            rows="3"
                                            class="field-input text-sm"
                                            placeholder="How do they react to fear, anger, betrayal, or victory?"
                                        ></textarea>
                                    </div>

                                    <div class="space-y-1">
                                        <x-atoms.label>Mannerisms & Speech Habits</x-atoms.label>
                                        <textarea
                                            wire:model.defer="charPersonalityMannerisms"
                                            rows="3"
                                            class="field-input text-sm"
                                            placeholder="Physical ticks, cadence of speech, recurring phrases, gestures..."
                                        ></textarea>
                                    </div>

                                    <div class="flex justify-end pt-2">
                                        <x-atoms.button
                                            type="button"
                                            wire:click="saveCharacterPersonality"
                                            variant="primary"
                                            icon="fa-floppy-disk"
                                        >
                                            Save Personality Details
                                        </x-atoms.button>
                                    </div>
                                </div>
                            @endif

                            {{-- SUB-TAB 3: INTERNAL MOTIVATIONS --}}
                            @if ($characterSubTab === 'motivations')
                                <div class="space-y-6">
                                    {{-- Motivation Addition Form --}}
                                    <div class="space-y-3 rounded-xl border border-slate-200/80 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-900/60">
                                        <h4 class="text-xs font-bold tracking-wider text-slate-500 uppercase">
                                            <i class="fa-solid fa-plus-circle mr-1 text-teal-600"></i>Add Motivational
                                            Factor
                                        </h4>
                                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                            <div class="space-y-1">
                                                <x-atoms.label>Category</x-atoms.label>
                                                <select wire:model="newMotivationType" class="field-input text-xs">
                                                    <option value="goal">Goal (Concrete Objective)</option>
                                                    <option value="desire">Desire (Core Want)</option>
                                                    <option value="fear">Fear (Core Dread / Ghost)</option>
                                                    <option value="value">Value (Moral Principle)</option>
                                                    <option value="strength">Strength (Advantage)</option>
                                                    <option value="flaw">Flaw (Internal Blindspot)</option>
                                                </select>
                                            </div>
                                            <div class="space-y-1 sm:col-span-2">
                                                <x-atoms.label>Title / Key Idea</x-atoms.label>
                                                <input
                                                    type="text"
                                                    wire:model.defer="newMotivationTitle"
                                                    class="field-input text-xs"
                                                    placeholder="e.g. Find proof of the conspiracy"
                                                />
                                                @error('newMotivationTitle')
                                                    <p class="text-xs text-rose-500">{{ $message }}</p>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="space-y-1">
                                            <x-atoms.label>Description & Context (Optional)</x-atoms.label>
                                            <textarea
                                                wire:model.defer="newMotivationDescription"
                                                rows="2"
                                                class="field-input text-xs"
                                                placeholder="Why does this matter? How does it affect choices in the story?"
                                            ></textarea>
                                        </div>
                                        <div class="flex justify-end">
                                            <x-atoms.button
                                                type="button"
                                                wire:click="addCharacterMotivation"
                                                variant="primary"
                                                size="sm"
                                                icon="fa-plus"
                                            >
                                                Add Factor
                                            </x-atoms.button>
                                        </div>
                                    </div>

                                    {{-- Grouped Motivation Lists --}}
                                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                        {{-- Goals --}}
                                        <div class="surface-card space-y-2 p-4">
                                            <h5 class="flex items-center justify-between text-xs font-bold text-teal-700 dark:text-teal-400">
                                                <span><i class="fa-solid fa-flag-checkered mr-1.5"></i>Goals ({{ $selectedCharacter->goals->count() }})</span>
                                            </h5>
                                            @forelse ($selectedCharacter->goals as $item)
                                                <div class="flex items-start justify-between rounded-lg border border-slate-200/80 p-2 text-xs dark:border-slate-800">
                                                    <div>
                                                        <p class="font-bold text-slate-800 dark:text-slate-200">
                                                            {{ $item->title }}
                                                        </p>
                                                        @if ($item->description)
                                                            <p class="mt-0.5 text-[11px] text-slate-500">
                                                                {{ $item->description }}
                                                            </p>
                                                        @endif
                                                    </div>
                                                    <button
                                                        type="button"
                                                        wire:click="deleteCharacterMotivation('goal', {{ $item->id }})"
                                                        class="ml-2 text-slate-400 hover:text-rose-500"
                                                    >
                                                        <i class="fa-solid fa-times"></i>
                                                    </button>
                                                </div>
                                            @empty
                                                <p class="text-[11px] text-slate-400 italic">
                                                    No concrete goals recorded.
                                                </p>
                                            @endforelse
                                        </div>

                                        {{-- Desires --}}
                                        <div class="surface-card space-y-2 p-4">
                                            <h5 class="flex items-center justify-between text-xs font-bold text-indigo-700 dark:text-indigo-400">
                                                <span><i class="fa-solid fa-heart mr-1.5"></i>Desires ({{ $selectedCharacter->desires->count() }})</span>
                                            </h5>
                                            @forelse ($selectedCharacter->desires as $item)
                                                <div class="flex items-start justify-between rounded-lg border border-slate-200/80 p-2 text-xs dark:border-slate-800">
                                                    <div>
                                                        <p class="font-bold text-slate-800 dark:text-slate-200">
                                                            {{ $item->title }}
                                                        </p>
                                                        @if ($item->description)
                                                            <p class="mt-0.5 text-[11px] text-slate-500">
                                                                {{ $item->description }}
                                                            </p>
                                                        @endif
                                                    </div>
                                                    <button
                                                        type="button"
                                                        wire:click="deleteCharacterMotivation('desire', {{ $item->id }})"
                                                        class="ml-2 text-slate-400 hover:text-rose-500"
                                                    >
                                                        <i class="fa-solid fa-times"></i>
                                                    </button>
                                                </div>
                                            @empty
                                                <p class="text-[11px] text-slate-400 italic">No desires recorded.</p>
                                            @endforelse
                                        </div>

                                        {{-- Fears --}}
                                        <div class="surface-card space-y-2 p-4">
                                            <h5 class="flex items-center justify-between text-xs font-bold text-rose-700 dark:text-rose-400">
                                                <span><i class="fa-solid fa-skull mr-1.5"></i>Fears & Wounds ({{ $selectedCharacter->fears->count() }})</span>
                                            </h5>
                                            @forelse ($selectedCharacter->fears as $item)
                                                <div class="flex items-start justify-between rounded-lg border border-slate-200/80 p-2 text-xs dark:border-slate-800">
                                                    <div>
                                                        <p class="font-bold text-slate-800 dark:text-slate-200">
                                                            {{ $item->title }}
                                                        </p>
                                                        @if ($item->description)
                                                            <p class="mt-0.5 text-[11px] text-slate-500">
                                                                {{ $item->description }}
                                                            </p>
                                                        @endif
                                                    </div>
                                                    <button
                                                        type="button"
                                                        wire:click="deleteCharacterMotivation('fear', {{ $item->id }})"
                                                        class="ml-2 text-slate-400 hover:text-rose-500"
                                                    >
                                                        <i class="fa-solid fa-times"></i>
                                                    </button>
                                                </div>
                                            @empty
                                                <p class="text-[11px] text-slate-400 italic">No fears recorded.</p>
                                            @endforelse
                                        </div>

                                        {{-- Strengths & Flaws --}}
                                        <div class="surface-card space-y-2 p-4">
                                            <h5 class="flex items-center justify-between text-xs font-bold text-amber-700 dark:text-amber-400">
                                                <span
                                                    ><i class="fa-solid fa-scale-balanced mr-1.5"></i>Strengths &
                                                    Flaws</span>
                                            </h5>
                                            @foreach ($selectedCharacter->strengths as $item)
                                                <div class="flex items-start justify-between rounded-lg border border-emerald-200/80 bg-emerald-50/30 p-2 text-xs dark:border-emerald-900 dark:bg-emerald-950/20">
                                                    <div>
                                                        <span class="text-[10px] font-bold text-emerald-700 uppercase dark:text-emerald-400">Strength:</span>
                                                        <p class="font-bold text-slate-800 dark:text-slate-200">
                                                            {{ $item->title }}
                                                        </p>
                                                    </div>
                                                    <button
                                                        type="button"
                                                        wire:click="deleteCharacterMotivation('strength', {{ $item->id }})"
                                                        class="ml-2 text-slate-400 hover:text-rose-500"
                                                    >
                                                        <i class="fa-solid fa-times"></i>
                                                    </button>
                                                </div>
                                            @endforeach
                                            @foreach ($selectedCharacter->flaws as $item)
                                                <div class="flex items-start justify-between rounded-lg border border-rose-200/80 bg-rose-50/30 p-2 text-xs dark:border-rose-900 dark:bg-rose-950/20">
                                                    <div>
                                                        <span class="text-[10px] font-bold text-rose-700 uppercase dark:text-rose-400">Flaw:</span>
                                                        <p class="font-bold text-slate-800 dark:text-slate-200">
                                                            {{ $item->title }}
                                                        </p>
                                                    </div>
                                                    <button
                                                        type="button"
                                                        wire:click="deleteCharacterMotivation('flaw', {{ $item->id }})"
                                                        class="ml-2 text-slate-400 hover:text-rose-500"
                                                    >
                                                        <i class="fa-solid fa-times"></i>
                                                    </button>
                                                </div>
                                            @endforeach
                                            @if ($selectedCharacter->strengths->isEmpty() && $selectedCharacter->flaws->isEmpty())
                                                <p class="text-[11px] text-slate-400 italic">
                                                    No strengths or flaws recorded.
                                                </p>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endif

                            {{-- SUB-TAB 4: CHARACTER ARCS --}}
                            @if ($characterSubTab === 'arcs')
                                <div class="space-y-6">
                                    {{-- Arc Step Creation --}}
                                    <div class="space-y-3 rounded-xl border border-slate-200/80 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-900/60">
                                        <h4 class="text-xs font-bold tracking-wider text-slate-500 uppercase">
                                            <i class="fa-solid fa-plus-circle mr-1 text-teal-600"></i>Add Character Arc
                                            Stage
                                        </h4>
                                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                            <div class="space-y-1">
                                                <x-atoms.label>Arc Stage</x-atoms.label>
                                                <select wire:model="newArcStage" class="field-input text-xs">
                                                    <option value="Introduction">1. Introduction (Status Quo)</option>
                                                    <option value="Inciting Change">2. Inciting Change (Call)</option>
                                                    <option value="Conflict">3. Conflict & Resistance</option>
                                                    <option value="Development">4. Development & Lessons</option>
                                                    <option value="Crisis">5. Crisis (Dark Night)</option>
                                                    <option value="Climax">6. Climax (Defining Choice)</option>
                                                    <option value="Resolution">7. Resolution (Transformed)</option>
                                                </select>
                                            </div>
                                            <div class="space-y-1 sm:col-span-2">
                                                <x-atoms.label>Milestone Title</x-atoms.label>
                                                <input
                                                    type="text"
                                                    wire:model.defer="newArcTitle"
                                                    class="field-input text-xs"
                                                    placeholder="e.g. Refusing the promotion out of fear"
                                                />
                                                @error('newArcTitle')
                                                    <p class="text-xs text-rose-500">{{ $message }}</p>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="space-y-1">
                                            <x-atoms.label>Narrative Description & Inner Shift</x-atoms.label>
                                            <textarea
                                                wire:model.defer="newArcDescription"
                                                rows="2"
                                                class="field-input text-xs"
                                                placeholder="What changes inside the character during this stage?"
                                            ></textarea>
                                        </div>
                                        <div class="flex justify-end">
                                            <x-atoms.button
                                                type="button"
                                                wire:click="addCharacterArc"
                                                variant="primary"
                                                size="sm"
                                                icon="fa-plus"
                                            >
                                                Add Arc Stage
                                            </x-atoms.button>
                                        </div>
                                    </div>

                                    {{-- Arc Timeline Display --}}
                                    <div class="space-y-3">
                                        <h4 class="text-sm font-bold text-slate-800 dark:text-slate-200">
                                            Character Arc Timeline
                                        </h4>
                                        @forelse ($selectedCharacter->arcs as $arc)
                                            <div class="flex items-start justify-between rounded-xl border border-slate-200/80 p-4 transition dark:border-slate-800 dark:bg-slate-900/40">
                                                <div class="space-y-1">
                                                    <div class="flex items-center gap-2">
                                                        <span class="rounded bg-teal-100 px-2 py-0.5 text-[10px] font-bold text-teal-800 dark:bg-teal-900/60 dark:text-teal-300">
                                                            {{ $arc->stage ?: 'Milestone' }}
                                                        </span>
                                                        <h5 class="text-sm font-bold text-slate-900 dark:text-slate-100">
                                                            {{ $arc->title }}
                                                        </h5>
                                                    </div>
                                                    @if ($arc->description)
                                                        <p class="text-xs leading-relaxed text-slate-600 dark:text-slate-300">
                                                            {{ $arc->description }}
                                                        </p>
                                                    @endif
                                                </div>
                                                <button
                                                    type="button"
                                                    wire:click="deleteCharacterArc({{ $arc->id }})"
                                                    wire:confirm="Delete this arc milestone?"
                                                    class="p-1 text-slate-400 hover:text-rose-500"
                                                >
                                                    <i class="fa-solid fa-trash-can text-xs"></i>
                                                </button>
                                            </div>
                                        @empty
                                            <div class="rounded-xl border border-dashed border-slate-300 p-6 text-center text-xs text-slate-500 dark:border-slate-700">
                                                <i class="fa-solid fa-route mb-2 text-2xl text-slate-300"></i>
                                                <p>No character arc stages planned yet.</p>
                                                <p class="mt-1 text-[11px] text-slate-400">
                                                    Add stages from Introduction through Climax and Resolution to map
                                                    psychological growth.
                                                </p>
                                            </div>
                                        @endforelse
                                    </div>
                                </div>
                            @endif

                            {{-- SUB-TAB 5: RELATIONSHIPS --}}
                            @if ($characterSubTab === 'relationships')
                                <div class="space-y-6">
                                    {{-- Add Relationship --}}
                                    <div class="space-y-3 rounded-xl border border-slate-200/80 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-900/60">
                                        <h4 class="text-xs font-bold tracking-wider text-slate-500 uppercase">
                                            <i class="fa-solid fa-plus-circle mr-1 text-teal-600"></i>Link Cast
                                            Relationship
                                        </h4>
                                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                            <div class="space-y-1">
                                                <x-atoms.label>Connected Character</x-atoms.label>
                                                <select
                                                    wire:model="newRelRelatedCharacterId"
                                                    class="field-input text-xs"
                                                >
                                                    <option value="">Select cast member...</option>
                                                    @foreach ($novel->characters->where('id', '!=', $selectedCharacter->id) as $otherChar)
                                                        <option value="{{ $otherChar->id }}">
                                                            {{ $otherChar->name }} ({{ $otherChar->pivot->role }})
                                                        </option>
                                                    @endforeach
                                                </select>
                                                @error('newRelRelatedCharacterId')
                                                    <p class="text-xs text-rose-500">{{ $message }}</p>
                                                @enderror
                                            </div>
                                            <div class="space-y-1">
                                                <x-atoms.label>Relationship Type</x-atoms.label>
                                                <input
                                                    type="text"
                                                    wire:model.defer="newRelType"
                                                    class="field-input text-xs"
                                                    placeholder="e.g. Ally, Bitter Rival, Mentor, Sibling"
                                                />
                                                @error('newRelType')
                                                    <p class="text-xs text-rose-500">{{ $message }}</p>
                                                @enderror
                                            </div>
                                            <div class="space-y-1">
                                                <x-atoms.label>Dynamic / History</x-atoms.label>
                                                <input
                                                    type="text"
                                                    wire:model.defer="newRelDescription"
                                                    class="field-input text-xs"
                                                    placeholder="e.g. Distrusts due to old family feud"
                                                />
                                            </div>
                                        </div>
                                        <div class="flex justify-end">
                                            <x-atoms.button
                                                type="button"
                                                wire:click="addCharacterRelationship"
                                                variant="primary"
                                                size="sm"
                                                icon="fa-plus"
                                            >
                                                Add Relationship
                                            </x-atoms.button>
                                        </div>
                                    </div>

                                    {{-- Existing Relationships List --}}
                                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                        @forelse ($selectedCharacter->relationships as $rel)
                                            <div class="surface-card flex items-start justify-between p-3.5">
                                                <div class="space-y-1">
                                                    <div class="flex items-center gap-2">
                                                        <h5 class="text-sm font-bold text-slate-800 dark:text-slate-200">
                                                            {{ $rel->relatedCharacter->name ?? 'Unknown Character' }}
                                                        </h5>
                                                        <span class="rounded bg-teal-50 px-2 py-0.5 text-[10px] font-semibold text-teal-700 dark:bg-teal-950/60 dark:text-teal-300">
                                                            {{ $rel->type }}
                                                        </span>
                                                    </div>
                                                    @if ($rel->description)
                                                        <p class="text-xs text-slate-500">{{ $rel->description }}</p>
                                                    @endif
                                                </div>
                                                <button
                                                    type="button"
                                                    wire:click="deleteCharacterRelationship({{ $rel->id }})"
                                                    class="ml-2 text-slate-400 hover:text-rose-500"
                                                >
                                                    <i class="fa-solid fa-times"></i>
                                                </button>
                                            </div>
                                        @empty
                                            <div class="col-span-full rounded-xl border border-dashed border-slate-300 p-6 text-center text-xs text-slate-500 dark:border-slate-700">
                                                <p>No character-to-character relationships linked yet.</p>
                                            </div>
                                        @endforelse
                                    </div>
                                </div>
                            @endif

                            {{-- SUB-TAB 6: SCENE POV & LOG --}}
                            @if ($characterSubTab === 'appearances')
                                <div class="space-y-4">
                                    <div class="rounded-lg bg-teal-50/70 p-3 text-xs text-teal-900 dark:bg-teal-950/30 dark:text-teal-200">
                                        <i class="fa-solid fa-eye mr-1.5"></i>
                                        All scenes where {{ $selectedCharacter->name }} serves as the POV perspective
                                        character.
                                    </div>

                                    @php
                                        $charPovScenes = collect();
                                        foreach ($novel->chapters as $chap) {
                                            foreach ($chap->scenes->where('pov_character_id', $selectedCharacter->id) as $sc) {
                                                $charPovScenes->push(['chapter' => $chap, 'scene' => $sc]);
                                            }
                                        }
                                    @endphp

                                    <div class="space-y-2">
                                        @forelse ($charPovScenes as $entry)
                                            <div class="surface-card flex items-center justify-between p-3.5">
                                                <div>
                                                    <div class="flex items-center gap-2">
                                                        <span class="text-xs font-semibold text-teal-600 dark:text-teal-400">
                                                            {{ $entry['chapter']->title }}:
                                                        </span>
                                                        <span class="text-sm font-bold text-slate-900 dark:text-slate-100">
                                                            {{ $entry['scene']->title ?: 'Untitled Scene' }}
                                                        </span>
                                                    </div>
                                                    <p class="mt-0.5 text-xs text-slate-500">
                                                        Status: {{ ucfirst($entry['scene']->status) }} &bull; {{ $entry['scene']->word_count }} words
                                                    </p>
                                                </div>
                                                <button
                                                    type="button"
                                                    wire:click="selectScene({{ $entry['scene']->id }})"
                                                    class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-medium text-slate-700 transition hover:bg-teal-600 hover:text-white dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-teal-600"
                                                >
                                                    <i class="fa-solid fa-pen-nib text-[10px]"></i>
                                                    <span>Open in Editor</span>
                                                </button>
                                            </div>
                                        @empty
                                            <div class="rounded-xl border border-dashed border-slate-300 p-6 text-center text-xs text-slate-500 dark:border-slate-700">
                                                <p>
                                                    No scenes currently assigned with {{ $selectedCharacter->name }} as
                                                    the POV character.
                                                </p>
                                                <p class="mt-1 text-[11px] text-slate-400">
                                                    Assign POV characters inside the Manuscript Editor sidebar.
                                                </p>
                                            </div>
                                        @endforelse
                                    </div>
                                </div>
                            @endif
                        </div>
                    @else
                        <div class="surface-card flex flex-col items-center justify-center p-12 text-center text-slate-500">
                            <i class="fa-solid fa-address-card mb-3 text-4xl text-slate-300 dark:text-slate-700"></i>
                            <h4 class="font-display text-lg font-bold text-slate-700 dark:text-slate-300">
                                No Character Selected
                            </h4>
                            <p class="mt-1 max-w-sm text-xs text-slate-400">
                                Select a cast member from the roster on the left, or create a new character to develop
                                their personality, internal motivations, and narrative arc.
                            </p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- TAB 6: PLOTS & STORYLINES (OVERHAULED MANAGEMENT) --}}
    @if ($activeTab === 'storylines')
        <div class="space-y-6">
            <div class="surface-card flex flex-col justify-between gap-4 p-5 sm:flex-row sm:items-center">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-teal-100 text-teal-700 dark:bg-teal-900/50 dark:text-teal-300">
                            <i class="fa-solid fa-diagram-project text-sm"></i>
                        </span>
                        <h2 class="font-display text-2xl font-bold">Plots & Parallel Storylines</h2>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">
                        Color-coded narrative threads assigned across scenes to track parallel plots, subplots, and
                        thematic progression.
                    </p>
                </div>
                <x-atoms.button
                    type="button"
                    wire:click="$set('showNewStorylineModal', true)"
                    variant="primary"
                    icon="fa-plus"
                >
                    New Storyline
                </x-atoms.button>
            </div>

            <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @forelse ($storylines as $sLine)
                    <div
                        class="surface-card flex flex-col justify-between border-t-4 p-5 transition hover:shadow-md"
                        style="border-top-color: {{ $sLine->color }}"
                    >
                        <div class="space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <h3 class="font-display flex items-center gap-2 text-lg font-bold text-slate-900 dark:text-slate-100">
                                    <span
                                        class="h-3 w-3 shrink-0 rounded-full"
                                        style="background-color: {{ $sLine->color }}"
                                    ></span>
                                    <span class="truncate">{{ $sLine->title }}</span>
                                </h3>
                                <div class="flex shrink-0 items-center gap-1.5">
                                    <button
                                        type="button"
                                        wire:click="editStoryline({{ $sLine->id }})"
                                        class="p-1 text-slate-400 hover:text-teal-600"
                                        title="Edit Storyline"
                                    >
                                        <i class="fa-solid fa-pen text-xs"></i>
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="deleteStoryline({{ $sLine->id }})"
                                        wire:confirm="Delete storyline '{{ $sLine->title }}'? Scenes will remain preserved."
                                        class="p-1 text-slate-400 hover:text-rose-500"
                                        title="Delete Storyline"
                                    >
                                        <i class="fa-solid fa-trash-can text-xs"></i>
                                    </button>
                                </div>
                            </div>

                            <p class="text-xs leading-relaxed text-slate-600 dark:text-slate-300">
                                {{ $sLine->description ?: 'No plotline description entered.' }}
                            </p>

                            {{-- Connected Scenes Preview --}}
                            <div class="space-y-1.5 border-t border-slate-100 pt-2 dark:divide-slate-800">
                                <span class="text-[11px] font-bold tracking-wider text-slate-400 uppercase">
                                    Connected Scenes ({{ $sLine->scenes_count }}):
                                </span>
                                <div class="max-h-36 space-y-1 overflow-y-auto">
                                    @forelse ($sLine->scenes as $assignedScene)
                                        <div
                                            wire:click="selectScene({{ $assignedScene->id }})"
                                            class="flex cursor-pointer items-center justify-between rounded-md bg-slate-50 p-1.5 text-xs hover:bg-teal-50 dark:bg-slate-900/60 dark:hover:bg-teal-950/40"
                                        >
                                            <span class="truncate font-medium text-slate-700 dark:text-slate-300">
                                                {{ $assignedScene->title ?: 'Untitled Scene' }}
                                            </span>
                                            <span class="shrink-0 text-[10px] text-slate-400">
                                                {{ $assignedScene->chapter->title ?? 'Chapter' }}
                                            </span>
                                        </div>
                                    @empty
                                        <p class="text-[11px] text-slate-400 italic">No scenes assigned yet.</p>
                                    @endforelse
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-3 text-xs text-slate-400 dark:border-slate-800">
                            <span class="inline-flex items-center gap-1">
                                <i class="fa-solid fa-clapperboard text-[10px]"></i>
                                {{ $sLine->scenes_count }} {{ Str::plural('scene', $sLine->scenes_count) }}
                            </span>
                            <button
                                type="button"
                                wire:click="$set('activeTab', 'matrix')"
                                class="font-medium text-teal-600 hover:underline dark:text-teal-400"
                            >
                                View in Matrix &rarr;
                            </button>
                        </div>
                    </div>
                @empty
                    <div class="col-span-full">
                        <x-molecules.empty-state
                            title="No storylines created yet"
                            description="Create parallel plot threads (e.g. main quest, romance subplot, political rivalry) to track across scenes."
                            icon="fa-diagram-project"
                        />
                    </div>
                @endforelse
            </div>
        </div>
    @endif

    {{-- TAB 7: CHARACTER-STORYLINE PROGRESSION MATRIX --}}
    @if ($activeTab === 'matrix')
        <div class="space-y-6">
            <div class="surface-card flex flex-col justify-between gap-4 p-5 sm:flex-row sm:items-center">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-teal-100 text-teal-700 dark:bg-teal-900/50 dark:text-teal-300">
                            <i class="fa-solid fa-table-cells text-sm"></i>
                        </span>
                        <h2 class="font-display text-2xl font-bold">Character–Storyline Progression Matrix</h2>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">
                        Cross-sectional overview mapping characters against parallel narrative storylines and tracking
                        POV appearances.
                    </p>
                </div>

                <div class="flex items-center gap-2">
                    <x-atoms.button
                        type="button"
                        wire:click="$set('activeTab', 'characters')"
                        variant="secondary"
                        icon="fa-users"
                    >
                        Manage Characters
                    </x-atoms.button>
                    <x-atoms.button
                        type="button"
                        wire:click="$set('activeTab', 'storylines')"
                        variant="secondary"
                        icon="fa-diagram-project"
                    >
                        Manage Storylines
                    </x-atoms.button>
                </div>
            </div>

            @if ($characters->isNotEmpty() && $storylines->isNotEmpty())
                <div class="surface-card overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse text-left">
                            <thead>
                                <tr class="border-b border-slate-200 bg-slate-50/80 text-xs font-bold text-slate-700 dark:border-slate-800 dark:bg-slate-900/80 dark:text-slate-300">
                                    <th class="w-64 border-r border-slate-200 p-4 dark:border-slate-800">
                                        Character / Role
                                    </th>
                                    @foreach ($storylines as $slHeader)
                                        <th class="min-w-[220px] border-r border-slate-200 p-4 dark:border-slate-800">
                                            <div class="flex items-center gap-2">
                                                <span
                                                    class="h-2.5 w-2.5 shrink-0 rounded-full"
                                                    style="background-color: {{ $slHeader->color }}"
                                                ></span>
                                                <span class="truncate">{{ $slHeader->title }}</span>
                                            </div>
                                            <span class="text-[10px] font-normal text-slate-400">
                                                {{ $slHeader->scenes_count }} scenes in storyline
                                            </span>
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-xs dark:divide-slate-800">
                                @foreach ($matrixData as $mRow)
                                    <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-900/40">
                                        {{-- Character Column --}}
                                        <td class="border-r border-slate-200 bg-slate-50/30 p-4 align-top dark:border-slate-800 dark:bg-slate-900/20">
                                            <div class="space-y-1">
                                                <div class="flex items-center justify-between">
                                                    <span class="text-sm font-bold text-slate-900 dark:text-slate-100">
                                                        {{ $mRow['character']->name }}
                                                    </span>
                                                    <button
                                                        type="button"
                                                        wire:click="selectCharacter({{ $mRow['character']->id }})"
                                                        class="text-[11px] text-teal-600 hover:text-teal-700"
                                                        title="Inspect Character"
                                                    >
                                                        <i class="fa-solid fa-magnifying-glass"></i>
                                                    </button>
                                                </div>
                                                <p class="text-[11px] font-medium text-teal-700 dark:text-teal-400">
                                                    {{ $mRow['character']->pivot->role ?: 'Cast Member' }}
                                                </p>
                                                <span class="inline-flex rounded bg-slate-100 px-1.5 py-0.5 text-[9px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-400">
                                                    {{ $mRow['character']->pivot->significance }}
                                                </span>

                                                @if ($mRow['character']->arcs->isNotEmpty())
                                                    <div class="mt-2 border-t border-slate-200/60 pt-2 dark:border-slate-800">
                                                        <span class="text-[10px] font-bold text-slate-400">Arc Stage:</span>
                                                        <p class="text-[11px] text-slate-600 italic dark:text-slate-300">
                                                            {{ $mRow['character']->arcs->last()->stage }}: {{ $mRow['character']->arcs->last()->title }}
                                                        </p>
                                                    </div>
                                                @endif
                                            </div>
                                        </td>

                                        {{-- Storyline Intersection Cells --}}
                                        @foreach ($storylines as $slCol)
                                            @php
                                                $cell = $mRow['storylines'][$slCol->id] ?? null;
                                                $povScenes = $cell ? $cell['scenes'] : collect();
                                            @endphp
                                            <td class="border-r border-slate-200 p-4 align-top dark:border-slate-800">
                                                @if ($povScenes->isNotEmpty())
                                                    <div class="space-y-2">
                                                        <div class="flex items-center gap-1.5 text-[11px] font-bold text-emerald-600 dark:text-emerald-400">
                                                            <i class="fa-solid fa-circle-check text-[10px]"></i>
                                                            <span>{{ $povScenes->count() }} POV {{ Str::plural('Scene', $povScenes->count()) }}</span>
                                                        </div>

                                                        <div class="space-y-1">
                                                            @foreach ($povScenes as $sc)
                                                                <div
                                                                    wire:click="selectScene({{ $sc->id }})"
                                                                    class="cursor-pointer rounded bg-slate-100 px-2 py-1 text-[11px] hover:bg-teal-100 dark:bg-slate-800 dark:hover:bg-teal-950/60"
                                                                >
                                                                    <p class="truncate font-medium text-slate-800 dark:text-slate-200">
                                                                        {{ $sc->title ?: 'Untitled Scene' }}
                                                                    </p>
                                                                    <p class="text-[9px] text-slate-400">
                                                                        {{ $sc->chapter->title ?? '' }}
                                                                    </p>
                                                                </div>
                                                            @endforeach
                                                        </div>
                                                    </div>
                                                @else
                                                    <div class="text-[11px] text-slate-300 italic dark:text-slate-700">
                                                        No POV appearances
                                                    </div>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @else
                <div class="surface-card p-12 text-center text-slate-500">
                    <i class="fa-solid fa-table-cells mb-3 text-4xl text-slate-300 dark:text-slate-700"></i>
                    <h4 class="font-display text-lg font-bold text-slate-700 dark:text-slate-300">
                        Matrix Requires Both Characters and Storylines
                    </h4>
                    <p class="mx-auto mt-1 max-w-sm text-xs text-slate-400">
                        Add characters and storylines to this novel to generate a live progression matrix mapping
                        character arcs against parallel plot threads.
                    </p>
                </div>
            @endif
        </div>
    @endif

    {{-- TAB 7: WORLD & SETTINGS (OVERHAULED WORLDBUILDING WIKI & SETTING MANAGER) --}}
    @if ($activeTab === 'world')
        <div class="space-y-6">
            {{-- Header Actions --}}
            <div class="surface-card flex flex-col justify-between gap-4 p-5 sm:flex-row sm:items-center">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-teal-100 text-teal-700 dark:bg-teal-900/50 dark:text-teal-300">
                            <i class="fa-solid fa-earth-americas text-sm"></i>
                        </span>
                        <h2 class="font-display text-2xl font-bold">Worldbuilding Wiki & Settings</h2>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">
                        Manage hierarchical locations, cultures, species, factions, and relics linked to your manuscript
                        and franchise canon.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($franchiseSettings->isNotEmpty())
                        <x-atoms.button
                            type="button"
                            wire:click="$set('showAttachSettingModal', true)"
                            variant="secondary"
                            icon="fa-link"
                        >
                            Link Franchise Location
                        </x-atoms.button>
                    @endif

                    <x-atoms.button
                        type="button"
                        wire:click="$set('showNewSettingModal', true)"
                        variant="primary"
                        icon="fa-plus"
                    >
                        New Location
                    </x-atoms.button>

                    <x-atoms.button
                        type="button"
                        wire:click="$set('showNewWorldEntityModal', true)"
                        variant="secondary"
                        icon="fa-book-bookmark"
                    >
                        New Lore Record
                    </x-atoms.button>
                </div>
            </div>

            {{-- Category Filter Navigation Bar --}}
            <div class="surface-card p-3">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex flex-wrap items-center gap-1.5">
                        @php
                            $wCategories = [
                                ['id' => 'settings', 'label' => 'Locations', 'icon' => 'fa-location-dot', 'count' => $worldCounts['settings']],
                                ['id' => 'cultures', 'label' => 'Cultures', 'icon' => 'fa-users-line', 'count' => $worldCounts['cultures']],
                                ['id' => 'species', 'label' => 'Species', 'icon' => 'fa-dna', 'count' => $worldCounts['species']],
                                ['id' => 'languages', 'label' => 'Languages', 'icon' => 'fa-language', 'count' => $worldCounts['languages']],
                                ['id' => 'religions', 'label' => 'Religions', 'icon' => 'fa-star-and-crescent', 'count' => $worldCounts['religions']],
                                ['id' => 'organizations', 'label' => 'Factions', 'icon' => 'fa-shield-halved', 'count' => $worldCounts['organizations']],
                                ['id' => 'items', 'label' => 'Artifacts & Items', 'icon' => 'fa-gem', 'count' => $worldCounts['items']],
                                ['id' => 'technologies', 'label' => 'Tech Systems', 'icon' => 'fa-microchip', 'count' => $worldCounts['technologies']],
                                ['id' => 'magic_systems', 'label' => 'Magic Systems', 'icon' => 'fa-wand-sparkles', 'count' => $worldCounts['magic_systems']],
                            ];
                        @endphp
                        @foreach ($wCategories as $wCat)
                            <button
                                type="button"
                                wire:click="setWorldCategory('{{ $wCat['id'] }}')"
                                class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-medium transition {{ $worldCategory === $wCat['id'] ? 'bg-teal-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700' }}"
                            >
                                <i class="fa-solid {{ $wCat['icon'] }} text-[11px]"></i>
                                <span>{{ $wCat['label'] }}</span>
                                <span class="rounded-full px-1 text-[10px] {{ $worldCategory === $wCat['id'] ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-600 dark:bg-slate-700 dark:text-slate-300' }}">
                                    {{ $wCat['count'] }}
                                </span>
                            </button>
                        @endforeach
                    </div>

                    {{-- Search Input --}}
                    <div class="relative min-w-[200px]">
                        <i class="fa-solid fa-magnifying-glass absolute top-2.5 left-3 text-xs text-slate-400"></i>
                        <input
                            type="text"
                            wire:model.live.debounce.300ms="worldSearch"
                            placeholder="Filter entries..."
                            class="field-input py-1 pl-8 text-xs"
                        />
                    </div>
                </div>
            </div>

            {{-- CATEGORY 1: LOCATIONS & SETTINGS (MASTER-DETAIL WORKSPACE) --}}
            @if ($worldCategory === 'settings')
                <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                    {{-- Left: Settings List (4 Cols) --}}
                    <div class="space-y-4 lg:col-span-4">
                        <div class="surface-card space-y-3 p-4">
                            <h4 class="text-xs font-bold tracking-wider text-slate-400 uppercase">
                                Novel Settings & Locations ({{ $settings->count() }})
                            </h4>

                            <div class="max-h-[650px] divide-y divide-slate-100 overflow-y-auto dark:divide-slate-800">
                                @forelse ($settings as $setItem)
                                    @php
                                        $isSelected = $selectedSettingId === $setItem->id;
                                        $sceneCount = ($scenesGroupedBySetting[$setItem->id] ?? collect())->count();
                                    @endphp
                                    <div
                                        wire:click="selectSetting({{ $setItem->id }})"
                                        class="cursor-pointer p-3 transition rounded-xl my-1 flex items-start justify-between gap-3 {{ $isSelected ? 'bg-teal-50/80 border border-teal-200 dark:bg-teal-950/40 dark:border-teal-800' : 'hover:bg-slate-50 dark:hover:bg-slate-900/60' }}"
                                    >
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-center gap-2">
                                                <h4 class="truncate text-sm font-bold text-slate-900 dark:text-slate-100">
                                                    {{ $setItem->name }}
                                                </h4>
                                                @if ($setItem->parent)
                                                    <span class="truncate text-[10px] text-slate-400">in {{ $setItem->parent->name }}</span>
                                                @endif
                                            </div>
                                            <div class="mt-1 flex items-center gap-2">
                                                <span class="inline-flex items-center rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-400">
                                                    {{ is_object($setItem->setting_type) ? $setItem->setting_type->value : ($setItem->setting_type ?: 'Location') }}
                                                </span>
                                                <span class="text-[10px] text-slate-400">
                                                    {{ $sceneCount }} {{ Str::plural('scene', $sceneCount) }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <div class="py-8 text-center text-xs text-slate-500">
                                        <i class="fa-solid fa-map-location-dot mb-2 text-2xl text-slate-300"></i>
                                        <p>No locations linked to this novel.</p>
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    {{-- Right: Location Dossier & Scene Integrations (8 Cols) --}}
                    <div class="lg:col-span-8">
                        @if ($selectedSetting)
                            <div class="surface-card space-y-6 p-5 sm:p-7">
                                {{-- Header --}}
                                <div class="flex flex-col justify-between gap-4 border-b border-slate-200/80 pb-5 sm:flex-row sm:items-center dark:border-slate-800">
                                    <div>
                                        <div class="flex items-center gap-3">
                                            <h3 class="font-display text-2xl font-bold text-slate-900 dark:text-slate-100">
                                                {{ $selectedSetting->name }}
                                            </h3>
                                            <span class="rounded-full bg-teal-100 px-2.5 py-0.5 text-xs font-semibold text-teal-800 dark:bg-teal-900/50 dark:text-teal-300">
                                                {{ is_object($selectedSetting->setting_type) ? $selectedSetting->setting_type->value : ($selectedSetting->setting_type ?: 'Location') }}
                                            </span>
                                        </div>
                                        @if ($selectedSetting->parent)
                                            <p class="mt-0.5 text-xs text-slate-400">
                                                Parent Region: <strong>{{ $selectedSetting->parent->name }}</strong>
                                            </p>
                                        @endif
                                    </div>

                                    <div class="flex items-center gap-2">
                                        <button
                                            type="button"
                                            wire:click="detachSetting({{ $selectedSetting->id }})"
                                            wire:confirm="Unlink {{ $selectedSetting->name }} from this novel? Canonical franchise record will remain preserved."
                                            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-600 transition hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                                        >
                                            <i class="fa-solid fa-link-slash text-[10px]"></i>
                                            <span>Unlink from Novel</span>
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="deleteSetting({{ $selectedSetting->id }})"
                                            wire:confirm="Permanently delete {{ $selectedSetting->name }} across the entire franchise?"
                                            class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-medium text-rose-600 transition hover:bg-rose-50 dark:border-rose-900 dark:text-rose-400 dark:hover:bg-rose-950/40"
                                        >
                                            <i class="fa-solid fa-trash-can text-[10px]"></i>
                                            <span>Delete Canon</span>
                                        </button>
                                    </div>
                                </div>

                                {{-- Edit Location Form --}}
                                <div class="space-y-4">
                                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                        <div class="space-y-1">
                                            <x-atoms.label>Setting / Location Name</x-atoms.label>
                                            <input
                                                type="text"
                                                wire:model.defer="settingName"
                                                class="field-input text-sm"
                                            />
                                            @error('settingName')
                                                <p class="text-xs text-rose-500">{{ $message }}</p>
                                            @enderror
                                        </div>

                                        <div class="space-y-1">
                                            <x-atoms.label>Setting Scale / Type</x-atoms.label>
                                            <select wire:model.defer="settingType" class="field-input text-sm">
                                                @foreach (App\Enums\SettingType::cases() as $stType)
                                                    <option value="{{ $stType->value }}">{{ $stType->value }}</option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <div class="space-y-1 sm:col-span-2">
                                            <x-atoms.label>Parent Location (Hierarchy)</x-atoms.label>
                                            <select wire:model.defer="settingParentId" class="field-input text-sm">
                                                <option value="">None (Top-Level World / Domain)</option>
                                                @foreach ($settings->where('id', '!=', $selectedSetting->id) as $potentialParent)
                                                    <option value="{{ $potentialParent->id }}">
                                                        {{ $potentialParent->name }} ({{ is_object($potentialParent->setting_type) ? $potentialParent->setting_type->value : $potentialParent->setting_type }})
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>

                                    <div class="space-y-1">
                                        <x-atoms.label>Brief Summary</x-atoms.label>
                                        <textarea
                                            wire:model.defer="settingSummary"
                                            rows="2"
                                            class="field-input text-sm"
                                            placeholder="Atmospheric hook, key visual impression..."
                                        ></textarea>
                                    </div>

                                    <div class="space-y-1">
                                        <x-atoms.label>Comprehensive Lore & Physical Description</x-atoms.label>
                                        <textarea
                                            wire:model.defer="settingDescription"
                                            rows="5"
                                            class="field-input text-sm"
                                            placeholder="Geography, architecture, sensory details, hazards, historical legacy..."
                                        ></textarea>
                                    </div>

                                    <div class="flex justify-end pt-2">
                                        <x-atoms.button
                                            type="button"
                                            wire:click="updateSetting"
                                            variant="primary"
                                            icon="fa-floppy-disk"
                                        >
                                            Save Location Details
                                        </x-atoms.button>
                                    </div>
                                </div>

                                {{-- Attributes & Lore Factors --}}
                                <div class="space-y-4 border-t border-slate-200/80 pt-5 dark:border-slate-800">
                                    <h4 class="font-display flex items-center justify-between text-base font-bold text-slate-900 dark:text-slate-100">
                                        <span
                                            ><i class="fa-solid fa-list-check mr-2 text-teal-600"></i>Location
                                            Attributes</span>
                                    </h4>

                                    {{-- Add Attribute Inline --}}
                                    <div class="space-y-2 rounded-xl border border-slate-200/80 bg-slate-50/70 p-3 dark:border-slate-800 dark:bg-slate-900/60">
                                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                                            <div>
                                                <input
                                                    type="text"
                                                    wire:model.defer="newAttributeName"
                                                    class="field-input text-xs"
                                                    placeholder="Attribute (e.g. Climate, Population)"
                                                />
                                                @error('newAttributeName')
                                                    <p class="mt-0.5 text-xs text-rose-500">{{ $message }}</p>
                                                @enderror
                                            </div>
                                            <div class="flex items-center gap-2 sm:col-span-2">
                                                <input
                                                    type="text"
                                                    wire:model.defer="newAttributeValue"
                                                    class="field-input text-xs"
                                                    placeholder="Value (e.g. Subterranean permafrost, ~45,000 miners)"
                                                />
                                                <x-atoms.button
                                                    type="button"
                                                    wire:click="addSettingAttribute"
                                                    variant="primary"
                                                    size="sm"
                                                    icon="fa-plus"
                                                >
                                                    Add
                                                </x-atoms.button>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                        @forelse ($selectedSetting->attributes as $attr)
                                            <div class="flex items-center justify-between rounded-lg border border-slate-200/80 p-2.5 text-xs dark:border-slate-800 dark:bg-slate-900/40">
                                                <div>
                                                    <span class="font-bold text-slate-800 dark:text-slate-200">{{ $attr->attribute_name }}:</span>
                                                    <span class="ml-1 text-slate-600 dark:text-slate-400">{{ $attr->attribute_value }}</span>
                                                </div>
                                                <button
                                                    type="button"
                                                    wire:click="deleteSettingAttribute({{ $attr->id }})"
                                                    class="ml-2 text-slate-400 hover:text-rose-500"
                                                >
                                                    <i class="fa-solid fa-times"></i>
                                                </button>
                                            </div>
                                        @empty
                                            <p class="col-span-full text-[11px] text-slate-400 italic">
                                                No custom attributes recorded for this location yet.
                                            </p>
                                        @endforelse
                                    </div>
                                </div>

                                {{-- Connected Manuscript Scenes --}}
                                <div class="space-y-3 border-t border-slate-200/80 pt-5 dark:border-slate-800">
                                    <h4 class="font-display text-base font-bold text-slate-900 dark:text-slate-100">
                                        <i class="fa-solid fa-clapperboard mr-2 text-teal-600"></i>Manuscript Scenes Set
                                        Here
                                    </h4>

                                    @php
                                        $settingScenes = $scenesGroupedBySetting[$selectedSetting->id] ?? collect();
                                    @endphp

                                    <div class="space-y-2">
                                        @forelse ($settingScenes as $scItem)
                                            <div class="surface-card flex items-center justify-between p-3">
                                                <div>
                                                    <span class="text-xs font-semibold text-teal-600 dark:text-teal-400">
                                                        {{ $scItem->chapter->title ?? 'Chapter' }}:
                                                    </span>
                                                    <span class="ml-1 text-sm font-bold text-slate-900 dark:text-slate-100">
                                                        {{ $scItem->title ?: 'Untitled Scene' }}
                                                    </span>
                                                    <p class="mt-0.5 text-xs text-slate-400">
                                                        Status: {{ ucfirst($scItem->status) }} &bull; {{ $scItem->word_count }} words
                                                    </p>
                                                </div>
                                                <button
                                                    type="button"
                                                    wire:click="selectScene({{ $scItem->id }})"
                                                    class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-medium text-slate-700 transition hover:bg-teal-600 hover:text-white dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-teal-600"
                                                >
                                                    <i class="fa-solid fa-pen-nib text-[10px]"></i>
                                                    <span>Open in Editor</span>
                                                </button>
                                            </div>
                                        @empty
                                            <div class="rounded-xl border border-dashed border-slate-300 p-6 text-center text-xs text-slate-500 dark:border-slate-700">
                                                <p>No scenes currently set in {{ $selectedSetting->name }}.</p>
                                                <p class="mt-1 text-[11px] text-slate-400">
                                                    Assign locations using the Manuscript Editor sidebar.
                                                </p>
                                            </div>
                                        @endforelse
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="surface-card flex flex-col items-center justify-center p-12 text-center text-slate-500">
                                <i class="fa-solid fa-compass mb-3 text-4xl text-slate-300 dark:text-slate-700"></i>
                                <h4 class="font-display text-lg font-bold text-slate-700 dark:text-slate-300">
                                    No Location Selected
                                </h4>
                                <p class="mt-1 max-w-sm text-xs text-slate-400">
                                    Select a location on the left to inspect its physical attributes, environmental
                                    notes, and assigned scenes.
                                </p>
                            </div>
                        @endif
                    </div>
                </div>
            @else
                {{-- ENCYCLOPEDIA CATEGORIES (CULTURES, SPECIES, FACTIONS, RELICS, ARCANUM, ETC.) --}}
                @php
                    $currentEntityList = match ($worldCategory) {
                        'cultures' => $cultures,
                        'species' => $species,
                        'languages' => $languages,
                        'religions' => $religions,
                        'organizations' => $organizations,
                        'items' => $items,
                        'technologies' => $technologies,
                        'magic_systems' => $magicSystems,
                        default => collect(),
                    };
                    $categoryTitle = match ($worldCategory) {
                        'cultures' => 'Cultures & Traditions',
                        'species' => 'Species & Lineages',
                        'languages' => 'Languages & Dialects',
                        'religions' => 'Religions & Cosmologies',
                        'organizations' => 'Organizations & Factions',
                        'items' => 'Items & Relics',
                        'technologies' => 'Technologies & Inventions',
                        'magic_systems' => 'Magic Systems & Powers',
                        default => 'World Records',
                    };
                @endphp

                <div class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="font-display text-xl font-bold text-slate-900 dark:text-slate-100">
                            {{ $categoryTitle }} ({{ $currentEntityList->count() }})
                        </h3>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        @forelse ($currentEntityList as $entry)
                            <div class="surface-card flex flex-col justify-between space-y-3 p-5">
                                <div>
                                    <div class="flex items-start justify-between gap-2">
                                        <h4 class="text-base font-bold text-slate-900 dark:text-slate-100">
                                            {{ $entry->name }}
                                        </h4>
                                        <button
                                            type="button"
                                            wire:click="deleteWorldEntity('{{ rtrim($worldCategory, 's') }}', {{ $entry->id }})"
                                            wire:confirm="Delete {{ $entry->name }} from franchise lore?"
                                            class="p-1 text-slate-400 hover:text-rose-500"
                                        >
                                            <i class="fa-solid fa-trash-can text-xs"></i>
                                        </button>
                                    </div>
                                    @if ($entry->slug)
                                        <span class="font-mono text-[10px] tracking-wider text-slate-400 uppercase">{{ $entry->slug }}</span>
                                    @endif
                                    <p class="mt-2 text-xs leading-relaxed text-slate-600 dark:text-slate-300">
                                        {{ $entry->description ?: 'No detailed lore notes entered.' }}
                                    </p>
                                </div>
                                <div class="border-t border-slate-100 pt-2 text-[10px] text-slate-400 dark:border-slate-800">
                                    <span>Franchise Canon Entity</span>
                                </div>
                            </div>
                        @empty
                            <div class="col-span-full">
                                <x-molecules.empty-state
                                    title="No records found"
                                    description="Expand your fictional realm by adding new worldbuilding lore."
                                    icon="fa-book-bookmark"
                                />
                            </div>
                        @endforelse
                    </div>
                </div>
            @endif
        </div>
    @endif

    {{-- TAB: TIMELINE & CHRONOLOGY SEQUENCER --}}
    @if ($activeTab === 'timeline')
        <div class="space-y-6">
            {{-- Header Actions --}}
            <div class="surface-card flex flex-col justify-between gap-4 p-5 sm:flex-row sm:items-center">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-teal-100 text-teal-700 dark:bg-teal-900/50 dark:text-teal-300">
                            <i class="fa-solid fa-clock-rotate-left text-sm"></i>
                        </span>
                        <h2 class="font-display text-2xl font-bold">Timeline & Chronology Sequencer</h2>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">
                        Order in-universe historical milestones, story arcs, and scene events chronologically, separate
                        from manuscript reading order.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <x-atoms.button
                        type="button"
                        wire:click="$set('showNewTimelineModal', true)"
                        variant="secondary"
                        icon="fa-plus"
                    >
                        New Timeline
                    </x-atoms.button>

                    @if ($selectedTimeline)
                        <x-atoms.button
                            type="button"
                            wire:click="$set('showNewEventModal', true)"
                            variant="primary"
                            icon="fa-calendar-plus"
                        >
                            Add Event
                        </x-atoms.button>

                        @if ($franchiseEvents->isNotEmpty())
                            <x-atoms.button
                                type="button"
                                wire:click="$set('showAttachEventModal', true)"
                                variant="secondary"
                                icon="fa-link"
                            >
                                Link Canon Event
                            </x-atoms.button>
                        @endif
                    @endif
                </div>
            </div>

            {{-- Timeline Bar: Selector & Scope Filter --}}
            <div class="surface-card space-y-3 p-4">
                <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                    {{-- Timeline Selector Pills --}}
                    <div class="flex flex-wrap items-center gap-2">
                        <div class="inline-flex rounded-lg border border-slate-200 bg-slate-50 p-1 dark:border-slate-800 dark:bg-slate-900">
                            <button
                                type="button"
                                wire:click="setTimelineScope('novel')"
                                class="rounded-md px-2.5 py-1 text-xs font-semibold transition {{ $timelineScope === 'novel' ? 'bg-teal-600 text-white' : 'text-slate-600 dark:text-slate-400' }}"
                            >
                                Novel Timelines
                            </button>
                            <button
                                type="button"
                                wire:click="setTimelineScope('franchise')"
                                class="rounded-md px-2.5 py-1 text-xs font-semibold transition {{ $timelineScope === 'franchise' ? 'bg-teal-600 text-white' : 'text-slate-600 dark:text-slate-400' }}"
                            >
                                Franchise Canon
                            </button>
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5">
                            @foreach ($timelines as $tLine)
                                <button
                                    type="button"
                                    wire:click="selectTimeline({{ $tLine->id }})"
                                    class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-medium transition {{ $selectedTimelineId === $tLine->id ? 'bg-teal-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700' }}"
                                >
                                    <i class="fa-solid fa-timeline text-[10px]"></i>
                                    <span>{{ $tLine->name }}</span>
                                    <span class="rounded-full px-1 text-[10px] {{ $selectedTimelineId === $tLine->id ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-600 dark:bg-slate-700 dark:text-slate-300' }}">
                                        {{ $tLine->events_count }}
                                    </span>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    {{-- Search & Importance Filter Controls --}}
                    <div class="flex items-center gap-2">
                        <div class="relative min-w-[160px]">
                            <i class="fa-solid fa-magnifying-glass absolute top-2.5 left-3 text-xs text-slate-400"></i>
                            <input
                                type="text"
                                wire:model.live.debounce.300ms="timelineSearch"
                                placeholder="Search events..."
                                class="field-input py-1 pl-8 text-xs"
                            />
                        </div>

                        <select wire:model.live="timelineImportanceFilter" class="field-input py-1 text-xs">
                            <option value="all">All Importance</option>
                            <option value="major">Major Milestones</option>
                            <option value="normal">Normal Events</option>
                            <option value="minor">Minor Beats</option>
                        </select>

                        <button
                            type="button"
                            wire:click="$set('timelineSortDirection', '{{ $timelineSortDirection === 'asc' ? 'desc' : 'asc' }}')"
                            class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-medium text-slate-600 hover:bg-slate-100 dark:border-slate-800 dark:text-slate-300 dark:hover:bg-slate-800"
                            title="Toggle Chronological Direction"
                        >
                            <i class="fa-solid {{ $timelineSortDirection === 'asc' ? 'fa-arrow-down-short-wide' : 'fa-arrow-up-wide-short' }}"></i>
                            <span>{{ strtoupper($timelineSortDirection) }}</span>
                        </button>
                    </div>
                </div>

                {{-- Selected Timeline Details Bar --}}
                @if ($selectedTimeline)
                    <div class="flex flex-col justify-between gap-2 border-t border-slate-100 pt-3 text-xs sm:flex-row sm:items-center dark:border-slate-800">
                        <div class="flex items-center gap-2">
                            <span class="font-bold text-slate-700 dark:text-slate-200">{{ $selectedTimeline->name }}</span>
                            <span class="text-slate-400">&bull;</span>
                            <span class="text-slate-500">{{ $selectedTimeline->description ?: 'No timeline description entered.' }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                wire:click="$set('showEditTimelineModal', true)"
                                class="text-xs text-slate-400 hover:text-teal-600"
                            >
                                <i class="fa-solid fa-pen mr-1 text-[10px]"></i>Edit Timeline
                            </button>
                            <button
                                type="button"
                                wire:click="deleteTimeline({{ $selectedTimeline->id }})"
                                wire:confirm="Delete this timeline? Events and manuscript scenes will remain preserved."
                                class="text-xs text-slate-400 hover:text-rose-500"
                            >
                                <i class="fa-solid fa-trash-can mr-1 text-[10px]"></i>Delete
                            </button>
                        </div>
                    </div>
                @endif
            </div>

            {{-- Main Chronology Content --}}
            @if ($selectedTimeline)
                <div class="space-y-4">
                    {{-- Visual Chronological Axis & Event Cards --}}
                    <div class="relative space-y-6 pl-6 before:absolute before:top-3 before:bottom-0 before:left-2.5 before:w-0.5 before:bg-slate-200 dark:before:bg-slate-800">
                        @forelse ($timelineEvents as $tEvent)
                            @php
                                $badgeColor = match ($tEvent->importance) {
                                    'major' => 'bg-rose-500 text-white',
                                    'minor' => 'bg-slate-300 text-slate-700 dark:bg-slate-700 dark:text-slate-300',
                                    default => 'bg-teal-600 text-white',
                                };
                                $cardBorder = match ($tEvent->importance) {
                                    'major' => 'border-l-4 border-l-rose-500',
                                    default => 'border-l-4 border-l-teal-600',
                                };
                            @endphp

                            <div class="group relative">
                                {{-- Chronology Node Dot --}}
                                <div class="absolute top-4.5 -left-[27px] h-3.5 w-3.5 rounded-full border-2 border-white bg-teal-600 dark:border-slate-950"></div>

                                {{-- Event Card --}}
                                <div class="surface-card {{ $cardBorder }} p-4.5 space-y-3 transition hover:shadow-md">
                                    <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-start">
                                        <div class="space-y-1">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 font-mono text-xs font-bold tracking-wide text-slate-800 dark:bg-slate-800 dark:text-slate-200">
                                                    <i class="fa-regular fa-calendar mr-1.5 text-[10px] text-teal-600"></i>
                                                    {{ $tEvent->date_label }}
                                                </span>

                                                <span class="rounded px-1.5 py-0.2 text-[10px] font-bold uppercase tracking-wider {{ $badgeColor }}">
                                                    {{ $tEvent->importance }}
                                                </span>

                                                @if ($tEvent->storyline)
                                                    <span
                                                        class="inline-flex items-center gap-1 rounded px-1.5 py-0.5 text-[10px] font-bold text-white"
                                                        style="background-color: {{ $tEvent->storyline->color }}"
                                                    >
                                                        <i class="fa-solid fa-diagram-project text-[9px]"></i>
                                                        {{ $tEvent->storyline->title }}
                                                    </span>
                                                @endif
                                            </div>

                                            <h3 class="font-display text-base font-bold text-slate-900 dark:text-slate-100">
                                                {{ $tEvent->event->name }}
                                            </h3>
                                        </div>

                                        {{-- Actions & Ordering --}}
                                        <div class="flex shrink-0 items-center gap-1">
                                            <button
                                                type="button"
                                                wire:click="moveTimelineEvent({{ $tEvent->id }}, 'up')"
                                                class="rounded p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800"
                                                title="Move Earlier"
                                            >
                                                <i class="fa-solid fa-chevron-up text-xs"></i>
                                            </button>
                                            <button
                                                type="button"
                                                wire:click="moveTimelineEvent({{ $tEvent->id }}, 'down')"
                                                class="rounded p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800"
                                                title="Move Later"
                                            >
                                                <i class="fa-solid fa-chevron-down text-xs"></i>
                                            </button>
                                            <button
                                                type="button"
                                                wire:click="deleteTimelineEvent({{ $tEvent->id }})"
                                                wire:confirm="Remove this event from the timeline sequence?"
                                                class="rounded p-1 text-slate-400 hover:bg-rose-50 hover:text-rose-500 dark:hover:bg-rose-950/40"
                                                title="Remove from Timeline"
                                            >
                                                <i class="fa-solid fa-trash-can text-xs"></i>
                                            </button>
                                        </div>
                                    </div>

                                    {{-- Description --}}
                                    <p class="text-xs leading-relaxed text-slate-600 dark:text-slate-300">
                                        {{ $tEvent->notes ?: ($tEvent->event->description ?: 'No detailed narrative notes for this event.') }}
                                    </p>

                                    {{-- Associated Entities & Manuscript Link --}}
                                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-2 text-xs dark:border-slate-800">
                                        <div class="flex flex-wrap items-center gap-3">
                                            {{-- Characters in Event --}}
                                            @if ($tEvent->event->characters->isNotEmpty())
                                                <div class="flex items-center gap-1 text-[11px] text-slate-500">
                                                    <i class="fa-solid fa-users text-[10px] text-teal-600"></i>
                                                    <span>{{ $tEvent->event->characters->pluck('name')->join(', ') }}</span>
                                                </div>
                                            @endif

                                            {{-- Location in Event --}}
                                            @if ($tEvent->event->locations->isNotEmpty())
                                                <div class="flex items-center gap-1 text-[11px] text-slate-500">
                                                    <i class="fa-solid fa-location-dot text-[10px] text-teal-600"></i>
                                                    <span>{{ $tEvent->event->locations->pluck('name')->join(', ') }}</span>
                                                </div>
                                            @endif
                                        </div>

                                        {{-- Linked Scene --}}
                                        @if ($tEvent->scene)
                                            <button
                                                type="button"
                                                wire:click="selectScene({{ $tEvent->scene->id }})"
                                                class="inline-flex items-center gap-1.5 rounded-lg bg-teal-50 px-2.5 py-1 text-xs font-semibold text-teal-800 transition hover:bg-teal-600 hover:text-white dark:bg-teal-950/60 dark:text-teal-300 dark:hover:bg-teal-600"
                                                title="Open associated manuscript scene in editor"
                                            >
                                                <i class="fa-solid fa-clapperboard text-[10px]"></i>
                                                <span>{{ $tEvent->scene->chapter->title ?? 'Chapter' }}: {{ $tEvent->scene->title ?: 'Scene' }} &rarr;</span>
                                            </button>
                                        @else
                                            <span class="text-[11px] text-slate-400 italic">Historical lore event (no scene)</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="surface-card p-12 text-center text-slate-500">
                                <i class="fa-solid fa-timeline mb-3 text-4xl text-slate-300 dark:text-slate-700"></i>
                                <h4 class="font-display text-lg font-bold text-slate-700 dark:text-slate-300">
                                    No Events in this Timeline
                                </h4>
                                <p class="mx-auto mt-1 max-w-sm text-xs text-slate-400">
                                    Click "Add Event" to record historical turning points, battles, or pivotal moments,
                                    or link existing canon events.
                                </p>
                            </div>
                        @endforelse
                    </div>
                </div>
            @else
                <div class="surface-card p-12 text-center text-slate-500">
                    <i class="fa-solid fa-clock-rotate-left mb-3 text-4xl text-slate-300 dark:text-slate-700"></i>
                    <h4 class="font-display text-lg font-bold text-slate-700 dark:text-slate-300">
                        No Timeline Created Yet
                    </h4>
                    <p class="mx-auto mt-1 max-w-sm text-xs text-slate-400">
                        Create a timeline to organize your fictional history, major story beats, and scene chronology.
                    </p>
                    <div class="mt-4">
                        <x-atoms.button
                            type="button"
                            wire:click="$set('showNewTimelineModal', true)"
                            variant="primary"
                            icon="fa-plus"
                        >
                            Create First Timeline
                        </x-atoms.button>
                    </div>
                </div>
            @endif
        </div>
    @endif

    {{-- TAB 8: METADATA & GOALS --}}
    @if ($activeTab === 'infos')
        <div class="surface-card mx-auto max-w-3xl space-y-6 p-5 sm:p-7">
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h2 class="font-display text-2xl font-bold">Book Metadata & Goals</h2>
                    <p class="text-xs text-slate-500">
                        Configure book details, series sequence, and word count targets.
                    </p>
                </div>
                <x-atoms.button type="button" wire:click="saveBookInfo" variant="primary" icon="fa-floppy-disk">
                    Save Info
                </x-atoms.button>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <x-atoms.label class="mb-1 text-xs font-bold tracking-wider text-slate-500 uppercase">
                        Book Title</x-atoms.label>
                    <input type="text" wire:model.defer="novelTitle" class="field-input" />
                </div>

                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold tracking-wider text-slate-500 uppercase">
                        Subtitle</x-atoms.label>
                    <input type="text" wire:model.defer="novelSubtitle" class="field-input" />
                </div>

                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold tracking-wider text-slate-500 uppercase">
                        Author Name</x-atoms.label>
                    <input type="text" wire:model.defer="novelAuthor" class="field-input" />
                </div>

                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold tracking-wider text-slate-500 uppercase">
                        Series Name</x-atoms.label>
                    <input type="text" wire:model.defer="novelSeries" class="field-input" />
                </div>

                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold tracking-wider text-slate-500 uppercase">
                        Volume #</x-atoms.label>
                    <input type="number" wire:model.defer="novelVolume" class="field-input" />
                </div>

                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold tracking-wider text-slate-500 uppercase">
                        Genre</x-atoms.label>
                    <input type="text" wire:model.defer="novelGenre" class="field-input" />
                </div>

                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold tracking-wider text-slate-500 uppercase">
                        Target Word Count</x-atoms.label>
                    <input type="number" wire:model.defer="novelTargetWords" class="field-input" />
                </div>

                <div class="sm:col-span-2">
                    <x-atoms.label class="mb-1 text-xs font-bold tracking-wider text-slate-500 uppercase">
                        Backcover Blurb</x-atoms.label>
                    <textarea wire:model.defer="novelBlurb" rows="4" class="field-input"></textarea>
                </div>
            </div>
        </div>
    @endif

    {{-- TAB 9: IMPORT / EXPORT ENGINE --}}
    @if ($activeTab === 'export')
        <div class="space-y-6">
            {{-- TOP ROW: MANUSCRIPT EXPORT & IMPORT --}}
            <div class="grid gap-6 lg:grid-cols-2">
                {{-- EXPORT MANUSCRIPT CARD --}}
                <div class="surface-card flex flex-col justify-between space-y-6 p-5 sm:p-6">
                    <div class="space-y-4">
                        <div>
                            <h2 class="font-display flex items-center gap-2 text-2xl font-bold">
                                <i class="fa-solid fa-file-export text-teal-600"></i> Export Manuscript
                            </h2>
                            <p class="mt-1 text-xs text-slate-500">
                                Compile and download your manuscript in standard publishing and text formats.
                            </p>
                        </div>

                        <div>
                            <x-atoms.label class="mb-2 text-xs font-bold tracking-wider text-slate-500 uppercase">
                                Format</x-atoms.label>
                            <div class="grid grid-cols-2 gap-3">
                                <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 p-3 transition hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-900 {{ $exportFormat === 'markdown' ? 'border-teal-500 ring-1 ring-teal-500' : '' }}">
                                    <input
                                        type="radio"
                                        wire:model.live="exportFormat"
                                        value="markdown"
                                        class="text-teal-600"
                                    />
                                    <span class="text-xs font-bold">Markdown (.md)</span>
                                </label>
                                <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 p-3 transition hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-900 {{ $exportFormat === 'txt' ? 'border-teal-500 ring-1 ring-teal-500' : '' }}">
                                    <input
                                        type="radio"
                                        wire:model.live="exportFormat"
                                        value="txt"
                                        class="text-teal-600"
                                    />
                                    <span class="text-xs font-bold">Plain Text (.txt)</span>
                                </label>
                                <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 p-3 transition hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-900 {{ $exportFormat === 'html' ? 'border-teal-500 ring-1 ring-teal-500' : '' }}">
                                    <input
                                        type="radio"
                                        wire:model.live="exportFormat"
                                        value="html"
                                        class="text-teal-600"
                                    />
                                    <span class="text-xs font-bold">HTML Book (.html)</span>
                                </label>
                                <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 p-3 transition hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-900 {{ $exportFormat === 'docx' ? 'border-teal-500 ring-1 ring-teal-500' : '' }}">
                                    <input
                                        type="radio"
                                        wire:model.live="exportFormat"
                                        value="docx"
                                        class="text-teal-600"
                                    />
                                    <span class="text-xs font-bold">MS Word (.doc)</span>
                                </label>
                            </div>
                        </div>

                        <div>
                            <x-atoms.label class="mb-2 text-xs font-bold tracking-wider text-slate-500 uppercase">
                                Scope</x-atoms.label>
                            <div class="flex gap-4 text-xs">
                                <label class="flex cursor-pointer items-center gap-2">
                                    <input
                                        type="radio"
                                        wire:model.live="exportScope"
                                        value="all"
                                        class="text-teal-600"
                                    />
                                    <span>Entire Manuscript</span>
                                </label>
                                <label class="flex cursor-pointer items-center gap-2">
                                    <input
                                        type="radio"
                                        wire:model.live="exportScope"
                                        value="selected"
                                        class="text-teal-600"
                                    />
                                    <span>Select Chapters</span>
                                </label>
                            </div>

                            @if ($exportScope === 'selected')
                                <div class="mt-3 max-h-36 space-y-1.5 overflow-y-auto rounded-xl border border-slate-200 p-3 dark:border-slate-800">
                                    @foreach ($allChapters as $ch)
                                        <label class="flex cursor-pointer items-center gap-2 text-xs">
                                            <input
                                                type="checkbox"
                                                wire:model.live="exportChapterIds"
                                                value="{{ $ch->id }}"
                                                class="rounded text-teal-600"
                                            />
                                            <span>{{ $ch->title }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <div class="space-y-2 border-t border-slate-200 pt-3 dark:border-slate-800">
                            <label class="flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300">
                                <x-atoms.checkbox wire:model.live="exportIncludeTitlePage" />
                                Include title page & author header
                            </label>
                            <label class="flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300">
                                <x-atoms.checkbox wire:model.live="exportIncludeTitles" />
                                Include individual scene titles as sub-headings
                            </label>
                            <label class="flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300">
                                <x-atoms.checkbox wire:model.live="exportIncludeNumbering" />
                                Auto-prefix chapter numbers (Chapter 1, Chapter 2...)
                            </label>
                            <label class="flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300">
                                <x-atoms.checkbox wire:model.live="exportIncludeSummary" />
                                Include novel blurb / synopsis
                            </label>
                        </div>
                    </div>

                    <x-atoms.button
                        type="button"
                        wire:click="handleExport"
                        variant="primary"
                        icon="fa-download"
                        full="true"
                    >
                        Download Manuscript
                    </x-atoms.button>
                </div>

                {{-- IMPORT MANUSCRIPT CARD --}}
                <div class="surface-card flex flex-col justify-between space-y-6 p-5 sm:p-6">
                    <div class="space-y-4">
                        <div>
                            <h2 class="font-display flex items-center gap-2 text-2xl font-bold">
                                <i class="fa-solid fa-file-import text-teal-600"></i> Import Manuscript
                            </h2>
                            <p class="mt-1 text-xs text-slate-500">
                                Import chapters and scenes from existing Markdown (.md) or Text (.txt) documents.
                            </p>
                        </div>

                        <div class="rounded-xl border-2 border-dashed border-slate-300 p-5 text-center dark:border-slate-700">
                            <input type="file" wire:model="importFile" accept=".txt,.md" class="text-xs" />
                            <p class="mt-2 text-xs text-slate-400">
                                Automatically detects <code class="font-mono"># Chapter</code> headings and
                                <code class="font-mono">* * *</code> scene breaks.
                            </p>
                        </div>

                        @error('importFile')
                            <span class="text-xs font-bold text-rose-600">{{ $message }}</span>
                        @enderror

                        @if ($manuscriptPreview)
                            <div class="space-y-3 rounded-xl border border-teal-200 bg-teal-50/50 p-4 dark:border-teal-900/50 dark:bg-teal-950/20">
                                <div class="flex items-center justify-between">
                                    <h4 class="text-xs font-bold text-teal-800 dark:text-teal-300">
                                        Extraction Preview
                                    </h4>
                                    <span class="text-[11px] text-slate-500">{{ $manuscriptPreview['filename'] }}</span>
                                </div>
                                <div class="grid grid-cols-3 gap-2 text-center text-xs">
                                    <div class="rounded-lg bg-white p-2 shadow-xs dark:bg-slate-800">
                                        <div class="font-bold text-teal-600">
                                            {{ $manuscriptPreview['chapter_count'] }}
                                        </div>
                                        <div class="text-[10px] text-slate-400 uppercase">Chapters</div>
                                    </div>
                                    <div class="rounded-lg bg-white p-2 shadow-xs dark:bg-slate-800">
                                        <div class="font-bold text-teal-600">
                                            {{ $manuscriptPreview['scene_count'] }}
                                        </div>
                                        <div class="text-[10px] text-slate-400 uppercase">Scenes</div>
                                    </div>
                                    <div class="rounded-lg bg-white p-2 shadow-xs dark:bg-slate-800">
                                        <div class="font-bold text-teal-600">
                                            {{ number_format($manuscriptPreview['total_words']) }}
                                        </div>
                                        <div class="text-[10px] text-slate-400 uppercase">Words</div>
                                    </div>
                                </div>

                                <div>
                                    <x-atoms.label class="mb-1 text-[11px] font-bold tracking-wider text-slate-500 uppercase">
                                        Import Strategy</x-atoms.label>
                                    <div class="flex gap-4 text-xs">
                                        <label class="flex cursor-pointer items-center gap-2">
                                            <input
                                                type="radio"
                                                wire:model.live="importMode"
                                                value="append"
                                                class="text-teal-600"
                                            />
                                            <span>Append to existing novel</span>
                                        </label>
                                        <label class="flex cursor-pointer items-center gap-2">
                                            <input
                                                type="radio"
                                                wire:model.live="importMode"
                                                value="replace"
                                                class="text-rose-600"
                                            />
                                            <span class="font-semibold text-rose-600 dark:text-rose-400">Replace existing chapters</span>
                                        </label>
                                    </div>
                                </div>

                                <div class="flex gap-2">
                                    <x-atoms.button
                                        type="button"
                                        wire:click="commitManuscriptImport"
                                        variant="primary"
                                        size="sm"
                                        icon="fa-check"
                                    >
                                        Confirm & Import
                                    </x-atoms.button>
                                    <x-atoms.button
                                        type="button"
                                        wire:click="cancelManuscriptImport"
                                        variant="secondary"
                                        size="sm"
                                    >
                                        Cancel
                                    </x-atoms.button>
                                </div>
                            </div>
                        @else
                            <x-atoms.button
                                type="button"
                                wire:click="analyzeManuscriptFile"
                                wire:loading.attr="disabled"
                                variant="secondary"
                                icon="fa-magnifying-glass"
                                full="true"
                            >
                                Analyze & Preview File
                            </x-atoms.button>
                        @endif
                    </div>
                </div>
            </div>

            {{-- BOTTOM ROW: COMPLETE PROJECT BACKUP & RESTORE --}}
            <div class="grid gap-6 lg:grid-cols-2">
                {{-- PROJECT BACKUP CARD --}}
                <div class="surface-card flex flex-col justify-between space-y-6 p-5 sm:p-6">
                    <div class="space-y-4">
                        <div>
                            <h2 class="font-display flex items-center gap-2 text-2xl font-bold">
                                <i class="fa-solid fa-box-archive text-indigo-600"></i> Project Backup & Archive
                            </h2>
                            <p class="mt-1 text-xs text-slate-500">
                                Export a complete, standalone JSON backup containing your novel, chapters, scenes,
                                characters, worldbuilding, storylines, and chronological timelines.
                            </p>
                        </div>

                        <div class="rounded-xl border border-indigo-100 bg-indigo-50/40 p-4 text-xs text-indigo-900 dark:border-indigo-900/40 dark:bg-indigo-950/20 dark:text-indigo-200">
                            <ul class="list-inside list-disc space-y-1 text-slate-600 dark:text-slate-300">
                                <li>Preserves all 4 stages of story premise & synopses.</li>
                                <li>Maintains exact chapter & scene ordering and associations.</li>
                                <li>Includes character development profiles and novel-specific roles.</li>
                                <li>Preserves worldbuilding settings, storylines, and timeline chronologies.</li>
                                <li>Safe from credential or cross-user data leakage.</li>
                            </ul>
                        </div>
                    </div>

                    <x-atoms.button
                        type="button"
                        wire:click="handleProjectExport"
                        variant="primary"
                        icon="fa-download"
                        full="true"
                    >
                        Export Project Archive (.json)
                    </x-atoms.button>
                </div>

                {{-- PROJECT RESTORE CARD --}}
                <div class="surface-card flex flex-col justify-between space-y-6 p-5 sm:p-6">
                    <div class="space-y-4">
                        <div>
                            <h2 class="font-display flex items-center gap-2 text-2xl font-bold">
                                <i class="fa-solid fa-clock-rotate-left text-indigo-600"></i> Restore Project Archive
                            </h2>
                            <p class="mt-1 text-xs text-slate-500">
                                Restore a previously exported Novel Book Maker project archive (.json) without data
                                corruption.
                            </p>
                        </div>

                        <div class="rounded-xl border-2 border-dashed border-slate-300 p-5 text-center dark:border-slate-700">
                            <input type="file" wire:model="projectImportFile" accept=".json" class="text-xs" />
                            <p class="mt-2 text-xs text-slate-400">
                                Accepts standard <code class="font-mono">*-project-backup.json</code> files.
                            </p>
                        </div>

                        @error('projectImportFile')
                            <span class="text-xs font-bold text-rose-600">{{ $message }}</span>
                        @enderror

                        @if ($projectPreview)
                            <div class="space-y-3 rounded-xl border border-indigo-200 bg-indigo-50/50 p-4 dark:border-indigo-900/50 dark:bg-indigo-950/20">
                                <div class="flex items-center justify-between">
                                    <h4 class="text-xs font-bold text-indigo-900 dark:text-indigo-300">
                                        Archive Inspection
                                    </h4>
                                    <span class="text-[11px] font-bold text-slate-500">{{ $projectPreview['title'] }}</span>
                                </div>
                                <div class="grid grid-cols-4 gap-2 text-center text-xs">
                                    <div class="rounded-lg bg-white p-2 shadow-xs dark:bg-slate-800">
                                        <div class="font-bold text-indigo-600">
                                            {{ $projectPreview['chapter_count'] }}
                                        </div>
                                        <div class="text-[10px] text-slate-400 uppercase">Chapters</div>
                                    </div>
                                    <div class="rounded-lg bg-white p-2 shadow-xs dark:bg-slate-800">
                                        <div class="font-bold text-indigo-600">
                                            {{ $projectPreview['scene_count'] }}
                                        </div>
                                        <div class="text-[10px] text-slate-400 uppercase">Scenes</div>
                                    </div>
                                    <div class="rounded-lg bg-white p-2 shadow-xs dark:bg-slate-800">
                                        <div class="font-bold text-indigo-600">
                                            {{ $projectPreview['character_count'] }}
                                        </div>
                                        <div class="text-[10px] text-slate-400 uppercase">Characters</div>
                                    </div>
                                    <div class="rounded-lg bg-white p-2 shadow-xs dark:bg-slate-800">
                                        <div class="font-bold text-indigo-600">
                                            {{ $projectPreview['timeline_count'] }}
                                        </div>
                                        <div class="text-[10px] text-slate-400 uppercase">Timelines</div>
                                    </div>
                                </div>

                                <div>
                                    <x-atoms.label class="mb-1 text-[11px] font-bold tracking-wider text-slate-500 uppercase">
                                        Restoration Mode</x-atoms.label>
                                    <div class="flex gap-4 text-xs">
                                        <label class="flex cursor-pointer items-center gap-2">
                                            <input
                                                type="radio"
                                                wire:model.live="projectImportMode"
                                                value="merge"
                                                class="text-teal-600"
                                            />
                                            <span>Merge into current novel</span>
                                        </label>
                                        <label class="flex cursor-pointer items-center gap-2">
                                            <input
                                                type="radio"
                                                wire:model.live="projectImportMode"
                                                value="replace"
                                                class="text-rose-600"
                                            />
                                            <span class="font-semibold text-rose-600 dark:text-rose-400">Clean replacement</span>
                                        </label>
                                    </div>
                                </div>

                                <div class="flex gap-2">
                                    <x-atoms.button
                                        type="button"
                                        wire:click="commitProjectImport"
                                        variant="primary"
                                        size="sm"
                                        icon="fa-check"
                                    >
                                        Confirm & Restore
                                    </x-atoms.button>
                                    <x-atoms.button
                                        type="button"
                                        wire:click="cancelProjectImport"
                                        variant="secondary"
                                        size="sm"
                                    >
                                        Cancel
                                    </x-atoms.button>
                                </div>
                            </div>
                        @else
                            <x-atoms.button
                                type="button"
                                wire:click="analyzeProjectFile"
                                wire:loading.attr="disabled"
                                variant="secondary"
                                icon="fa-magnifying-glass"
                                full="true"
                            >
                                Inspect Archive File
                            </x-atoms.button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL: QUICK EDIT CORKBOARD CARD --}}
    @if ($showQuickEditCardModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
            <div class="surface-panel w-full max-w-lg space-y-4 p-6">
                <div class="flex items-center justify-between border-b border-slate-200 pb-3 dark:border-slate-800">
                    <h3 class="font-display text-xl font-bold">Edit Index Card</h3>
                    <x-atoms.badge :variant="$quickEditStatus" size="sm">{{ $quickEditStatus }}</x-atoms.badge>
                </div>

                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Scene Title</x-atoms.label>
                    <input type="text" wire:model.defer="quickEditTitle" class="field-input" placeholder="Title..." />
                    @error('quickEditTitle')
                        <span class="text-xs font-bold text-rose-600">{{ $message }}</span>
                    @enderror
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Status</x-atoms.label>
                        <select wire:model.defer="quickEditStatus" class="field-input py-2 text-xs">
                            <option value="idea">Idea</option>
                            <option value="outline">Outline</option>
                            <option value="draft">Draft</option>
                            <option value="revised">Revised</option>
                            <option value="finished">Finished</option>
                        </select>
                    </div>
                    <div>
                        <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">
                            Chapter Assignment</x-atoms.label>
                        <select wire:model.defer="quickEditChapterId" class="field-input py-2 text-xs">
                            @foreach ($allChapters as $ch)
                                <option value="{{ $ch->id }}">{{ $ch->title }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">
                        Scene Summary / Index Card Notes</x-atoms.label>
                    <textarea
                        wire:model.defer="quickEditSummary"
                        rows="4"
                        class="field-input text-xs"
                        placeholder="What happens in this scene..."
                    ></textarea>
                </div>

                <div class="flex items-center justify-end gap-3 border-t border-slate-200 pt-3 dark:border-slate-800">
                    <x-atoms.button
                        type="button"
                        wire:click="$set('showQuickEditCardModal', false)"
                        variant="secondary"
                    >
                        Cancel</x-atoms.button>
                    <x-atoms.button type="button" wire:click="saveQuickEditCard" variant="primary">
                        Save Changes</x-atoms.button>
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
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Chapter Title</x-atoms.label>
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
                    <x-atoms.button type="button" wire:click="$set('showNewChapterModal', false)" variant="secondary">
                        Cancel</x-atoms.button>
                    <x-atoms.button type="button" wire:click="createChapter" variant="primary">
                        Add Chapter</x-atoms.button>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL: RENAME CHAPTER --}}
    @if ($showEditChapterModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
            <div class="surface-panel w-full max-w-md space-y-4 p-6">
                <h3 class="font-display text-xl font-bold">Rename Chapter</h3>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Chapter Title</x-atoms.label>
                    <input
                        type="text"
                        wire:model.defer="editingChapterTitle"
                        wire:keydown.enter="updateChapter"
                        class="field-input"
                        autofocus
                    />
                    @error('editingChapterTitle')
                        <span class="text-xs text-rose-600">{{ $message }}</span>
                    @enderror
                </div>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <x-atoms.button type="button" wire:click="$set('showEditChapterModal', false)" variant="secondary">
                        Cancel</x-atoms.button>
                    <x-atoms.button type="button" wire:click="updateChapter" variant="primary">
                        Save Changes</x-atoms.button>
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
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Title</x-atoms.label>
                    <input
                        type="text"
                        wire:model.defer="newStorylineTitle"
                        placeholder="e.g. Main Plot: Finding the Relic"
                        class="field-input"
                    />
                </div>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Color Badge</x-atoms.label>
                    <input
                        type="color"
                        wire:model.defer="newStorylineColor"
                        class="h-10 w-full cursor-pointer rounded-lg"
                    />
                </div>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">
                        Description / Goal</x-atoms.label>
                    <textarea
                        wire:model.defer="newStorylineDescription"
                        rows="3"
                        class="field-input text-xs"
                        placeholder="What is the conflict or progression of this plot thread?"
                    ></textarea>
                </div>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <x-atoms.button type="button" wire:click="$set('showNewStorylineModal', false)" variant="secondary">
                        Cancel</x-atoms.button>
                    <x-atoms.button type="button" wire:click="createStoryline" variant="primary">
                        Create Storyline</x-atoms.button>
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
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Name</x-atoms.label>
                    <input
                        type="text"
                        wire:model.defer="newCharacterName"
                        class="field-input"
                        placeholder="Character Name"
                    />
                    @error('newCharacterName')
                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Role</x-atoms.label>
                        <input
                            type="text"
                            wire:model.defer="newCharacterRole"
                            class="field-input text-xs"
                            placeholder="e.g. Protagonist, Detective"
                        />
                        @error('newCharacterRole')
                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">
                            Significance</x-atoms.label>
                        <select wire:model.defer="newCharacterSignificance" class="field-input text-xs">
                            <option value="Main">Main Cast</option>
                            <option value="Supporting">Supporting</option>
                            <option value="Minor">Minor</option>
                            <option value="Background">Background</option>
                        </select>
                    </div>
                </div>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">
                        Short Description</x-atoms.label>
                    <textarea
                        wire:model.defer="newCharacterSummary"
                        rows="3"
                        class="field-input text-xs"
                        placeholder="Core motivation, traits..."
                    ></textarea>
                </div>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <x-atoms.button type="button" wire:click="$set('showNewCharacterModal', false)" variant="secondary">
                        Cancel</x-atoms.button>
                    <x-atoms.button type="button" wire:click="createCharacter" variant="primary">
                        Save Character</x-atoms.button>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL: LINK EXISTING FRANCHISE CHARACTER --}}
    @if ($showAttachCharacterModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
            <div class="surface-panel w-full max-w-md space-y-4 p-6">
                <h3 class="font-display text-xl font-bold">Link Franchise Character</h3>
                <p class="text-xs text-slate-500">
                    Include an existing character from your franchise universe without duplicating records.
                </p>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">
                        Franchise Character</x-atoms.label>
                    <select wire:model="attachCharacterId" class="field-input text-xs">
                        <option value="">Select a character...</option>
                        @foreach ($franchiseCharacters as $fChar)
                            <option value="{{ $fChar->id }}">
                                {{ $fChar->name }} ({{ $fChar->full_name ?: 'No canon name' }})
                            </option>
                        @endforeach
                    </select>
                    @error('attachCharacterId')
                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">
                            Role in Novel</x-atoms.label>
                        <input
                            type="text"
                            wire:model.defer="attachCharacterRole"
                            class="field-input text-xs"
                            placeholder="e.g. Supporting, Mentor"
                        />
                    </div>
                    <div>
                        <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">
                            Significance</x-atoms.label>
                        <select wire:model.defer="attachCharacterSignificance" class="field-input text-xs">
                            <option value="Main">Main Cast</option>
                            <option value="Supporting">Supporting</option>
                            <option value="Minor">Minor</option>
                            <option value="Background">Background</option>
                        </select>
                    </div>
                </div>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <x-atoms.button
                        type="button"
                        wire:click="$set('showAttachCharacterModal', false)"
                        variant="secondary"
                    >
                        Cancel</x-atoms.button>
                    <x-atoms.button type="button" wire:click="attachExistingCharacter" variant="primary">
                        Link to Novel</x-atoms.button>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL: EDIT STORYLINE --}}
    @if ($showEditStorylineModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
            <div class="surface-panel w-full max-w-md space-y-4 p-6">
                <h3 class="font-display text-xl font-bold">Edit Storyline</h3>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Title</x-atoms.label>
                    <input
                        type="text"
                        wire:model.defer="editStorylineTitle"
                        class="field-input"
                        placeholder="Storyline Title"
                    />
                    @error('editStorylineTitle')
                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Color Code</x-atoms.label>
                    <div class="flex items-center gap-3">
                        <input
                            type="color"
                            wire:model.defer="editStorylineColor"
                            class="h-9 w-12 cursor-pointer rounded-lg border border-slate-200 bg-transparent p-0.5"
                        />
                        <input
                            type="text"
                            wire:model.defer="editStorylineColor"
                            class="field-input text-xs"
                            placeholder="#0d9488"
                        />
                    </div>
                </div>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Description</x-atoms.label>
                    <textarea
                        wire:model.defer="editStorylineDescription"
                        rows="3"
                        class="field-input text-xs"
                        placeholder="Plot thread summary, stakes..."
                    ></textarea>
                </div>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <x-atoms.button
                        type="button"
                        wire:click="$set('showEditStorylineModal', false)"
                        variant="secondary"
                    >
                        Cancel</x-atoms.button>
                    <x-atoms.button type="button" wire:click="updateStoryline" variant="primary">
                        Update Storyline</x-atoms.button>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL: NEW SETTING / LOCATION --}}
    @if ($showNewSettingModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
            <div class="surface-panel w-full max-w-md space-y-4 p-6">
                <h3 class="font-display text-xl font-bold">New Setting / Location</h3>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Location Name</x-atoms.label>
                    <input
                        type="text"
                        wire:model.defer="settingName"
                        class="field-input"
                        placeholder="e.g. Ironspire Keep, Blackwood Forest"
                    />
                    @error('settingName')
                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">
                            Type / Scale</x-atoms.label>
                        <select wire:model.defer="settingType" class="field-input text-xs">
                            @foreach (App\Enums\SettingType::cases() as $stType)
                                <option value="{{ $stType->value }}">{{ $stType->value }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">
                            Parent Realm</x-atoms.label>
                        <select wire:model.defer="settingParentId" class="field-input text-xs">
                            <option value="">None (Top-Level)</option>
                            @foreach ($settings as $parentOpt)
                                <option value="{{ $parentOpt->id }}">{{ $parentOpt->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Brief Summary</x-atoms.label>
                    <textarea
                        wire:model.defer="settingSummary"
                        rows="2"
                        class="field-input text-xs"
                        placeholder="Core atmospheric visual hook..."
                    ></textarea>
                </div>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <x-atoms.button type="button" wire:click="$set('showNewSettingModal', false)" variant="secondary">
                        Cancel</x-atoms.button>
                    <x-atoms.button type="button" wire:click="createSetting" variant="primary">
                        Create Location</x-atoms.button>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL: LINK FRANCHISE SETTING --}}
    @if ($showAttachSettingModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
            <div class="surface-panel w-full max-w-md space-y-4 p-6">
                <h3 class="font-display text-xl font-bold">Link Franchise Location</h3>
                <p class="text-xs text-slate-500">
                    Include an existing canonical location from your franchise without duplicating records.
                </p>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">
                        Franchise Location</x-atoms.label>
                    <select wire:model="attachSettingId" class="field-input text-xs">
                        <option value="">Select a location...</option>
                        @foreach ($franchiseSettings as $fSet)
                            <option value="{{ $fSet->id }}">
                                {{ $fSet->name }} ({{ is_object($fSet->setting_type) ? $fSet->setting_type->value : $fSet->setting_type }})
                            </option>
                        @endforeach
                    </select>
                    @error('attachSettingId')
                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <x-atoms.button
                        type="button"
                        wire:click="$set('showAttachSettingModal', false)"
                        variant="secondary"
                    >
                        Cancel</x-atoms.button>
                    <x-atoms.button type="button" wire:click="attachExistingSetting" variant="primary">
                        Link to Novel</x-atoms.button>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL: NEW ENCYCLOPEDIA RECORD --}}
    @if ($showNewWorldEntityModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
            <div class="surface-panel w-full max-w-md space-y-4 p-6">
                <h3 class="font-display text-xl font-bold">New Lore Record</h3>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Category</x-atoms.label>
                    <select wire:model="newWorldEntityType" class="field-input text-xs">
                        <option value="culture">Culture / Society</option>
                        <option value="species">Species / Lineage</option>
                        <option value="language">Language / Dialect</option>
                        <option value="religion">Religion / Belief System</option>
                        <option value="organization">Faction / Guild / Order</option>
                        <option value="item">Artifact / Weapon / Relic</option>
                        <option value="technology">Technology / Invention</option>
                        <option value="magic_system">Magic System / Arcane Rule</option>
                    </select>
                </div>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Name</x-atoms.label>
                    <input
                        type="text"
                        wire:model.defer="newWorldEntityName"
                        class="field-input"
                        placeholder="Entity name"
                    />
                    @error('newWorldEntityName')
                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">
                        Description & Lore</x-atoms.label>
                    <textarea
                        wire:model.defer="newWorldEntityDescription"
                        rows="4"
                        class="field-input text-xs"
                        placeholder="Historical notes, cultural traits, rules..."
                    ></textarea>
                </div>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <x-atoms.button
                        type="button"
                        wire:click="$set('showNewWorldEntityModal', false)"
                        variant="secondary"
                    >
                        Cancel</x-atoms.button>
                    <x-atoms.button type="button" wire:click="createWorldEntity" variant="primary">
                        Save Lore Record</x-atoms.button>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL: NEW TIMELINE --}}
    @if ($showNewTimelineModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
            <div class="surface-panel w-full max-w-md space-y-4 p-6">
                <h3 class="font-display text-xl font-bold">Create New Timeline</h3>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Timeline Name</x-atoms.label>
                    <input
                        type="text"
                        wire:model.defer="newTimelineName"
                        class="field-input"
                        placeholder="e.g. Master Novel Chronology, Great Imperial Wars"
                    />
                    @error('newTimelineName')
                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Scope</x-atoms.label>
                    <select wire:model.defer="newTimelineScope" class="field-input text-xs">
                        <option value="novel">Novel-Specific Timeline</option>
                        <option value="franchise">Franchise-Wide Historical Lore</option>
                    </select>
                </div>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Description</x-atoms.label>
                    <textarea
                        wire:model.defer="newTimelineDescription"
                        rows="3"
                        class="field-input text-xs"
                        placeholder="Chronological scope, in-universe eras covered..."
                    ></textarea>
                </div>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <x-atoms.button type="button" wire:click="$set('showNewTimelineModal', false)" variant="secondary">
                        Cancel</x-atoms.button>
                    <x-atoms.button type="button" wire:click="createTimeline" variant="primary">
                        Create Timeline</x-atoms.button>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL: EDIT TIMELINE --}}
    @if ($showEditTimelineModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
            <div class="surface-panel w-full max-w-md space-y-4 p-6">
                <h3 class="font-display text-xl font-bold">Edit Timeline</h3>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Timeline Name</x-atoms.label>
                    <input type="text" wire:model.defer="editTimelineName" class="field-input" />
                    @error('editTimelineName')
                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Description</x-atoms.label>
                    <textarea
                        wire:model.defer="editTimelineDescription"
                        rows="3"
                        class="field-input text-xs"
                    ></textarea>
                </div>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <x-atoms.button type="button" wire:click="$set('showEditTimelineModal', false)" variant="secondary">
                        Cancel</x-atoms.button>
                    <x-atoms.button type="button" wire:click="updateTimeline" variant="primary">
                        Save Changes</x-atoms.button>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL: NEW TIMELINE EVENT --}}
    @if ($showNewEventModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
            <div class="surface-panel max-h-[90vh] w-full max-w-lg space-y-4 overflow-y-auto p-6">
                <h3 class="font-display text-xl font-bold">Add Event to Timeline</h3>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">
                            Event Title</x-atoms.label>
                        <input
                            type="text"
                            wire:model.defer="newEventTitle"
                            class="field-input text-xs"
                            placeholder="e.g. The Treaty of Ironspire, Discovery of the Sunken Glyph"
                        />
                        @error('newEventTitle')
                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">
                            Date / Time Label</x-atoms.label>
                        <input
                            type="text"
                            wire:model.defer="newEventDateLabel"
                            class="field-input text-xs"
                            placeholder="e.g. 1042 A.D., Year of Ash, Solstice Eve"
                        />
                    </div>

                    <div>
                        <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">
                            Importance</x-atoms.label>
                        <select wire:model.defer="newEventImportance" class="field-input text-xs">
                            <option value="major">Major Milestone</option>
                            <option value="normal">Normal Beat</option>
                            <option value="minor">Minor Background Detail</option>
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">
                            Description / Narrative Impact</x-atoms.label>
                        <textarea
                            wire:model.defer="newEventDescription"
                            rows="3"
                            class="field-input text-xs"
                            placeholder="What happened? Consequences, historical aftermath..."
                        ></textarea>
                    </div>

                    {{-- Manuscript Integrations --}}
                    <div>
                        <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">
                            Associated Scene (Optional)</x-atoms.label>
                        <select wire:model.defer="newEventSceneId" class="field-input text-xs">
                            <option value="">None (Historical / Lore only)</option>
                            @foreach ($novel->chapters as $ch)
                                <optgroup label="{{ $ch->title }}">
                                    @foreach ($ch->scenes as $sc)
                                        <option value="{{ $sc->id }}">{{ $sc->title ?: 'Untitled Scene' }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">
                            Associated Storyline (Optional)</x-atoms.label>
                        <select wire:model.defer="newEventStorylineId" class="field-input text-xs">
                            <option value="">None</option>
                            @foreach ($storylines as $sl)
                                <option value="{{ $sl->id }}">{{ $sl->title }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">
                            Location / Setting (Optional)</x-atoms.label>
                        <select wire:model.defer="newEventSettingId" class="field-input text-xs">
                            <option value="">None</option>
                            @foreach ($settings as $st)
                                <option value="{{ $st->id }}">{{ $st->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <x-atoms.button type="button" wire:click="$set('showNewEventModal', false)" variant="secondary">
                        Cancel</x-atoms.button>
                    <x-atoms.button type="button" wire:click="createTimelineEvent" variant="primary">
                        Add to Chronology</x-atoms.button>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL: LINK CANON FRANCHISE EVENT --}}
    @if ($showAttachEventModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
            <div class="surface-panel w-full max-w-md space-y-4 p-6">
                <h3 class="font-display text-xl font-bold">Link Franchise Canon Event</h3>
                <p class="text-xs text-slate-500">
                    Include an existing historical event from your franchise universe without duplicating records.
                </p>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Canon Event</x-atoms.label>
                    <select wire:model="attachEventId" class="field-input text-xs">
                        <option value="">Select an event...</option>
                        @foreach ($franchiseEvents as $fe)
                            <option value="{{ $fe->id }}">{{ $fe->name }}</option>
                        @endforeach
                    </select>
                    @error('attachEventId')
                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">
                        Date / Time Position</x-atoms.label>
                    <input
                        type="text"
                        wire:model.defer="attachEventDateLabel"
                        class="field-input text-xs"
                        placeholder="e.g. 500 Before Fall, Age of Myth"
                    />
                </div>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <x-atoms.button type="button" wire:click="$set('showAttachEventModal', false)" variant="secondary">
                        Cancel</x-atoms.button>
                    <x-atoms.button type="button" wire:click="attachExistingEvent" variant="primary">
                        Link to Timeline</x-atoms.button>
                </div>
            </div>
        </div>
    @endif
</div>
