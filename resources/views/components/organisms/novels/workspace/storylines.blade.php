@props (['storylines', 'editorRevision' => 0])

<section class="space-y-6">
    <div class="surface-card flex flex-col justify-between gap-4 p-5 sm:flex-row sm:items-center">
        <div>
            <div class="flex items-center gap-2">
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-teal-100 text-teal-700 dark:bg-teal-900/50 dark:text-teal-300">
                    <i class="fa-solid fa-diagram-project text-sm" aria-hidden="true"></i>
                </span>
                <h2 class="font-display text-2xl font-bold">Storylines</h2>
            </div>
            <p class="mt-1 text-xs text-slate-500">Color-coded narrative threads assigned across scenes to track parallel plots, subplots, and thematic progression.</p>
        </div>
        <x-atoms.button type="button" wire:click="$set('showNewStorylineModal', true)" variant="primary" icon="fa-plus">New Storyline</x-atoms.button>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        @forelse ($storylines as $sLine)
            <article class="surface-card flex h-full min-w-0 flex-col justify-between border-t-4 p-5 hover:shadow-md" style="border-top-color: {{ $sLine->colorForDisplay() }}">
                <div class="space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <h3 class="font-display flex min-w-0 flex-1 items-center gap-2 text-lg font-bold text-slate-900 dark:text-slate-100">
                            <span class="h-3 w-3 shrink-0 rounded-full" style="background-color: {{ $sLine->colorForDisplay() }}" aria-hidden="true"></span>
                            <span class="min-w-0 break-words">{{ $sLine->title }}</span>
                        </h3>
                        <div class="flex shrink-0 items-center gap-1.5">
                            <button type="button" wire:click="editStoryline({{ $sLine->id }})" class="flex h-7 w-7 items-center justify-center rounded-lg text-slate-400 hover:bg-teal-50 hover:text-teal-600 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-teal-600 dark:hover:bg-teal-950/40" aria-label="Edit {{ $sLine->title }}">
                                <i class="fa-solid fa-pen text-xs" aria-hidden="true"></i>
                            </button>
                            <button type="button" wire:click="deleteStoryline({{ $sLine->id }})" wire:confirm="Delete storyline '{{ $sLine->title }}'? Scenes will remain preserved." class="flex h-7 w-7 items-center justify-center rounded-lg text-slate-400 hover:bg-rose-50 hover:text-rose-500 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-rose-500 dark:hover:bg-rose-950/40" aria-label="Delete {{ $sLine->title }}">
                                <i class="fa-solid fa-trash-can text-xs" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <p class="text-xs leading-relaxed break-words text-slate-600 dark:text-slate-300">{{ $sLine->description ?: 'No plotline description entered.' }}</p>

                    <div class="space-y-2 border-t border-slate-100 pt-3 dark:border-slate-800">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-bold tracking-wider text-slate-400 uppercase">Connected Scenes</span>
                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300">{{ $sLine->scenes_count }}</span>
                        </div>
                        <div class="max-h-36 space-y-1.5 overflow-y-auto pr-1">
                            @forelse ($sLine->scenes as $assignedScene)
                                <button type="button" wire:click="selectScene({{ $assignedScene->id }}, {{ $editorRevision }}); setTab('editor');" class="flex w-full min-w-0 cursor-pointer items-start justify-between gap-2 rounded-md bg-slate-50 p-1.5 text-left text-xs hover:bg-teal-50 dark:bg-slate-900/60 dark:hover:bg-teal-950/40">
                                    <span class="min-w-0 flex-1 font-medium break-words text-slate-700 dark:text-slate-300">{{ $assignedScene->title ?: 'Untitled Scene' }}</span>
                                    <span class="max-w-[40%] shrink-0 text-right text-[10px] text-slate-400">{{ $assignedScene->chapter->title ?? 'Chapter' }}</span>
                                </button>
                            @empty
                                <p class="text-[11px] text-slate-400 italic">No scenes assigned yet.</p>
                            @endforelse
                        </div>
                    </div>
                </div>

                <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3 text-xs text-slate-400 dark:border-slate-800">
                    <span class="inline-flex items-center gap-1">
                        <i class="fa-solid fa-clapperboard text-[10px]" aria-hidden="true"></i>
                        {{ $sLine->scenes_count }} {{ Str::plural('scene', $sLine->scenes_count) }}
                    </span>
                    <button type="button" wire:click="$set('activeTab', 'story-arcs')" class="font-medium whitespace-nowrap text-teal-600 hover:underline dark:text-teal-400">View in Story Arcs &rarr;</button>
                </div>
            </article>
        @empty
            <div class="col-span-full">
                <x-molecules.empty-state title="No storylines created yet" description="Create parallel plot threads (e.g. main quest, romance subplot, political rivalry) to track across scenes." icon="fa-diagram-project" />
            </div>
        @endforelse
    </div>
</section>
