@props (['editorRevision' => 0])

@php
	$steps = [
		[
			'tab' => 'metadata',
			'label' => 'Metadata',
			'icon' => 'fa-book-open',
			'purpose' => 'Establish the novel\'s title, genre, series details, and target word count.',
			'accomplish' => 'Set your project identity and measurable writing goals.',
			'when' => 'Useful at project kickoff or whenever scope and targets evolve.',
			'supports' => 'Premise',
		],
		[
			'tab' => 'premise',
			'label' => 'Premise',
			'icon' => 'fa-lightbulb',
			'purpose' => 'Develop the central idea, narrative direction, and story foundation.',
			'accomplish' => 'Draft your logline, summary, and full synopsis.',
			'when' => 'Useful before outlining or when refocusing the core conflict.',
			'supports' => 'Outline',
		],
		[
			'tab' => 'outline',
			'label' => 'Outline',
			'icon' => 'fa-list-ul',
			'purpose' => 'Organize chapters, scenes, and major narrative events.',
			'accomplish' => 'Structure the sequence of chapters and scenes.',
			'when' => 'Useful when turning your synopsis into a concrete chapter plan.',
			'supports' => 'Board',
		],
		[
			'tab' => 'board',
			'label' => 'Board',
			'icon' => 'fa-table-cells-large',
			'purpose' => 'Visually arrange and organize scenes and story elements.',
			'accomplish' => 'Review scene cards, filter by status, and refine pacing.',
			'when' => 'Useful for spotting structural gaps and reordering beats.',
			'supports' => 'Characters',
		],
		[
			'tab' => 'characters',
			'label' => 'Characters',
			'icon' => 'fa-users',
			'purpose' => 'Develop character identities, personalities, motivations, relationships, and arcs.',
			'accomplish' => 'Build detailed profiles and track scene appearances.',
			'when' => 'Useful whenever introducing cast members or deepening motivations.',
			'supports' => 'Stories',
		],
		[
			'tab' => 'storylines',
			'label' => 'Storylines',
			'icon' => 'fa-diagram-project',
			'purpose' => 'Organize storylines, subplots, and narrative developments.',
			'accomplish' => 'Define main plots and subplots to weave through scenes.',
			'when' => 'Useful for managing multi-thread narratives.',
			'supports' => 'Matrix',
		],
		[
			'tab' => 'story-arcs',
			'label' => 'Story Arcs',
			'icon' => 'fa-table-cells',
			'purpose' => 'Review character involvement and progression across storylines.',
			'accomplish' => 'Verify balanced character arcs and subplot coverage.',
			'when' => 'Useful during structural audits before or during drafting.',
			'supports' => 'World',
		],
		[
			'tab' => 'worldbuilding',
			'label' => 'Worldbuilding',
			'icon' => 'fa-earth-americas',
			'purpose' => 'Develop settings, locations, cultures, organizations, and worldbuilding elements.',
			'accomplish' => 'Document lore and link settings directly to scenes.',
			'when' => 'Useful for maintaining consistent rules, places, and history.',
			'supports' => 'Timeline',
		],
		[
			'tab' => 'chronology',
			'label' => 'Chronology',
			'icon' => 'fa-clock-rotate-left',
			'purpose' => 'Establish chronology and maintain consistency between events.',
			'accomplish' => 'Order story events and verify cause-and-effect timing.',
			'when' => 'Useful when coordinating parallel plots or complex backstories.',
			'supports' => 'Editor',
		],
		[
			'tab' => 'editor',
			'label' => 'Editor',
			'icon' => 'fa-feather-pointed',
			'purpose' => 'Write, revise, and organize the actual manuscript.',
			'accomplish' => 'Draft scenes with linked characters, settings, and notes.',
			'when' => 'Useful throughout active drafting and revision.',
			'supports' => 'Import / Export',
		],
		[
			'tab' => 'import-export',
			'label' => 'Import / Export',
			'icon' => 'fa-file-export',
			'purpose' => 'Import supported content and export or back up your work.',
			'accomplish' => 'Compile manuscript drafts or back up project data.',
			'when' => 'Useful for backups, sharing drafts, or migrating content.',
			'supports' => 'Revision & sharing',
		],
	];
