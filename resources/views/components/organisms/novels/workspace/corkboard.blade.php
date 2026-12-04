@props ([
    'chapters',
    'allChapters',
    'storylines',
    'editorRevision' => 0,
    'calculateWordCount',
    'filterChapterId' => null,
    'filterStatus' => 'all',
    'filterStorylineId' => null,
    'outlineSearch' => '',
])

<div class="space-y-6">
    <div class="surface-panel flex flex-col gap-4 p-4 md:flex-row md:items-center md:justify-between">
        <div>
            <h2 class="font-display text-2xl font-bold">Corkboard / Index Cards</h2>
            <p class="text-xs text-slate-600 dark:text-slate-400">Visual index cards for rapid scene drafting, plot planning, and reordering.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <div class="relative w-44 sm:w-56">
                <i class="fa-solid fa-magnifying-glass absolute top-2.5 left-3 text-xs text-slate-400" aria-hidden="true"></i>
                <input type="search" wire:model.live.debounce.300ms="outlineSearch" placeholder="Search cards..." aria-label="Search corkboard cards" class="w-full rounded-xl border border-slate-200 bg-white/80 py-1.5 pr-3 pl-8 text-xs text-slate-800 placeholder:text-slate-500 focus:border-teal-600 focus:outline-none dark:border-slate-800 dark:bg-slate-900/80 dark:text-slate-100 dark:placeholder:text-slate-400" />
            </div>

            <select wire:model.live="filterChapterId" class="field-input w-auto px-2.5 py-1.5 text-xs" aria-label="Filter by chapter">
                <option value="">All Chapters</option>
                @foreach ($allChapters as $chapter)
                    <option value="{{ $chapter->id }}">{{ $chapter->title }}</option>
                @endforeach
            </select>

            <select wire:model.live="filterStatus" class="field-input w-auto px-2.5 py-1.5 text-xs" aria-label="Filter by status">
                <option value="all">All Statuses</option>
                <option value="idea">Idea</option>
                <option value="outline">Outline</option>
                <option value="draft">Draft</option>
                <option value="revised">Revised</option>
                <option value="finished">Finished</option>
            </select>

            @if ($storylines->isNotEmpty())
                <select wire:model.live="filterStorylineId" class="field-input w-auto px-2.5 py-1.5 text-xs" aria-label="Filter by storyline">
                    <option value="">All Storylines</option>
                    @foreach ($storylines as $storyline)
                        <option value="{{ $storyline->id }}">{{ $storyline->title }}</option>
                    @endforeach
                </select>
            @endif

            @if ($filterChapterId || $filterStatus !== 'all' || $filterStorylineId || $outlineSearch !== '')
                <button
                    type="button"
                    wire:click="resetCorkboardFilters"
                    class="rounded-xl border border-slate-200 bg-white/80 px-2.5 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:border-slate-800 dark:bg-slate-900/80 dark:text-slate-300 dark:hover:bg-slate-800"
                    title="Reset all filters and search"
                    aria-label="Reset all filters and search"
                >
                    <i class="fa-solid fa-xmark mr-1 text-[11px]" aria-hidden="true"></i>Reset
                </button>
            @endif

            <x-atoms.button type="button" wire:click="$set('showNewChapterModal', true)" variant="primary" icon="fa-plus">New Chapter</x-atoms.button>
        </div>
    </div>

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
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-teal-100 text-xs font-bold text-teal-800 dark:bg-teal-950 dark:text-teal-300">{{ $loop->iteration }}</span>
                    <h3 class="font-display text-lg font-bold">{{ $chapter->title }}</h3>
                    <span class="text-xs text-slate-500 dark:text-slate-400">({{ $chapter->scenes->count() }} scenes)</span>
                </div>

                <div class="flex items-center gap-2">
                    <button type="button" wire:click="moveChapter({{ $chapter->id }}, 'up')" title="Move chapter up" aria-label="Move chapter {{ $chapter->title }} up" class="flex h-7 w-7 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-slate-500 hover:bg-slate-100 dark:border-slate-800 dark:bg-slate-800">
                        <i class="fa-solid fa-arrow-up text-xs" aria-hidden="true"></i>
                    </button>
                    <button type="button" wire:click="moveChapter({{ $chapter->id }}, 'down')" title="Move chapter down" aria-label="Move chapter {{ $chapter->title }} down" class="flex h-7 w-7 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-slate-500 hover:bg-slate-100 dark:border-slate-800 dark:bg-slate-800">
                        <i class="fa-solid fa-arrow-down text-xs" aria-hidden="true"></i>
                    </button>
                    <x-atoms.button type="button" wire:click="createScene({{ $chapter->id }}, {{ $editorRevision }})" variant="secondary" icon="fa-plus">Add Card</x-atoms.button>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                @forelse ($chapter->scenes as $scene)
                    <div draggable="true" @dragstart="draggedSceneId = {{ $scene->id }}" @dragend="draggedSceneId = null" class="group relative flex min-h-[220px] flex-col justify-between rounded-xl border border-amber-200/90 bg-amber-50/50 p-4 shadow-xs hover:shadow-md dark:border-amber-900/40 dark:bg-slate-900/80">
                        <div>
                            <div class="mb-2 flex items-center justify-between gap-2">
                                <div class="flex min-w-0 items-center gap-2">
                                    <span class="cursor-grab text-slate-300 group-hover:text-amber-500 active:cursor-grabbing" title="Drag to reorder" aria-hidden="true">
                                        <i class="fa-solid fa-grip-vertical text-xs"></i>
                                    </span>
                                    <h4 class="truncate text-sm font-bold text-slate-800 dark:text-slate-100">{{ $scene->title }}</h4>
                                </div>
                                <x-atoms.badge :variant="$scene->status" size="sm">{{ $scene->status }}</x-atoms.badge>
                            </div>

                            @if ($scene->storylines->isNotEmpty())
                                <div class="mb-2 flex flex-wrap gap-1">
                                    @foreach ($scene->storylines as $storyline)
                                        <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[9px] font-bold text-white" style="background-color: {{ $storyline->colorForDisplay() }}">{{ $storyline->title }}</span>
                                    @endforeach
                                </div>
                            @endif

                            <p class="line-clamp-4 font-serif text-xs leading-relaxed text-slate-600 dark:text-slate-300">{{ $scene->summary ?: 'No summary written yet. Click Edit Card to add notes.' }}</p>
                        </div>

                        <div class="mt-4 space-y-2 border-t border-amber-200/70 pt-3 dark:border-slate-800">
                            <div class="flex items-center justify-between text-[11px] text-slate-500">
                                <span class="truncate">POV: {{ $scene->povCharacter?->name ?? 'None' }}</span>
                                <span class="shrink-0 font-medium">{{ $scene->word_count ?: $calculateWordCount($scene->content ?? '') }}w</span>
                            </div>

                            <div class="flex items-center justify-between gap-1 pt-1">
                                <div class="flex items-center gap-1">
                                    <button type="button" wire:click="moveScene({{ $scene->id }}, 'up')" title="Move left/up" aria-label="Move scene {{ $scene->title }} left or up" class="flex h-6 w-6 items-center justify-center rounded bg-amber-100/70 text-[10px] text-slate-600 hover:bg-amber-200 dark:bg-slate-800 dark:text-slate-300">
                                        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                                    </button>
                                    <button type="button" wire:click="moveScene({{ $scene->id }}, 'down')" title="Move right/down" aria-label="Move scene {{ $scene->title }} right or down" class="flex h-6 w-6 items-center justify-center rounded bg-amber-100/70 text-[10px] text-slate-600 hover:bg-amber-200 dark:bg-slate-800 dark:text-slate-300">
                                        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                    </button>
                                </div>

                                <div class="flex items-center gap-1">
                                    <button
                                        type="button"
                                        wire:click="openQuickEditCard({{ $scene->id }})"
                                        aria-label="Edit index card for scene {{ $scene->title }}"
                                        class="px-1.5 py-0.5 text-xs font-bold text-slate-600 hover:text-slate-900 hover:underline focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-teal-600 dark:text-slate-300"
                                    >
                                        <i class="fa-solid fa-pen-to-square mr-1" aria-hidden="true"></i>
                                        Edit
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="selectScene({{ $scene->id }}, {{ $editorRevision }}); setTab('editor');"
                                        aria-label="Write scene {{ $scene->title }} in editor"
                                        class="px-1.5 py-0.5 text-xs font-bold text-teal-700 hover:text-teal-900 hover:underline focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-teal-600 dark:text-teal-400"
                                    >
                                        <i class="fa-solid fa-feather-pointed mr-1" aria-hidden="true"></i>
                                        Write
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="deleteSelectedScene({{ $scene->id }})"
                                        wire:confirm="Are you sure you want to delete this scene card?"
                                        class="px-1.5 py-0.5 text-xs font-bold text-rose-600 hover:text-rose-800 hover:underline focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-rose-500 dark:text-rose-400"
                                        title="Delete scene card"
                                        aria-label="Delete scene card {{ $scene->title }}"
                                    >
                                        <i class="fa-solid fa-trash-can mr-1" aria-hidden="true"></i>
                                        Delete
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-span-full rounded-xl border-2 border-dashed border-slate-200 py-8 text-center dark:border-slate-800">
                        <p class="text-xs text-slate-500 dark:text-slate-400">No scenes matching the current filter.</p>
                        <button type="button" wire:click="createScene({{ $chapter->id }}, {{ $editorRevision }})" class="mt-2 text-xs font-bold text-teal-600 hover:underline dark:text-teal-400">+ Create first scene card</button>
                    </div>
                @endforelse
            </div>
        </div>
    @empty
        <x-molecules.empty-state title="No chapters found" description="Clear search or create a new chapter to begin organizing index cards." icon="fa-table-cells-large" />
    @endforelse
</div>
