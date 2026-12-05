@props (['activeTab' => 'editor', 'editorRevision' => 0])

<div class="surface-card workspace-navigation-grid grid grid-cols-2 gap-2 p-2 md:grid-cols-8 xl:grid-cols-12" role="group" aria-label="Workspace sections">
    @foreach ([
        ['id' => 'editor', 'label' => 'Editor (Redaction)', 'icon' => 'fa-feather-pointed'],
        ['id' => 'world', 'label' => 'World & Settings', 'icon' => 'fa-earth-americas'],
        ['id' => 'corkboard', 'label' => 'Corkboard / Cards', 'icon' => 'fa-table-cells-large'],
        ['id' => 'infos', 'label' => 'Metadata & Goals', 'icon' => 'fa-book-open'],
        ['id' => 'outline', 'label' => 'Outline', 'icon' => 'fa-list-ul'],
        ['id' => 'premise', 'label' => 'Premise & Synopsis', 'icon' => 'fa-lightbulb'],
        ['id' => 'characters', 'label' => 'Characters', 'icon' => 'fa-users'],
        ['id' => 'storylines', 'label' => 'Plots & Storylines', 'icon' => 'fa-diagram-project'],
        ['id' => 'matrix', 'label' => 'Progression Matrix', 'icon' => 'fa-table-cells'],
        ['id' => 'timeline', 'label' => 'Timeline & Chronology', 'icon' => 'fa-clock-rotate-left'],
        ['id' => 'export', 'label' => 'Import / Export', 'icon' => 'fa-file-export'],
    ] as $index => $tab)
        <button type="button" wire:key="workspace-tab-{{ $tab['id'] }}" wire:click="setTab('{{ $tab['id'] }}', {{ $editorRevision }})" aria-pressed="{{ $activeTab === $tab['id'] ? 'true' : 'false' }}" @if ($activeTab === $tab['id']) aria-current="page" @endif class="col-span-1 inline-flex min-h-12 w-full min-w-0 items-center justify-center gap-2 rounded-xl border border-transparent px-1 py-2 text-center text-[14px] font-semibold leading-tight whitespace-normal transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600 md:col-span-2 {{ $index === 6 ? 'xl:col-start-2' : '' }} {{ $index === 8 ? 'md:col-start-2 xl:col-start-auto' : '' }} {{ $activeTab === $tab['id'] ? 'bg-teal-700 text-white shadow-xs ring-2 ring-teal-300 dark:ring-teal-800' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-200' }}">
            <i class="fa-solid {{ $tab['icon'] }} text-xs" aria-hidden="true"></i>
            <span>{{ $tab['label'] }}</span>
        </button>
    @endforeach
</div>
