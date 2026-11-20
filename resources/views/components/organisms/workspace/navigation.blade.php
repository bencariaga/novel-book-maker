@props(['activeTab' => 'editor', 'editorRevision' => 0])

<div class="surface-card flex flex-wrap gap-1 p-1.5" role="group" aria-label="Workspace sections">
    @foreach ([
        ['id' => 'editor', 'label' => 'Editor (Redaction)', 'icon' => 'fa-feather-pointed'],
        ['id' => 'corkboard', 'label' => 'Corkboard / Cards', 'icon' => 'fa-table-cells-large'],
        ['id' => 'outline', 'label' => 'Outline', 'icon' => 'fa-list-ul'],
        ['id' => 'premise', 'label' => 'Premise & Synopsis', 'icon' => 'fa-lightbulb'],
        ['id' => 'characters', 'label' => 'Characters', 'icon' => 'fa-users'],
        ['id' => 'storylines', 'label' => 'Plots & Storylines', 'icon' => 'fa-diagram-project'],
        ['id' => 'matrix', 'label' => 'Progression Matrix', 'icon' => 'fa-table-cells'],
        ['id' => 'timeline', 'label' => 'Timeline & Chronology', 'icon' => 'fa-clock-rotate-left'],
        ['id' => 'world', 'label' => 'World & Settings', 'icon' => 'fa-earth-americas'],
        ['id' => 'infos', 'label' => 'Metadata & Goals', 'icon' => 'fa-book-open'],
        ['id' => 'export', 'label' => 'Import / Export', 'icon' => 'fa-file-export'],
    ] as $tab)
        <button
            type="button"
            wire:click="setTab('{{ $tab['id'] }}', {{ $editorRevision }})"
            aria-pressed="{{ $activeTab === $tab['id'] ? 'true' : 'false' }}"
            @if ($activeTab === $tab['id']) aria-current="page" @endif
            class="flex items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-bold whitespace-nowrap {{ $activeTab === $tab['id'] ? 'bg-teal-700 text-white shadow-xs ring-2 ring-teal-300 dark:ring-teal-800' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-200' }}"
        >
            <i class="fa-solid {{ $tab['icon'] }} text-xs" aria-hidden="true"></i>
            <span>{{ $tab['label'] }}</span>
        </button>
    @endforeach
</div>
