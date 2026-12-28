@props ([
    'selectedTimeline',
    'franchiseEvents',
    'timelines',
    'timelineScope',
    'selectedTimelineId',
    'timelineSortDirection',
    'timelineEvents',
    'editorRevision',
    'timelineImportanceFilter' => 'all',
    'timelineSearch' => '',
])

<div class="space-y-6">
    {{-- Header Actions --}}
    <div class="surface-card flex flex-col justify-between gap-4 p-5 sm:flex-row sm:items-center">
        <div>
            <div class="flex items-center gap-2">
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-teal-100 text-teal-700 dark:bg-teal-900/50 dark:text-teal-300">
                    <i class="fa-solid fa-clock-rotate-left text-sm"></i>
                </span>
                <h2 class="font-display text-2xl font-bold">Chronology</h2>
            </div>
            <p class="mt-1 text-xs text-slate-500">Order in-universe historical milestones, story arcs, and scene events chronologically, separate from manuscript reading order.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <x-atoms.button type="button" wire:click="$set('showNewTimelineModal', true)" variant="secondary" icon="fa-plus">New Timeline</x-atoms.button>

            @if ($selectedTimeline)
                <x-atoms.button type="button" wire:click="$set('showNewEventModal', true)" variant="primary" icon="fa-calendar-plus">Add Event</x-atoms.button>

                @if ($franchiseEvents->isNotEmpty())
                    <x-atoms.button type="button" wire:click="$set('showAttachEventModal', true)" variant="secondary" icon="fa-link">Link Canon Event</x-atoms.button>
                @endif
            @endif
        </div>
    </div>

    {{-- Timeline Bar: Selector & Scope Filter --}}
    <div class="surface-card space-y-4 p-4">
        <div class="grid gap-4 lg:grid-cols-2">
            <section class="min-w-0 space-y-3" aria-label="Timeline scope and selection">
                <div class="space-y-1.5">
                    <p class="text-[11px] font-bold tracking-wider text-slate-400 uppercase">Timeline scope</p>
                    <div class="inline-flex flex-wrap rounded-lg border border-slate-200 bg-slate-50 p-1 dark:border-slate-800 dark:bg-slate-900" role="group" aria-label="Timeline scope">
                        <button type="button" wire:click="setTimelineScope('novel')" aria-pressed="{{ $timelineScope === 'novel' ? 'true' : 'false' }}" class="min-h-9 rounded-md px-3 py-1.5 text-xs font-semibold {{ $timelineScope === 'novel' ? 'bg-teal-600 text-white' : 'text-slate-600 dark:text-slate-400' }}">Novel Timelines</button>
                        <button type="button" wire:click="setTimelineScope('franchise')" aria-pressed="{{ $timelineScope === 'franchise' ? 'true' : 'false' }}" class="min-h-9 rounded-md px-3 py-1.5 text-xs font-semibold {{ $timelineScope === 'franchise' ? 'bg-teal-600 text-white' : 'text-slate-600 dark:text-slate-400' }}">Franchise Canon</button>
                    </div>
                </div>

                @if ($timelines->isNotEmpty())
                    <div class="space-y-1.5">
                        <p class="text-[11px] font-bold tracking-wider text-slate-400 uppercase">Available timelines</p>
                        <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Available timelines">
                            @foreach ($timelines as $tLine)
                                <button type="button" wire:click="selectTimeline({{ $tLine->id }})" aria-pressed="{{ $selectedTimelineId === $tLine->id ? 'true' : 'false' }}" class="inline-flex min-h-9 items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-medium {{ $selectedTimelineId === $tLine->id ? 'bg-teal-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700' }}">
                                    <i class="fa-solid fa-timeline text-[10px]" aria-hidden="true"></i>
                                    <span>{{ $tLine->name }}</span>
                                    <span class="rounded-full px-1 text-[10px] {{ $selectedTimelineId === $tLine->id ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-600 dark:bg-slate-700 dark:text-slate-300' }}">{{ $tLine->events_count }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif
            </section>

            <section class="min-w-0 space-y-2" aria-label="Event search and filters">
                <p class="text-[11px] font-bold tracking-wider text-slate-400 uppercase">Search and filter events</p>
                <div class="grid gap-2 sm:grid-cols-[minmax(0,1fr)_auto]">
                    <div class="sm:col-span-2">
                        <x-molecules.search-input wire-model="timelineSearch" debounce="300ms" placeholder="Search events..." aria-label="Search timeline events" wrapper-class="relative w-full" input-class="field-input h-10 w-full pl-9 pr-3 text-sm" icon-class="pl-3" :show-shortcut="false" />
                    </div>

                    <label class="sr-only" for="timeline-importance-filter">Filter events by importance</label>
                    <select id="timeline-importance-filter" wire:model.live="timelineImportanceFilter" class="field-input h-10 w-full text-sm">
                        <option value="all">All Importance</option>
                        <option value="major">Major Milestones</option>
                        <option value="normal">Normal Events</option>
                        <option value="minor">Minor Beats</option>
                    </select>

                    <div class="flex items-center gap-2">
                        <button type="button" wire:click="$set('timelineSortDirection', '{{ $timelineSortDirection === 'asc' ? 'desc' : 'asc' }}')" aria-label="Sort chronology {{ $timelineSortDirection === 'asc' ? 'ascending' : 'descending' }}" aria-pressed="{{ $timelineSortDirection === 'asc' ? 'true' : 'false' }}" class="inline-flex h-10 min-w-20 items-center justify-center gap-1 rounded-lg border border-slate-200 px-2.5 text-xs font-medium text-slate-600 hover:bg-slate-100 dark:border-slate-800 dark:text-slate-300 dark:hover:bg-slate-800" title="Toggle Chronological Direction">
                            <i class="fa-solid {{ $timelineSortDirection === 'asc' ? 'fa-arrow-down-short-wide' : 'fa-arrow-up-wide-short' }}" aria-hidden="true"></i>
                            <span>{{ strtoupper($timelineSortDirection) }}</span>
                        </button>

                        @if ($timelineScope !== 'novel' || $timelineImportanceFilter !== 'all' || $timelineSearch !== '')
                            <button type="button" wire:click="resetTimelineFilters" class="inline-flex h-10 items-center rounded-lg border border-slate-200 bg-white/80 px-2.5 text-xs font-semibold text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:border-slate-800 dark:bg-slate-900/80 dark:text-slate-300 dark:hover:bg-slate-800" title="Reset timeline scope, importance, and search" aria-label="Reset timeline scope, importance, and search">
                                <i class="fa-solid fa-xmark mr-1 text-[10px]" aria-hidden="true"></i>
                                Reset
                            </button>
                        @endif
                    </div>
                </div>
            </section>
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
                    <button type="button" wire:click="$set('showEditTimelineModal', true)" class="text-xs text-slate-400 hover:text-teal-600">
                        <i class="fa-solid fa-pen mr-1 text-[10px]"></i>
                        Edit Timeline
                    </button>
                    <button type="button" wire:click="deleteTimeline({{ $selectedTimeline->id }})" wire:confirm="Delete this timeline? Events and manuscript scenes will remain preserved." class="text-xs text-slate-400 hover:text-rose-500">
                        <i class="fa-solid fa-trash-can mr-1 text-[10px]"></i>
                        Delete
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
                        <div class="surface-card {{ $cardBorder }} p-4.5 space-y-3  hover:shadow-md">
                            <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-start">
                                <div class="space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 font-mono text-xs font-bold tracking-wide text-slate-800 dark:bg-slate-800 dark:text-slate-200">
                                            <i class="fa-regular fa-calendar mr-1.5 text-[10px] text-teal-600"></i>
                                            {{ $tEvent->date_label }}
                                        </span>

                                        <span class="rounded px-1.5 py-0.2 text-[10px] font-bold uppercase tracking-wider {{ $badgeColor }}">{{ $tEvent->importance }}</span>

                                        @if ($tEvent->storyline)
                                            <span class="inline-flex items-center gap-1 rounded px-1.5 py-0.5 text-[10px] font-bold text-white" style="background-color: {{ $tEvent->storyline->colorForDisplay() }}">
                                                <i class="fa-solid fa-diagram-project text-[9px]"></i>
                                                {{ $tEvent->storyline->title }}
                                            </span>
                                        @endif
                                    </div>

                                    <h3 class="font-display text-base font-bold text-slate-900 dark:text-slate-100">{{ $tEvent->event->name }}</h3>
                                </div>

                                {{-- Actions & Ordering --}}
                                <div class="flex shrink-0 items-center gap-1">
                                    <button type="button" wire:click="moveTimelineEvent({{ $tEvent->id }}, 'up')" class="rounded p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-teal-600 dark:hover:bg-slate-800" title="Move Earlier" aria-label="Move event {{ $tEvent->event->name }} earlier">
                                        <i class="fa-solid fa-chevron-up text-xs" aria-hidden="true"></i>
                                    </button>
                                    <button type="button" wire:click="moveTimelineEvent({{ $tEvent->id }}, 'down')" class="rounded p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-teal-600 dark:hover:bg-slate-800" title="Move Later" aria-label="Move event {{ $tEvent->event->name }} later">
                                        <i class="fa-solid fa-chevron-down text-xs" aria-hidden="true"></i>
                                    </button>
                                    <button type="button" wire:click="deleteTimelineEvent({{ $tEvent->id }})" wire:confirm="Remove this event from the timeline sequence?" class="rounded p-1 text-slate-400 hover:bg-rose-50 hover:text-rose-500 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-rose-500 dark:hover:bg-rose-950/40" title="Remove from Timeline" aria-label="Remove event {{ $tEvent->event->name }} from timeline">
                                        <i class="fa-solid fa-trash-can text-xs" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>

                            {{-- Description --}}
                            <p class="text-xs leading-relaxed text-slate-600 dark:text-slate-300">{{ $tEvent->notes ?: ($tEvent->event->description ?: 'No detailed narrative notes for this event.') }}</p>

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
                                    <button type="button" wire:click="selectScene({{ $tEvent->scene->id }}, {{ $editorRevision }})" class="inline-flex items-center gap-1.5 rounded-lg bg-teal-50 px-2.5 py-1 text-xs font-semibold text-teal-800 hover:bg-teal-600 hover:text-white focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-teal-600 dark:bg-teal-950/60 dark:text-teal-300 dark:hover:bg-teal-600" title="Open associated manuscript scene in editor" aria-label="Open associated scene {{ $tEvent->scene->title ?: 'Scene' }} in editor">
                                        <i class="fa-solid fa-clapperboard text-[10px]" aria-hidden="true"></i>
                                        <span>{{ $tEvent->scene->chapter->title ?? 'Chapter' }}: {{ $tEvent->scene->title ?: 'Scene' }} &rarr;</span>
                                    </button>
                                @else
                                    <span class="text-[11px] text-slate-500 italic dark:text-slate-400">Historical lore event (no scene)</span>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="surface-card p-12 text-center text-slate-500">
                        <i class="fa-solid fa-timeline mb-3 text-4xl text-slate-400 dark:text-slate-600"></i>
                        @if ($timelineImportanceFilter !== 'all' || $timelineSearch !== '')
                            <h4 class="font-display text-lg font-bold text-slate-700 dark:text-slate-300">No Events Match Filter</h4>
                            <p class="mx-auto mt-1 max-w-sm text-xs text-slate-600 dark:text-slate-400">No timeline events match your current search or importance filter.</p>
                            <div class="mt-4">
                                <x-atoms.button type="button" wire:click="resetTimelineFilters" variant="secondary" icon="fa-xmark">Reset Filters</x-atoms.button>
                            </div>
                        @else
                            <h4 class="font-display text-lg font-bold text-slate-700 dark:text-slate-300">No Events in this Timeline</h4>
                            <p class="mx-auto mt-1 max-w-sm text-xs text-slate-600 dark:text-slate-400">Click "Add Event" to record historical turning points, battles, or pivotal moments, or link existing canon events.</p>
                            <div class="mt-4">
                                <x-atoms.button type="button" wire:click="$set('showNewEventModal', true)" variant="primary" icon="fa-plus">Add First Event</x-atoms.button>
                            </div>
                        @endif
                    </div>
                @endforelse
            </div>
        </div>
    @else
        <div class="surface-card p-12 text-center text-slate-500">
            <i class="fa-solid fa-clock-rotate-left mb-3 text-4xl text-slate-300 dark:text-slate-700"></i>
            <h4 class="font-display text-lg font-bold text-slate-700 dark:text-slate-300">No Timeline Created Yet</h4>
            <p class="mx-auto mt-1 max-w-sm text-xs text-slate-400">Create a timeline to organize your fictional history, major story beats, and scene chronology.</p>
            <div class="mt-4">
                <x-atoms.button type="button" wire:click="$set('showNewTimelineModal', true)" variant="primary" icon="fa-plus">Create First Timeline</x-atoms.button>
            </div>
        </div>
    @endif
</div>
