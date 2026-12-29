@props (['activeTab' => 'metadata', 'editorRevision' => 0])

@php
	$tabGroups = [
		[
			'label' => 'Plan & Structure',
			'tabs' => [
				['id' => 'metadata', 'label' => 'Metadata', 'icon' => 'fa-book-open', 'description' => 'Define novel information and writing goals'],
				['id' => 'premise', 'label' => 'Premise', 'icon' => 'fa-lightbulb', 'description' => 'Establish the central idea and synopsis'],
				['id' => 'outline', 'label' => 'Outline', 'icon' => 'fa-list-ul', 'description' => 'Organize chapters and scenes'],
				['id' => 'board', 'label' => 'Board', 'icon' => 'fa-table-cells-large', 'description' => 'Visually organize and arrange story cards'],
			],
		],
		[
			'label' => 'Cast & World',
			'tabs' => [
				['id' => 'characters', 'label' => 'Characters', 'icon' => 'fa-users', 'description' => 'Develop identities, motivations, and arcs'],
				['id' => 'storylines', 'label' => 'Storylines', 'icon' => 'fa-diagram-project', 'description' => 'Organize interconnected storylines'],
				['id' => 'story-arcs', 'label' => 'Story Arcs', 'icon' => 'fa-table-cells', 'description' => 'Examine character and storyline progression'],
				['id' => 'worldbuilding', 'label' => 'Worldbuilding', 'icon' => 'fa-earth-americas', 'description' => 'Develop settings and encyclopedia entries'],
				['id' => 'chronology', 'label' => 'Chronology', 'icon' => 'fa-clock-rotate-left', 'description' => 'Establish chronological consistency'],
			],
		],
		[
			'label' => 'Write & Tools',
			'tabs' => [
				['id' => 'editor', 'label' => 'Editor', 'icon' => 'fa-feather-pointed', 'description' => 'Write and revise the manuscript'],
				['id' => 'import-export', 'label' => 'Import / Export', 'icon' => 'fa-file-export', 'description' => 'Transfer and back up project data'],
			],
		],
	];
@endphp

<nav aria-label="Workspace sections" class="surface-card space-y-3 p-3">
    <div class="grid gap-3 lg:grid-cols-[1fr_1.25fr_auto]">
        @foreach ($tabGroups as $group)
            <div class="space-y-1.5">
                <p class="px-1 text-[10px] font-bold tracking-widest text-slate-400 uppercase dark:text-slate-500">{{ $group['label'] }}</p>
                <div class="flex flex-wrap gap-1.5">
                    @foreach ($group['tabs'] as $tab)
                        @php
							$isActive = $activeTab === $tab['id'];
						@endphp
                        <button type="button" wire:key="workspace-tab-{{ $tab['id'] }}" wire:click="setTab('{{ $tab['id'] }}', {{ $editorRevision }})" wire:loading.attr="aria-busy" wire:target="setTab('{{ $tab['id'] }}', {{ $editorRevision }})" title="{{ $tab['description'] }}" :aria-pressed="!workflowModalOpen && {{ $isActive ? 'true' : 'false' }} ? 'true' : 'false'" @if ($isActive) :aria-current="!workflowModalOpen ? 'page' : null" @endif class="inline-flex min-h-9 items-center gap-1.5 rounded-xl border border-transparent px-2.5 py-1.5 text-xs font-semibold leading-tight transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600" :class="!workflowModalOpen && {{ $isActive ? 'true' : 'false' }} ? 'bg-teal-700 text-white shadow-xs ring-2 ring-teal-300 dark:ring-teal-800' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-slate-100'">
                            <i class="fa-solid {{ $tab['icon'] }} text-[11px] shrink-0" aria-hidden="true" wire:loading.remove wire:target="setTab('{{ $tab['id'] }}', {{ $editorRevision }})"></i>
                            <i class="fa-solid fa-spinner fa-spin shrink-0 text-[11px]" aria-hidden="true" wire:loading.inline-block wire:target="setTab('{{ $tab['id'] }}', {{ $editorRevision }})"></i>
                            <span>{{ $tab['label'] }}</span>
                        </button>
                    @endforeach

                    @if ($group['label'] === 'Write & Tools')
                        <button type="button" @click="workflowModalOpen = true" aria-haspopup="dialog" :aria-expanded="workflowModalOpen ? 'true' : 'false'" title="Open the workspace workflow guide" class="inline-flex min-h-9 items-center gap-1.5 rounded-xl border border-transparent px-2.5 py-1.5 text-xs leading-tight font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600" :class="workflowModalOpen ? 'bg-teal-700 text-white shadow-xs ring-2 ring-teal-300 dark:ring-teal-800' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-slate-100'">
                            <i class="fa-solid fa-compass shrink-0 text-[11px]" aria-hidden="true"></i>
                            <span>Workflow</span>
                        </button>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</nav>