@endphp

<div x-show="workflowModalOpen" x-cloak x-transition.opacity.duration.150ms x-effect="if (workflowModalOpen) $nextTick(() => $refs.workflowCloseBtn?.focus());" @keydown.escape.window="workflowModalOpen = false" @click.self="workflowModalOpen = false" role="dialog" aria-modal="true" aria-labelledby="workflow-guide-title" class="fixed inset-0 z-50 m-0 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
    <div class="surface-panel flex max-h-[90vh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-slate-800 dark:bg-slate-900">
        <div class="flex items-start justify-between gap-4 border-b border-slate-200/80 px-5 py-4 dark:border-slate-800">
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-compass text-sm text-teal-700 dark:text-teal-400" aria-hidden="true"></i>
                    <h2 id="workflow-guide-title" class="text-base font-bold text-slate-900 dark:text-slate-100">Workspace Workflow Guide</h2>
                </div>
                <p class="text-xs text-slate-600 dark:text-slate-300">This is a suggested beginning-to-end process, not a mandatory sequence. Move freely between any section at any time.</p>
            </div>
            <button type="button" x-ref="workflowCloseBtn" @click="workflowModalOpen = false" class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-200" aria-label="Close workflow guide">
                <i class="fa-solid fa-xmark text-sm" aria-hidden="true"></i>
            </button>
        </div>

        <div class="overflow-y-auto p-5">
            <ol class="grid grid-cols-1 gap-3 md:grid-cols-2">
                @foreach ($steps as $index => $step)
                    <li class="flex flex-col justify-between rounded-xl border border-slate-200/80 bg-slate-50/60 p-3.5 dark:border-slate-800 dark:bg-slate-950/40">
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-teal-100 text-xs font-bold text-teal-800 dark:bg-teal-900/60 dark:text-teal-300">{{ $index + 1 }}</span>
                                    <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">{{ $step['label'] }}</h3>
                                </div>
                                <button type="button" wire:click="setTab('{{ $step['tab'] }}', {{ $editorRevision }})" @click="workflowModalOpen = false" class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-teal-700 transition-colors hover:border-teal-300 hover:bg-teal-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600 dark:border-slate-700 dark:bg-slate-900 dark:text-teal-300 dark:hover:border-teal-700 dark:hover:bg-teal-950/50">
                                    <i class="fa-solid {{ $step['icon'] }} text-[10px]" aria-hidden="true"></i>
                                    <span>Open</span>
                                </button>
                            </div>
                            <p class="text-xs leading-relaxed text-slate-700 dark:text-slate-300">{{ $step['purpose'] }}</p>
                            <dl class="space-y-0.5 text-[11px] text-slate-500 dark:text-slate-400">
                                <div>
                                    <dt class="inline font-semibold text-slate-600 dark:text-slate-300">Goal:</dt>
                                    <dd class="inline">{{ $step['accomplish'] }}</dd>
                                </div>
                                <div>
                                    <dt class="inline font-semibold text-slate-600 dark:text-slate-300">When:</dt>
                                    <dd class="inline">{{ $step['when'] }}</dd>
                                </div>
                                <div>
                                    <dt class="inline font-semibold text-slate-600 dark:text-slate-300">Supports:</dt>
                                    <dd class="inline">{{ $step['supports'] }}</dd>
                                </div>
                            </dl>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>

        <div class="flex items-center justify-end border-t border-slate-200/80 bg-slate-50/60 px-5 py-3 dark:border-slate-800 dark:bg-slate-950/40">
            <button type="button" @click="workflowModalOpen = false" class="secondary-button px-4 py-2 text-xs">Close</button>
        </div>
    </div>
</div>
