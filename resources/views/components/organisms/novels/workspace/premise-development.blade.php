@props ([
    'novel',
    'premiseStage',
    'premiseWords',
    'premiseOneSentence',
    'premiseOneParagraph',
])

<div class="mx-auto max-w-5xl space-y-6">
    {{-- Header & Controls --}}
    <div class="surface-card p-5 sm:p-6">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <div class="flex items-center gap-2">
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-teal-100 text-teal-700 dark:bg-teal-900/50 dark:text-teal-300">
                        <i class="fa-solid fa-lightbulb text-sm"></i>
                    </span>
                    <h2 class="font-display text-2xl font-bold">Premise</h2>
                </div>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Progressive narrative architecture inspired by the Snowflake Method. From a single spark to an exhaustive story breakdown.</p>
            </div>

            <div class="flex items-center gap-3">
                <span wire:loading wire:target="autoSavePremise, savePremise, setPremiseStage" class="inline-flex items-center gap-1.5 text-xs text-slate-400">
                    <i class="fa-solid fa-circle-notch text-teal-500"></i>
                    <span>Saving...</span>
                </span>
                <x-atoms.button type="button" wire:click="savePremise" variant="primary" icon="fa-floppy-disk">Save All Stages</x-atoms.button>
            </div>
        </div>

        {{-- Stage Stepper / Navigation Tabs --}}
        <div class="mt-6 border-t border-slate-200/80 pt-4 dark:border-slate-800">
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" wire:click="setPremiseStage('1')" class="group inline-flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-medium  {{ $premiseStage === '1' ? 'bg-teal-600 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700' }}">
                    <span class="inline-flex h-5 w-5 items-center justify-center rounded-full text-[10px] font-bold {{ $premiseStage === '1' ? 'bg-white/25 text-white' : 'bg-slate-200 text-slate-700 dark:bg-slate-700 dark:text-slate-300' }}">1</span>
                    <span>Logline</span>
                    <span class="text-[10px] opacity-75">({{ $premiseWords['1'] }}w)</span>
                </button>

                <button type="button" wire:click="setPremiseStage('2')" class="group inline-flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-medium  {{ $premiseStage === '2' ? 'bg-teal-600 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700' }}">
                    <span class="inline-flex h-5 w-5 items-center justify-center rounded-full text-[10px] font-bold {{ $premiseStage === '2' ? 'bg-white/25 text-white' : 'bg-slate-200 text-slate-700 dark:bg-slate-700 dark:text-slate-300' }}">2</span>
                    <span>Story Summary</span>
                    <span class="text-[10px] opacity-75">({{ $premiseWords['2'] }}w)</span>
                </button>

                <button type="button" wire:click="setPremiseStage('3')" class="group inline-flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-medium  {{ $premiseStage === '3' ? 'bg-teal-600 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700' }}">
                    <span class="inline-flex h-5 w-5 items-center justify-center rounded-full text-[10px] font-bold {{ $premiseStage === '3' ? 'bg-white/25 text-white' : 'bg-slate-200 text-slate-700 dark:bg-slate-700 dark:text-slate-300' }}">3</span>
                    <span>1-Page Synopsis</span>
                    <span class="text-[10px] opacity-75">({{ $premiseWords['3'] }}w)</span>
                </button>

                <button type="button" wire:click="setPremiseStage('4')" class="group inline-flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-medium  {{ $premiseStage === '4' ? 'bg-teal-600 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700' }}">
                    <span class="inline-flex h-5 w-5 items-center justify-center rounded-full text-[10px] font-bold {{ $premiseStage === '4' ? 'bg-white/25 text-white' : 'bg-slate-200 text-slate-700 dark:bg-slate-700 dark:text-slate-300' }}">4</span>
                    <span>Full Story Breakdown</span>
                    <span class="text-[10px] opacity-75">({{ $premiseWords['4'] }}w)</span>
                </button>

                <button type="button" wire:click="setPremiseStage('all')" class="group inline-flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-medium  {{ $premiseStage === 'all' ? 'bg-teal-600 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700' }}">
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
                            <h3 class="font-display text-base font-bold text-slate-900 dark:text-slate-100">Stage 1: Logline & One-Sentence Premise</h3>
                        </div>
                        <span class="text-xs font-medium text-slate-500">
                            {{ $premiseWords['1'] }} words
                            <span class="text-[10px] text-slate-400">(target: ~25-50)</span>
                        </span>
                    </div>

                    <div class="rounded-lg bg-teal-50/70 p-3 text-xs text-teal-900 dark:bg-teal-950/30 dark:text-teal-200">
                        <p class="font-medium"><i class="fa-solid fa-compass mr-1.5"></i>
                        Formula:</p>
                        <p class="mt-0.5 text-slate-600 dark:text-slate-300">When
                        <strong>[Protagonist]</strong>
                        faces
                        <strong>[Inciting Incident]</strong>
                        , they must
                        <strong>[Goal]</strong>
                        or risk
                        <strong>[Catastrophic Stakes]</strong>
                        .</p>
                    </div>

                    <div class="space-y-1">
                        <textarea wire:model.live.debounce.1000ms="premiseOneSentence" wire:blur="autoSavePremise" rows="3" placeholder="Write your sharp, single-sentence story hook here..." class="field-input text-sm leading-relaxed"></textarea>
                        @error ('premiseOneSentence')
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
                            <h3 class="font-display text-base font-bold text-slate-900 dark:text-slate-100">Stage 2: One-Paragraph Story Summary</h3>
                        </div>
                        <span class="text-xs font-medium text-slate-500">
                            {{ $premiseWords['2'] }} words
                            <span class="text-[10px] text-slate-400">(target: ~150-250)</span>
                        </span>
                    </div>

                    {{-- Pinned Stage 1 Reference (when in Stage 2 view) --}}
                    @if ($premiseStage === '2' && !empty($premiseOneSentence))
                        <div class="rounded-lg border border-slate-200/80 bg-slate-50/70 p-3 text-xs dark:border-slate-800 dark:bg-slate-900/60">
                            <span class="font-bold text-teal-700 dark:text-teal-300">
                                <i class="fa-solid fa-quote-left mr-1.5"></i>
                                Stage 1 Foundation:
                            </span>
                            <p class="mt-1 text-slate-600 italic dark:text-slate-300">{{ $premiseOneSentence }}</p>
                        </div>
                    @endif

                    <div class="rounded-lg bg-teal-50/70 p-3 text-xs text-teal-900 dark:bg-teal-950/30 dark:text-teal-200">
                        <p class="font-medium">
                            <i class="fa-solid fa-compass mr-1.5"></i>
                            Structure (Five-Sentence Arc):
                        </p>
                        <p class="mt-0.5 text-slate-600 dark:text-slate-300">1. Story setup & world &bull; 2. First disaster / turning point &bull; 3. Midpoint crisis &bull; 4. Dark night of the soul &bull; 5. Climax and final resolution.</p>
                    </div>

                    <div class="space-y-1">
                        <textarea wire:model.live.debounce.1000ms="premiseOneParagraph" wire:blur="autoSavePremise" rows="6" placeholder="Expand your premise into a five-sentence narrative arc..." class="field-input text-sm leading-relaxed"></textarea>
                        @error ('premiseOneParagraph')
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
                            <h3 class="font-display text-base font-bold text-slate-900 dark:text-slate-100">Stage 3: One-Page Narrative Synopsis</h3>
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
                                    <span class="font-bold text-teal-700 dark:text-teal-300">
                                        <i class="fa-solid fa-quote-left mr-1.5"></i>
                                        Logline:
                                    </span>
                                    <p class="mt-0.5 text-slate-600 italic dark:text-slate-300">{{ $premiseOneSentence }}</p>
                                </div>
                            @endif
                            @if (!empty($premiseOneParagraph))
                                <div class="rounded-lg border border-slate-200/80 bg-slate-50/70 p-3 text-xs dark:border-slate-800 dark:bg-slate-900/60">
                                    <span class="font-bold text-teal-700 dark:text-teal-300">
                                        <i class="fa-solid fa-align-left mr-1.5"></i>
                                        Summary:
                                    </span>
                                    <p class="mt-0.5 line-clamp-3 text-slate-600 dark:text-slate-300">{{ $premiseOneParagraph }}</p>
                                </div>
                            @endif
                        </div>
                    @endif

                    <div class="rounded-lg bg-teal-50/70 p-3 text-xs text-teal-900 dark:bg-teal-950/30 dark:text-teal-200">
                        <p class="font-medium"><i class="fa-solid fa-compass mr-1.5"></i>
                        Guidance:</p>
                        <p class="mt-0.5 text-slate-600 dark:text-slate-300">Expand each sentence of your Stage 2 summary into a full narrative paragraph covering beginning, middle, ending, character decisions, major turning points, and thematic arcs.</p>
                    </div>

                    <div class="space-y-1">
                        <textarea wire:model.live.debounce.1000ms="premiseOnePage" wire:blur="autoSavePremise" rows="10" placeholder="Write your complete one-page synopsis here..." class="field-input text-sm leading-relaxed"></textarea>
                        @error ('premiseOnePage')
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
                            <h3 class="font-display text-base font-bold text-slate-900 dark:text-slate-100">Stage 4: Full Story Breakdown & Master Plot</h3>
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
                                    <span class="font-bold text-teal-700 dark:text-teal-300">
                                        <i class="fa-solid fa-quote-left mr-1.5"></i>
                                        Logline:
                                    </span>
                                    <p class="mt-0.5 text-slate-600 italic dark:text-slate-300">{{ $premiseOneSentence }}</p>
                                </div>
                            @endif
                        </div>
                    @endif

                    <div class="rounded-lg bg-teal-50/70 p-3 text-xs text-teal-900 dark:bg-teal-950/30 dark:text-teal-200">
                        <p class="font-medium"><i class="fa-solid fa-compass mr-1.5"></i>
                        Guidance:</p>
                        <p class="mt-0.5 text-slate-600 dark:text-slate-300">Full narrative treatment covering subplots, multiple character perspectives, major reveals, emotional shifts, world rules, and resolution.</p>
                    </div>

                    <div class="space-y-1">
                        <textarea wire:model.live.debounce.1000ms="fullSynopsis" wire:blur="autoSavePremise" rows="12" placeholder="Write your comprehensive master plot breakdown and narrative notes..." class="field-input text-sm leading-relaxed"></textarea>
                        @error ('fullSynopsis')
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
                    <i class="fa-solid fa-chart-simple mr-1.5 text-teal-600"></i>
                    Narrative Progress
                </h4>
                <div class="space-y-2 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500">Stage 1: Logline</span>
                        <span class="font-semibold {{ $premiseWords['1'] > 0 ? 'text-teal-600 dark:text-teal-400' : 'text-slate-400' }}">{{ $premiseWords['1'] }} w</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500">Stage 2: Summary</span>
                        <span class="font-semibold {{ $premiseWords['2'] > 0 ? 'text-teal-600 dark:text-teal-400' : 'text-slate-400' }}">{{ $premiseWords['2'] }} w</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500">Stage 3: 1-Page Synopsis</span>
                        <span class="font-semibold {{ $premiseWords['3'] > 0 ? 'text-teal-600 dark:text-teal-400' : 'text-slate-400' }}">{{ $premiseWords['3'] }} w</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500">Stage 4: Full Breakdown</span>
                        <span class="font-semibold {{ $premiseWords['4'] > 0 ? 'text-teal-600 dark:text-teal-400' : 'text-slate-400' }}">{{ $premiseWords['4'] }} w</span>
                    </div>
                    <div class="flex items-center justify-between border-t border-slate-200 pt-2 font-bold dark:border-slate-800">
                        <span>Total Premise Words</span>
                        <span class="text-teal-600 dark:text-teal-400">{{ $premiseWords['total'] }} w</span>
                    </div>
                </div>
            </div>

            {{-- Cast & Character Connections --}}
            <div class="surface-card space-y-4 p-4 sm:p-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h4 class="font-display text-sm font-bold text-slate-800 dark:text-slate-200">
                        <i class="fa-solid fa-users mr-1.5 text-teal-600"></i>
                        Cast & Core Characters
                    </h4>
                    <button type="button" wire:click="$set('activeTab', 'characters')" class="text-xs text-teal-600 hover:underline dark:text-teal-400">View Cast &rarr;</button>
                </div>
                <p class="text-[11px] leading-relaxed text-slate-500">Keep these core characters in mind as you develop motivations, turning points, and story stakes.</p>

                @if ($novel->characters->isNotEmpty())
                    <div class="space-y-2.5">
                        @foreach ($novel->characters->take(6) as $character)
                            <div class="flex items-center justify-between gap-3 rounded-lg border border-slate-200/80 px-3 py-2.5 text-xs dark:border-slate-800 dark:bg-slate-900/40">
                                <div class="min-w-0">
                                    <p class="truncate font-bold text-slate-800 dark:text-slate-200">{{ $character->full_name ?: $character->name }}</p>
                                    <p class="truncate text-[11px] text-slate-500">{{ $character->pivot?->role ?: 'Role unspecified' }}</p>
                                </div>
                                @if ($character->pivot?->significance)
                                    <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-400">{{ ucfirst($character->pivot->significance) }}</span>
                                @endif
                            </div>
                        @endforeach
                        @if ($novel->characters->count() > 6)
                            <p class="text-center text-[11px] text-slate-400">+ {{ $novel->characters->count() - 6 }} more characters</p>
                        @endif
                    </div>
                @else
                    <div class="rounded-lg border border-dashed border-slate-300 p-4 text-center text-xs text-slate-500 dark:border-slate-700">
                        <p>No characters created yet.</p>
                        <button type="button" wire:click="$set('activeTab', 'characters')" class="mt-2 text-xs font-medium text-teal-600 hover:underline dark:text-teal-400">Add your protagonist &rarr;</button>
                    </div>
                @endif
            </div>

            {{-- Snowflake Method Quick Tips --}}
            <div class="surface-card space-y-2 p-5 text-xs text-slate-500">
                <h4 class="font-display text-sm font-bold text-slate-800 dark:text-slate-200">
                    <i class="fa-solid fa-snowflake mr-1.5 text-teal-600"></i>
                    Snowflake Methodology
                </h4>
                <p class="leading-relaxed">Good stories grow organically from simple seeds. If you feel stuck, step back to Stage 1 or 2 to clarify who wants what and what stops them.</p>
                <p class="leading-relaxed">Editing an earlier stage will never overwrite your later stages—it simply anchors your evolving draft.</p>
            </div>
        </div>
    </div>
</div>
