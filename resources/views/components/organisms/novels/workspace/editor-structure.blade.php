@props(['chapters', 'selectedChapterId', 'selectedSceneId', 'editorRevision' => 0])

<aside id="structure-panel" x-show="leftSidebarOpen" x-cloak class="surface-card space-y-4 self-start p-4">
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-2">
            <i class="fa-solid fa-folder-tree text-xs text-teal-600"></i>
            <h2 class="font-display text-base font-bold text-slate-900 dark:text-slate-100">Structure</h2>
        </div>
        <button
            type="button"
            wire:click="$set('showNewChapterModal', true)"
            class="rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 text-xs font-bold text-slate-700  hover:bg-teal-50 hover:text-teal-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
        >
            + Chapter
        </button>
    </div>

    <div class="max-h-[72vh] space-y-2.5 overflow-y-auto pr-1">
        @forelse ($chapters as $chapter)
            <div class="rounded-xl border {{ $selectedChapterId === $chapter->id && !$selectedSceneId ? 'border-teal-500 bg-teal-50/50 dark:bg-teal-950/40' : 'border-slate-200/90 bg-slate-50/70 dark:border-slate-800 dark:bg-slate-900/60' }} p-2.5 ">
                <div class="flex items-center justify-between gap-1.5">
                    <button
                        type="button"
                        wire:click="selectChapter({{ $chapter->id }}, {{ $editorRevision }})"
                        @if ($selectedChapterId === $chapter->id && !$selectedSceneId) aria-current="true" @endif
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
                            aria-label="Move chapter {{ $chapter->title }} up"
                            class="flex h-6 w-5 items-center justify-center rounded text-slate-400 hover:bg-slate-200 hover:text-slate-700 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-teal-600 dark:hover:bg-slate-800"
                        >
                            <i class="fa-solid fa-chevron-up text-[9px]" aria-hidden="true"></i>
                        </button>
                        <button
                            type="button"
                            wire:click="moveChapter({{ $chapter->id }}, 'down')"
                            title="Move chapter down"
                            aria-label="Move chapter {{ $chapter->title }} down"
                            class="flex h-6 w-5 items-center justify-center rounded text-slate-400 hover:bg-slate-200 hover:text-slate-700 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-teal-600 dark:hover:bg-slate-800"
                        >
                            <i class="fa-solid fa-chevron-down text-[9px]" aria-hidden="true"></i>
                        </button>
                        <button
                            type="button"
                            wire:click="editChapter({{ $chapter->id }})"
                            title="Rename chapter"
                            aria-label="Rename chapter {{ $chapter->title }}"
                            class="flex h-6 w-6 items-center justify-center rounded text-slate-400 hover:bg-slate-200 hover:text-slate-700 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-teal-600 dark:hover:bg-slate-800"
                        >
                            <i class="fa-solid fa-pen text-[9px]" aria-hidden="true"></i>
                        </button>
                        <button
                            type="button"
                            wire:click="createScene({{ $chapter->id }}, {{ $editorRevision }})"
                            title="Add scene"
                            aria-label="Add scene to chapter {{ $chapter->title }}"
                            class="flex h-6 w-6 items-center justify-center rounded text-slate-400 hover:bg-slate-200 hover:text-teal-700 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-teal-600 dark:hover:bg-slate-800"
                        >
                            <i class="fa-solid fa-plus text-[10px]" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>

                @if ($chapter->scenes->isNotEmpty())
                    <div class="mt-2 space-y-1 border-l-2 border-slate-200 pl-2.5 dark:border-slate-700">
                        @foreach ($chapter->scenes as $scene)
                            <div class="group flex items-center justify-between gap-1 px-2 py-1.5 rounded-lg text-xs  {{ $selectedSceneId === $scene->id ? 'bg-teal-700 text-white font-bold' : 'hover:bg-slate-200/70 text-slate-700 dark:text-slate-300 dark:hover:bg-slate-800' }}">
                                <button
                                    type="button"
                                    wire:click="selectScene({{ $scene->id }}, {{ $editorRevision }})"
                                    @if ($selectedSceneId === $scene->id) aria-current="true" @endif
                                    class="flex flex-1 items-center gap-1.5 truncate text-left"
                                >
                                    @if ($scene->storylines->first())
                                        <span
                                            class="inline-block h-2 w-2 shrink-0 rounded-full"
                                            style="background-color: {{ $scene->storylines->first()->colorForDisplay() }}"
                                        ></span>
                                    @else
                                        <i class="fa-regular fa-file-lines text-[10px] opacity-70"></i>
                                    @endif
                                    <span class="truncate">{{ $scene->title }}</span>
                                </button>

                                <div class="flex shrink-0 items-center gap-1">
                                    <span class="mr-0.5 text-[10px] opacity-75">{{ $scene->word_count ?: $this->calculateWordCount($scene->content ?? '') }}w</span>
                                    <button
                                        type="button"
                                        wire:click.stop="moveScene({{ $scene->id }}, 'up')"
                                        class="p-0.5 text-[9px] opacity-0 group-hover:opacity-100 focus-visible:opacity-100 hover:text-teal-400 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-teal-400"
                                        title="Move scene up"
                                        aria-label="Move scene {{ $scene->title }} up"
                                    >
                                        <i class="fa-solid fa-chevron-up" aria-hidden="true"></i>
                                    </button>
                                    <button
                                        type="button"
                                        wire:click.stop="moveScene({{ $scene->id }}, 'down')"
                                        class="p-0.5 text-[9px] opacity-0 group-hover:opacity-100 focus-visible:opacity-100 hover:text-teal-400 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-teal-400"
                                        title="Move scene down"
                                        aria-label="Move scene {{ $scene->title }} down"
                                    >
                                        <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                                    </button>
                                    <button
                                        type="button"
                                        wire:click.stop="deleteSelectedScene({{ $scene->id }})"
                                        wire:confirm="Are you sure you want to delete this scene?"
                                        class="p-0.5 text-[9px] opacity-0 group-hover:opacity-100 focus-visible:opacity-100 hover:text-rose-400 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-rose-400"
                                        title="Delete scene"
                                        aria-label="Delete scene {{ $scene->title }}"
                                    >
                                        <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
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
