@props(['chapters', 'editorRevision' => 0, 'calculateWordCount', 'outlineSearch' => ''])

<div class="surface-card space-y-6 p-5 sm:p-6">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h2 class="font-display text-2xl font-bold">Manuscript Outline</h2>
            <p class="text-xs text-slate-600 dark:text-slate-400">Complete story structure table with status, word counts, POV tracking, and
                hierarchy ordering.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <div class="relative w-44 sm:w-56">
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-xs text-slate-400"
                    aria-hidden="true"></i>
                <input type="search" wire:model.live.debounce.300ms="outlineSearch" placeholder="Filter outline..."
                    aria-label="Filter outline"
                    class="w-full rounded-xl border border-slate-200 bg-white/80 py-1.5 pl-8 pr-3 text-xs text-slate-800 placeholder:text-slate-500 focus:border-teal-600 focus:outline-none dark:border-slate-800 dark:bg-slate-900/80 dark:text-slate-100 dark:placeholder:text-slate-400" />
            </div>

            @if ($outlineSearch !== '')
                <button type="button" wire:click="resetOutlineSearch"
                    class="rounded-xl border border-slate-200 bg-white/80 px-2.5 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:border-slate-800 dark:bg-slate-900/80 dark:text-slate-300 dark:hover:bg-slate-800"
                    title="Clear outline search" aria-label="Clear outline search">
                    <i class="fa-solid fa-xmark mr-1 text-[11px]" aria-hidden="true"></i>Clear
                </button>
            @endif

            <x-atoms.button type="button" wire:click="$set('showNewChapterModal', true)" variant="primary"
                icon="fa-plus">New Chapter</x-atoms.button>
        </div>
    </div>

    <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 uppercase tracking-wider text-slate-500 dark:bg-slate-800/60">
                <tr>
                    <th class="w-8 p-3" scope="col">#</th>
                    <th class="p-3" scope="col">Title / Summary</th>
                    <th class="p-3" scope="col">Status</th>
                    <th class="p-3" scope="col">POV Character</th>
                    <th class="p-3" scope="col">Location</th>
                    <th class="p-3" scope="col">Storylines</th>
                    <th class="p-3" scope="col">Words</th>
                    <th class="p-3 text-right" scope="col">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 font-sans dark:divide-slate-800">
                @forelse ($chapters as $chapter)
                    <tr class="bg-slate-100/80 font-bold dark:bg-slate-900">
                        <td class="p-3 text-slate-400">
                            <button type="button" @click="toggleChapter({{ $chapter->id }})"
                                class="text-slate-500 hover:text-teal-600"
                                :aria-expanded="!collapsedChapters[{{ $chapter->id }}]"
                                aria-label="Toggle chapter {{ $chapter->title }}">
                                <i class="fa-solid text-[10px]"
                                    :class="collapsedChapters[{{ $chapter->id }}] ? 'fa-chevron-right' : 'fa-chevron-down'"
                                    aria-hidden="true"></i>
                            </button>
                        </td>
                        <td class="flex items-center gap-2 p-3">
                            <i class="fa-regular fa-folder-open text-teal-600" aria-hidden="true"></i>
                            <span>{{ $chapter->title }}</span>
                            <span class="text-[10px] font-normal text-slate-500 dark:text-slate-400">({{ $chapter->scenes->count() }}
                                scenes)</span>
                        </td>
                        <td class="p-3">
                            <x-atoms.badge :variant="$chapter->status" size="sm">{{ $chapter->status }}</x-atoms.badge>
                        </td>
                        <td class="p-3 text-slate-500 dark:text-slate-400">—</td>
                        <td class="p-3 text-slate-500 dark:text-slate-400">—</td>
                        <td class="p-3 text-slate-500 dark:text-slate-400">—</td>
                        <td class="p-3">
                            {{ $chapter->scenes->sum(fn($scene) => $scene->word_count ?: $calculateWordCount($scene->content ?? '')) }}w
                        </td>
                        <td class="space-x-2 p-3 text-right">
                            <button type="button" wire:click="moveChapter({{ $chapter->id }}, 'up')" title="Move up"
                                aria-label="Move chapter {{ $chapter->title }} up"
                                class="text-slate-400 hover:text-slate-700 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-teal-600">
                                <i class="fa-solid fa-arrow-up text-[10px]" aria-hidden="true"></i>
                            </button>
                            <button type="button" wire:click="moveChapter({{ $chapter->id }}, 'down')"
                                title="Move down" aria-label="Move chapter {{ $chapter->title }} down"
                                class="text-slate-400 hover:text-slate-700 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-teal-600">
                                <i class="fa-solid fa-arrow-down text-[10px]" aria-hidden="true"></i>
                            </button>
                            <button type="button" wire:click="editChapter({{ $chapter->id }})"
                                aria-label="Rename chapter {{ $chapter->title }}"
                                class="text-slate-600 hover:underline focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-teal-600">Rename</button>
                            <button type="button"
                                wire:click="createScene({{ $chapter->id }}, {{ $editorRevision }})"
                                aria-label="Add scene to chapter {{ $chapter->title }}"
                                class="font-semibold text-teal-600 hover:underline focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-teal-600">+ Scene</button>
                        </td>
                    </tr>

                    @forelse ($chapter->scenes as $scene)
                        <tr x-show="! collapsedChapters[{{ $chapter->id }}]"
                            class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                            <td class="p-3 pl-4 text-slate-400">
                                <span class="text-[10px]">{{ $loop->iteration }}</span>
                            </td>
                            <td class="p-3 pl-8">
                                <div class="flex items-center gap-2">
                                    @if ($scene->storylines->first())
                                        <span class="h-2 w-2 shrink-0 rounded-full"
                                            style="background-color: {{ $scene->storylines->first()->colorForDisplay() }}"
                                            aria-hidden="true"></span>
                                    @else
                                        <i class="fa-regular fa-file text-slate-400" aria-hidden="true"></i>
                                    @endif
                                    <button type="button"
                                        wire:click="selectScene({{ $scene->id }}, {{ $editorRevision }}); setTab('editor');"
                                        aria-label="Open scene {{ $scene->title }} in editor"
                                        class="truncate font-medium hover:text-teal-600 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-teal-600">{{ $scene->title }}</button>
                                </div>
                                @if ($scene->summary)
                                    <p class="mt-0.5 line-clamp-1 pl-4 text-[11px] text-slate-500">
                                        {{ $scene->summary }}</p>
                                @endif
                            </td>
                            <td class="p-3">
                                <x-atoms.badge :variant="$scene->status" size="sm">{{ $scene->status }}</x-atoms.badge>
                            </td>
                            <td class="p-3">{{ $scene->povCharacter?->name ?? '—' }}</td>
                            <td class="p-3">{{ $scene->setting?->name ?? '—' }}</td>
                            <td class="p-3">
                                @foreach ($scene->storylines as $storyline)
                                    <span class="mr-1 inline-block h-2.5 w-2.5 rounded-full"
                                        style="background-color: {{ $storyline->colorForDisplay() }}"
                                        title="{{ $storyline->title }}"></span>
                                @endforeach
                            </td>
                            <td class="p-3">{{ $scene->word_count ?: $calculateWordCount($scene->content ?? '') }}w
                            </td>
                            <td class="space-x-2 p-3 text-right">
                                <button type="button" wire:click="moveScene({{ $scene->id }}, 'up')"
                                    title="Move up" aria-label="Move scene {{ $scene->title }} up"
                                    class="text-slate-400 hover:text-slate-700 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-teal-600">
                                    <i class="fa-solid fa-arrow-up text-[10px]" aria-hidden="true"></i>
                                </button>
                                <button type="button" wire:click="moveScene({{ $scene->id }}, 'down')"
                                    title="Move down" aria-label="Move scene {{ $scene->title }} down"
                                    class="text-slate-400 hover:text-slate-700 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-teal-600">
                                    <i class="fa-solid fa-arrow-down text-[10px]" aria-hidden="true"></i>
                                </button>
                                <button type="button" wire:click="openQuickEditCard({{ $scene->id }})"
                                    aria-label="Edit index card for scene {{ $scene->title }}"
                                    class="text-slate-600 hover:underline focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-teal-600">Edit</button>
                                <button type="button"
                                    wire:click="selectScene({{ $scene->id }}, {{ $editorRevision }}); setTab('editor');"
                                    aria-label="Write scene {{ $scene->title }} in editor"
                                    class="font-bold text-teal-600 hover:underline focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-teal-600">Write</button>
                                <button type="button" wire:click="deleteSelectedScene({{ $scene->id }})"
                                    wire:confirm="Are you sure you want to delete this scene?"
                                    class="font-bold text-rose-600 hover:underline focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-rose-500" title="Delete scene"
                                    aria-label="Delete scene {{ $scene->title }}">Delete</button>
                            </td>
                        </tr>
                    @empty
                        <tr x-show="! collapsedChapters[{{ $chapter->id }}]">
                            <td colspan="8" class="px-8 py-3 text-xs italic text-slate-500 dark:text-slate-400">
                                @if ($outlineSearch !== '')
                                    No scenes in this chapter match '{{ $outlineSearch }}'.
                                @else
                                    No scenes in this chapter yet.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                @empty
                    <tr>
                        <td colspan="8" class="p-6 text-center text-slate-500 dark:text-slate-400">
                            @if ($outlineSearch !== '')
                                <p>No outline records match your search filter.</p>
                                <button type="button" wire:click="resetOutlineSearch"
                                    class="mt-2 inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white/80 px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-100 hover:text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                                    <i class="fa-solid fa-xmark text-[10px]" aria-hidden="true"></i>
                                    Clear search
                                </button>
                            @else
                                <p>No outline records found.</p>
                                <button type="button" wire:click="$set('showNewChapterModal', true)"
                                    class="mt-2 inline-flex items-center gap-1 rounded-lg bg-teal-600 px-2.5 py-1 text-xs font-semibold text-white hover:bg-teal-700 dark:bg-teal-500 dark:hover:bg-teal-600">
                                    <i class="fa-solid fa-plus text-[10px]" aria-hidden="true"></i>
                                    Create first chapter
                                </button>
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
