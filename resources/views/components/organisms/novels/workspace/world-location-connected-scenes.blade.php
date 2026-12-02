@props ([
    'selectedSetting',
    'scenesGroupedBySetting',
    'editorRevision',
])

<div class="space-y-3 border-t border-slate-200/80 pt-5 dark:border-slate-800">
    <h4 class="font-display text-base font-bold text-slate-900 dark:text-slate-100">
        <i class="fa-solid fa-clapperboard mr-2 text-teal-600"></i>
        Manuscript Scenes Set Here
    </h4>

    @php
        $settingScenes = $scenesGroupedBySetting[$selectedSetting->id] ?? collect();
    @endphp

    <div class="space-y-2">
        @forelse ($settingScenes as $scItem)
            <div class="surface-card flex items-center justify-between p-3">
                <div>
                    <span class="text-xs font-semibold text-teal-600 dark:text-teal-400">{{ $scItem->chapter->title ?? 'Chapter' }}:</span>
                    <span class="ml-1 text-sm font-bold text-slate-900 dark:text-slate-100">{{ $scItem->title ?: 'Untitled Scene' }}</span>
                    <p class="mt-0.5 text-xs text-slate-400">Status: {{ ucfirst($scItem->status) }} &bull; {{ $scItem->word_count }} words</p>
                </div>
                <button type="button" wire:click="selectScene({{ $scItem->id }}, {{ $editorRevision }})" class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-teal-600 hover:text-white dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-teal-600">
                    <i class="fa-solid fa-pen-nib text-[10px]"></i>
                    <span>Open in Editor</span>
                </button>
            </div>
        @empty
            <div class="rounded-xl border border-dashed border-slate-300 p-6 text-center text-xs text-slate-500 dark:border-slate-700">
                <p>No scenes currently set in {{ $selectedSetting->name }}.</p>
                <p class="mt-1 text-[11px] text-slate-400">Assign locations using the Manuscript Editor sidebar.</p>
            </div>
        @endforelse
    </div>
</div>
