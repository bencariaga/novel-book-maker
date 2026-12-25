@props (['chapters', 'editorRevision' => 0, 'calculateWordCount', 'outlineSearch' => ''])

<div class="surface-card space-y-6 p-5 sm:p-6">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h2 class="font-display text-2xl font-bold">Outline</h2>
            <p class="text-xs text-slate-600 dark:text-slate-400">Complete story structure table with status, word counts, POV tracking, and hierarchy ordering.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <x-molecules.search-input wire-model="outlineSearch" debounce="300ms" placeholder="Filter outline..." aria-label="Filter outline" wrapper-class="relative w-full sm:w-56" input-class="field-input pl-9 pr-3 text-sm" icon-class="pl-3" :show-shortcut="false" />

            @if ($outlineSearch !== '')
                <button type="button" wire:click="resetOutlineSearch" class="rounded-xl border border-slate-200 bg-white/80 px-2.5 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:border-slate-800 dark:bg-slate-900/80 dark:text-slate-300 dark:hover:bg-slate-800" title="Clear outline search" aria-label="Clear outline search">
                    <i class="fa-solid fa-xmark mr-1 text-[11px]" aria-hidden="true"></i>
                    Clear
                </button>
            @endif

            <x-atoms.button type="button" wire:click="$set('showNewChapterModal', true)" variant="primary" icon="fa-plus">New Chapter</x-atoms.button>
        </div>
    </div>

    <p id="outline-table-scroll-hint" class="mb-2 flex items-center justify-end gap-1.5 text-xs text-slate-500 dark:text-slate-400">
        <i class="fa-solid fa-arrows-left-right text-[10px]" aria-hidden="true"></i>
        Scroll horizontally to view all columns.
    </p>
    <div class="outline-table-scroll overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800" role="region" aria-label="Chapter and scene outline table" aria-describedby="outline-table-scroll-hint" tabindex="0">
        <table class="w-full min-w-[1200px] table-fixed text-sm">
            <caption class="sr-only">Chapters and scenes with status, point-of-view character, location, storylines, word count, and available actions.</caption>
            <thead class="bg-slate-50 tracking-wider text-slate-500 uppercase dark:bg-slate-800/60">
                <tr>
                    <th class="w-10 px-4 py-3 text-center align-middle text-xs whitespace-nowrap" scope="col">#</th>
                    <th class="w-[28%] px-4 py-3 text-left align-middle text-xs" scope="col">Title / Summary</th>
                    <th class="w-28 px-4 py-3 text-left align-middle text-xs whitespace-nowrap" scope="col">Status</th>
                    <th class="w-36 px-4 py-3 text-left align-middle text-xs whitespace-nowrap" scope="col">POV Character</th>
                    <th class="w-32 px-4 py-3 text-left align-middle text-xs whitespace-nowrap" scope="col">Location</th>
                    <th class="w-32 px-4 py-3 text-center align-middle text-xs whitespace-nowrap" scope="col">Storylines</th>
                    <th class="w-24 px-4 py-3 text-right align-middle text-xs whitespace-nowrap" scope="col">Words</th>
                    <th class="w-48 px-4 py-3 text-right align-middle text-xs whitespace-nowrap" scope="col">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 font-sans dark:divide-slate-800">
                @forelse ($chapters as $chapter)
                    <tr class="bg-slate-100/80 font-semibold dark:bg-slate-900">
                        <td class="px-4 py-3 align-middle text-slate-400">
                            <button type="button" @click="toggleChapter({{ $chapter->id }})" class="inline-flex size-7 items-center justify-center rounded-md text-slate-500 hover:bg-slate-200 hover:text-teal-700 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-teal-600 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-teal-300" :aria-expanded="!collapsedChapters[{{ $chapter->id }}]" aria-label="Toggle chapter {{ $chapter->title }}">
                                <i class="fa-solid text-[10px]" :class="collapsedChapters[{{ $chapter->id }}] ? 'fa-chevron-right' : 'fa-chevron-down'" aria-hidden="true"></i>
                            </button>
                        </td>
                        <td class="px-4 py-3 align-middle">
                            <div class="flex items-center gap-2">
                                <i class="fa-regular fa-folder-open text-teal-600" aria-hidden="true"></i>
                                <span>{{ $chapter->title }}</span>
                                <span class="text-xs font-normal text-slate-500 dark:text-slate-400">({{ $chapter->scenes->count() }} scenes)</span>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <x-atoms.badge :variant="$chapter->status">{{ $chapter->status }}</x-atoms.badge>
                        </td>
                        <td class="px-4 py-3 text-left text-slate-500 dark:text-slate-400">—</td>
                        <td class="px-4 py-3 text-left text-slate-500 dark:text-slate-400">—</td>
                        <td class="px-4 py-3 text-center text-slate-500 dark:text-slate-400">—</td>
                        <td class="px-4 py-3 text-right font-medium whitespace-nowrap tabular-nums">{{ $chapter->scenes->sum(fn($scene) => $scene->word_count ?: $calculateWordCount($scene->content ?? '')) }}w</td>
                        <td class="px-4 py-3 text-right align-middle">
                            <div class="inline-flex items-center justify-end gap-1 whitespace-nowrap">
                                <button type="button" wire:click="moveChapter({{ $chapter->id }}, 'up')" title="Move chapter up" aria-label="Move chapter {{ $chapter->title }} up" class="outline-table-action">
                                    <i class="fa-solid fa-arrow-up text-[10px]" aria-hidden="true"></i>
                                </button>
                                <button type="button" wire:click="moveChapter({{ $chapter->id }}, 'down')" title="Move chapter down" aria-label="Move chapter {{ $chapter->title }} down" class="outline-table-action">
                                    <i class="fa-solid fa-arrow-down text-[10px]" aria-hidden="true"></i>
                                </button>
                                <button type="button" wire:click="editChapter({{ $chapter->id }})" title="Rename chapter" aria-label="Rename chapter {{ $chapter->title }}" class="outline-table-action">
                                    <i class="fa-solid fa-pen text-[10px]" aria-hidden="true"></i>
                                </button>
                                <button type="button" wire:click="createScene({{ $chapter->id }}, {{ $editorRevision }})" title="Add scene" aria-label="Add scene to chapter {{ $chapter->title }}" class="outline-table-action">
                                    <i class="fa-solid fa-plus text-[10px]" aria-hidden="true"></i>
                                </button>
                            </div>
                        </td>
                    </tr>

                    @forelse ($chapter->scenes as $scene)
                        <tr x-show="! collapsedChapters[{{ $chapter->id }}]" class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                            <td class="px-4 py-3 pl-5 align-middle text-slate-400">
                                <span class="text-xs tabular-nums">{{ $loop->iteration }}</span>
                            </td>
                            <td class="px-4 py-3 pl-8 align-middle">
                                <div class="flex items-center gap-2">
                                    @if ($scene->storylines->first())
                                        <span class="h-2 w-2 shrink-0 rounded-full" style="background-color: {{ $scene->storylines->first()->colorForDisplay() }}" aria-hidden="true"></span>
                                    @else
                                        <i class="fa-regular fa-file text-slate-400" aria-hidden="true"></i>
                                    @endif
                                    <button type="button" wire:click="selectScene({{ $scene->id }}, {{ $editorRevision }}); setTab('editor');" aria-label="Open scene {{ $scene->title }} in editor" class="truncate text-sm font-semibold hover:text-teal-600 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-teal-600">{{ $scene->title }}</button>
                                </div>
                                @if ($scene->summary)
                                    <p class="mt-1 line-clamp-1 pl-4 text-xs text-slate-500 dark:text-slate-400">{{ $scene->summary }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3 align-middle">
                                <x-atoms.badge :variant="$scene->status">{{ $scene->status }}</x-atoms.badge>
                            </td>
                            <td class="px-4 py-3 text-left align-middle">{{ $scene->povCharacter?->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-left align-middle">{{ $scene->setting?->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-center align-middle">
                                @foreach ($scene->storylines as $storyline)
                                    <span class="mr-1 inline-block h-2.5 w-2.5 rounded-full" style="background-color: {{ $storyline->colorForDisplay() }}" role="img" aria-label="Storyline: {{ $storyline->title }}" title="{{ $storyline->title }}"></span>
                                @endforeach
                            </td>
                            <td class="px-4 py-3 text-right align-middle font-medium whitespace-nowrap tabular-nums">{{ $scene->word_count ?: $calculateWordCount($scene->content ?? '') }}w</td>
                            <td class="px-4 py-3 text-right align-middle">
                                <div class="inline-flex items-center justify-end gap-1 whitespace-nowrap">
                                    <button type="button" wire:click="moveScene({{ $scene->id }}, 'up')" title="Move scene up" aria-label="Move scene {{ $scene->title }} up" class="outline-table-action">
                                        <i class="fa-solid fa-arrow-up text-[10px]" aria-hidden="true"></i>
                                    </button>
                                    <button type="button" wire:click="moveScene({{ $scene->id }}, 'down')" title="Move scene down" aria-label="Move scene {{ $scene->title }} down" class="outline-table-action">
                                        <i class="fa-solid fa-arrow-down text-[10px]" aria-hidden="true"></i>
                                    </button>
                                    <button type="button" wire:click="openQuickEditCard({{ $scene->id }})" title="Edit index card" aria-label="Edit index card for scene {{ $scene->title }}" class="outline-table-action">
                                        <i class="fa-solid fa-pen text-[10px]" aria-hidden="true"></i>
                                    </button>
                                    <button type="button" wire:click="selectScene({{ $scene->id }}, {{ $editorRevision }}); setTab('editor');" title="Write scene" aria-label="Write scene {{ $scene->title }} in editor" class="outline-table-action outline-table-action--primary">
                                        <i class="fa-solid fa-pen-nib text-[10px]" aria-hidden="true"></i>
                                    </button>
                                    <button type="button" wire:click="deleteSelectedScene({{ $scene->id }})" wire:confirm="Are you sure you want to delete this scene?" class="outline-table-action outline-table-action--danger" title="Delete scene" aria-label="Delete scene {{ $scene->title }}">
                                        <i class="fa-solid fa-trash-can text-[10px]" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr x-show="! collapsedChapters[{{ $chapter->id }}]">
                            <td colspan="8" class="px-8 py-3 text-xs text-slate-500 italic dark:text-slate-400">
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
                                <button type="button" wire:click="resetOutlineSearch" class="mt-2 inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white/80 px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-100 hover:text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                                    <i class="fa-solid fa-xmark text-[10px]" aria-hidden="true"></i>
                                    Clear search
                                </button>
                            @else
                                <p>No outline records found.</p>
                                <button type="button" wire:click="$set('showNewChapterModal', true)" class="mt-2 inline-flex items-center gap-1 rounded-lg bg-teal-600 px-2.5 py-1 text-xs font-semibold text-white hover:bg-teal-700 dark:bg-teal-500 dark:hover:bg-teal-600">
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
