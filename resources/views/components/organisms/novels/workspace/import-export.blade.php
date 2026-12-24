@props ([
    'exportFormat',
    'exportScope',
    'allChapters',
    'manuscriptPreview',
    'projectPreview',
])

<div class="space-y-6">
    <div class="surface-card flex items-center gap-3 p-5 sm:p-6">
        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-teal-100 text-teal-700 dark:bg-teal-900/50 dark:text-teal-300">
            <i class="fa-solid fa-file-export text-sm" aria-hidden="true"></i>
        </span>
        <div>
            <h2 class="font-display text-2xl font-bold">Import / Export</h2>
            <p class="text-xs text-slate-500">Transfer manuscript or complete-project data through the formats below.</p>
        </div>
    </div>

    {{-- TOP ROW: MANUSCRIPT EXPORT & IMPORT --}}
    <div class="grid gap-6 lg:grid-cols-2">
        {{-- EXPORT MANUSCRIPT CARD --}}
        <div class="surface-card flex flex-col justify-between space-y-6 p-5 sm:p-6">
            <div class="space-y-4">
                <div>
                    <h2 class="font-display flex items-center gap-2 text-2xl font-bold">
                        <i class="fa-solid fa-file-export text-teal-600"></i>
                        Export Manuscript
                    </h2>
                    <p class="mt-1 text-xs text-slate-500">Compile and download your manuscript in standard publishing and text formats.</p>
                </div>

                <div>
                    <x-atoms.label class="mb-2 text-xs font-bold tracking-wider text-slate-500 uppercase">Format</x-atoms.label>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 p-3  hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-900 {{ $exportFormat === 'markdown' ? 'border-teal-500 ring-1 ring-teal-500' : '' }}">
                            <input type="radio" wire:model.live="exportFormat" value="markdown" class="text-teal-600" />
                            <span class="text-xs font-bold">Markdown (.md)</span>
                        </label>
                        <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 p-3  hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-900 {{ $exportFormat === 'txt' ? 'border-teal-500 ring-1 ring-teal-500' : '' }}">
                            <input type="radio" wire:model.live="exportFormat" value="txt" class="text-teal-600" />
                            <span class="text-xs font-bold">Plain Text (.txt)</span>
                        </label>
                        <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 p-3  hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-900 {{ $exportFormat === 'html' ? 'border-teal-500 ring-1 ring-teal-500' : '' }}">
                            <input type="radio" wire:model.live="exportFormat" value="html" class="text-teal-600" />
                            <span class="text-xs font-bold">HTML Book (.html)</span>
                        </label>
                        <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 p-3  hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-900 {{ $exportFormat === 'docx' ? 'border-teal-500 ring-1 ring-teal-500' : '' }}">
                            <input type="radio" wire:model.live="exportFormat" value="docx" class="text-teal-600" />
                            <span class="text-xs font-bold">MS Word (.doc)</span>
                        </label>
                    </div>
                </div>

                <div>
                    <x-atoms.label class="mb-2 text-xs font-bold tracking-wider text-slate-500 uppercase">Scope</x-atoms.label>
                    <div class="flex gap-4 text-xs">
                        <label class="flex cursor-pointer items-center gap-2">
                            <input type="radio" wire:model.live="exportScope" value="all" class="text-teal-600" />
                            <span>Entire Manuscript</span>
                        </label>
                        <label class="flex cursor-pointer items-center gap-2">
                            <input type="radio" wire:model.live="exportScope" value="selected" class="text-teal-600" />
                            <span>Select Chapters</span>
                        </label>
                    </div>

                    @if ($exportScope === 'selected')
                        <div class="mt-3 max-h-36 space-y-1.5 overflow-y-auto rounded-xl border border-slate-200 p-3 dark:border-slate-800">
                            @foreach ($allChapters as $ch)
                                <label class="flex cursor-pointer items-center gap-2 text-xs">
                                    <input type="checkbox" wire:model.live="exportChapterIds" value="{{ $ch->id }}" class="rounded text-teal-600" />
                                    <span>{{ $ch->title }}</span>
                                </label>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="space-y-2 border-t border-slate-200 pt-3 dark:border-slate-800">
                    <label class="flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300">
                        <x-atoms.checkbox wire:model.live="exportIncludeTitlePage" />
                        Include title page & author header
                    </label>
                    <label class="flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300">
                        <x-atoms.checkbox wire:model.live="exportIncludeTitles" />
                        Include individual scene titles as sub-headings
                    </label>
                    <label class="flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300">
                        <x-atoms.checkbox wire:model.live="exportIncludeNumbering" />
                        Auto-prefix chapter numbers (Chapter 1, Chapter 2...)
                    </label>
                    <label class="flex items-center gap-2 text-xs text-slate-700 dark:text-slate-300">
                        <x-atoms.checkbox wire:model.live="exportIncludeSummary" />
                        Include novel blurb / synopsis
                    </label>
                </div>
            </div>

            <x-atoms.button type="button" wire:click="handleExport" variant="primary" icon="fa-download" full="true">Download Manuscript</x-atoms.button>
        </div>

        {{-- IMPORT MANUSCRIPT CARD --}}
        <div class="surface-card flex flex-col justify-between space-y-6 p-5 sm:p-6">
            <div class="space-y-4">
                <div>
                    <h2 class="font-display flex items-center gap-2 text-2xl font-bold">
                        <i class="fa-solid fa-file-import text-teal-600"></i>
                        Import Manuscript
                    </h2>
                    <p class="mt-1 text-xs text-slate-500">Import chapters and scenes from existing Markdown (.md) or Text (.txt) documents.</p>
                </div>

                <div class="rounded-xl border-2 border-dashed border-slate-300 p-5 text-center dark:border-slate-700">
                    <input type="file" wire:model="importFile" accept=".txt,.md" class="text-xs" />
                    <p class="mt-2 text-xs text-slate-400">Automatically detects
                    <code class="font-mono"># Chapter</code>
                    headings and
                    <code class="font-mono">* * *</code>
                    scene breaks.</p>
                </div>

                @error ('importFile')
                    <span class="text-xs font-bold text-rose-600">{{ $message }}</span>
                @enderror

                @if ($manuscriptPreview)
                    <div class="space-y-3 rounded-xl border border-teal-200 bg-teal-50/50 p-4 dark:border-teal-900/50 dark:bg-teal-950/20">
                        <div class="flex items-center justify-between">
                            <h4 class="text-xs font-bold text-teal-800 dark:text-teal-300">Extraction Preview</h4>
                            <span class="text-[11px] text-slate-500">{{ $manuscriptPreview['filename'] }}</span>
                        </div>
                        <div class="grid grid-cols-3 gap-2 text-center text-xs">
                            <div class="rounded-lg bg-white p-2 shadow-xs dark:bg-slate-800">
                                <div class="font-bold text-teal-600">{{ $manuscriptPreview['chapter_count'] }}</div>
                                <div class="text-[10px] text-slate-400 uppercase">Chapters</div>
                            </div>
                            <div class="rounded-lg bg-white p-2 shadow-xs dark:bg-slate-800">
                                <div class="font-bold text-teal-600">{{ $manuscriptPreview['scene_count'] }}</div>
                                <div class="text-[10px] text-slate-400 uppercase">Scenes</div>
                            </div>
                            <div class="rounded-lg bg-white p-2 shadow-xs dark:bg-slate-800">
                                <div class="font-bold text-teal-600">{{ number_format($manuscriptPreview['total_words']) }}</div>
                                <div class="text-[10px] text-slate-400 uppercase">Words</div>
                            </div>
                        </div>

                        <div>
                            <x-atoms.label class="mb-1 text-[11px] font-bold tracking-wider text-slate-500 uppercase">Import Strategy</x-atoms.label>
                            <div class="flex gap-4 text-xs">
                                <label class="flex cursor-pointer items-center gap-2">
                                    <input type="radio" wire:model.live="importMode" value="append" class="text-teal-600" />
                                    <span>Append to existing novel</span>
                                </label>
                                <label class="flex cursor-pointer items-center gap-2">
                                    <input type="radio" wire:model.live="importMode" value="replace" class="text-rose-600" />
                                    <span class="font-semibold text-rose-600 dark:text-rose-400">Replace existing chapters</span>
                                </label>
                            </div>
                            @error ('importMode')
                                <span class="mt-1 block text-xs text-rose-600" role="alert">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="flex gap-2">
                            <x-atoms.button type="button" wire:click="commitManuscriptImport" variant="primary" size="sm" icon="fa-check">Confirm & Import</x-atoms.button>
                            <x-atoms.button type="button" wire:click="cancelManuscriptImport" variant="secondary" size="sm">Cancel</x-atoms.button>
                        </div>
                    </div>
                @else
                    <x-atoms.button type="button" wire:click="analyzeManuscriptFile" wire:loading.attr="disabled" variant="secondary" icon="fa-magnifying-glass" full="true">Analyze & Preview File</x-atoms.button>
                @endif
            </div>
        </div>
    </div>

    {{-- BOTTOM ROW: COMPLETE PROJECT BACKUP & RESTORE --}}
    <div class="grid gap-6 lg:grid-cols-2">
        {{-- PROJECT BACKUP CARD --}}
        <div class="surface-card flex flex-col justify-between space-y-6 p-5 sm:p-6">
            <div class="space-y-4">
                <div>
                    <h2 class="font-display flex items-center gap-2 text-2xl font-bold">
                        <i class="fa-solid fa-box-archive text-indigo-600"></i>
                        Project Backup & Archive
                    </h2>
                    <p class="mt-1 text-xs text-slate-500">Export a complete, standalone JSON backup containing your novel, chapters, scenes, characters, worldbuilding, storylines, and chronological timelines.</p>
                </div>

                <div class="rounded-xl border border-indigo-100 bg-indigo-50/40 p-4 text-xs text-indigo-900 dark:border-indigo-900/40 dark:bg-indigo-950/20 dark:text-indigo-200">
                    <ul class="list-inside list-disc space-y-1 text-slate-600 dark:text-slate-300">
                        <li>Preserves all 4 stages of story premise & synopses.</li>
                        <li>Maintains exact chapter & scene ordering and associations.</li>
                        <li>Includes character development profiles and novel-specific roles.</li>
                        <li>Preserves worldbuilding settings, storylines, and timeline chronologies.</li>
                        <li>Safe from credential or cross-user data leakage.</li>
                    </ul>
                </div>
            </div>

            <x-atoms.button type="button" wire:click="handleProjectExport" variant="primary" icon="fa-download" full="true">Export Project Archive (.json)</x-atoms.button>
        </div>

        {{-- PROJECT RESTORE CARD --}}
        <div class="surface-card flex flex-col justify-between space-y-6 p-5 sm:p-6">
            <div class="space-y-4">
                <div>
                    <h2 class="font-display flex items-center gap-2 text-2xl font-bold">
                        <i class="fa-solid fa-clock-rotate-left text-indigo-600"></i>
                        Restore Project Archive
                    </h2>
                    <p class="mt-1 text-xs text-slate-500">Restore a previously exported Novel Book Maker project archive (.json) without data corruption.</p>
                </div>

                <div class="rounded-xl border-2 border-dashed border-slate-300 p-5 text-center dark:border-slate-700">
                    <input type="file" wire:model="projectImportFile" accept=".json" class="text-xs" />
                    <p class="mt-2 text-xs text-slate-400">Accepts standard
                    <code class="font-mono">*-project-backup.json</code>
                    files.</p>
                </div>

                @error ('projectImportFile')
                    <span class="text-xs font-bold text-rose-600">{{ $message }}</span>
                @enderror

                @if ($projectPreview)
                    <div class="space-y-3 rounded-xl border border-indigo-200 bg-indigo-50/50 p-4 dark:border-indigo-900/50 dark:bg-indigo-950/20">
                        <div class="flex items-center justify-between">
                            <h4 class="text-xs font-bold text-indigo-900 dark:text-indigo-300">Archive Inspection</h4>
                            <span class="text-[11px] font-bold text-slate-500">{{ $projectPreview['title'] }}</span>
                        </div>
                        <div class="grid grid-cols-4 gap-2 text-center text-xs">
                            <div class="rounded-lg bg-white p-2 shadow-xs dark:bg-slate-800">
                                <div class="font-bold text-indigo-600">{{ $projectPreview['chapter_count'] }}</div>
                                <div class="text-[10px] text-slate-400 uppercase">Chapters</div>
                            </div>
                            <div class="rounded-lg bg-white p-2 shadow-xs dark:bg-slate-800">
                                <div class="font-bold text-indigo-600">{{ $projectPreview['scene_count'] }}</div>
                                <div class="text-[10px] text-slate-400 uppercase">Scenes</div>
                            </div>
                            <div class="rounded-lg bg-white p-2 shadow-xs dark:bg-slate-800">
                                <div class="font-bold text-indigo-600">{{ $projectPreview['character_count'] }}</div>
                                <div class="text-[10px] text-slate-400 uppercase">Characters</div>
                            </div>
                            <div class="rounded-lg bg-white p-2 shadow-xs dark:bg-slate-800">
                                <div class="font-bold text-indigo-600">{{ $projectPreview['timeline_count'] }}</div>
                                <div class="text-[10px] text-slate-400 uppercase">Timelines</div>
                            </div>
                        </div>

                        <div>
                            <x-atoms.label class="mb-1 text-[11px] font-bold tracking-wider text-slate-500 uppercase">Restoration Mode</x-atoms.label>
                            <div class="flex gap-4 text-xs">
                                <label class="flex cursor-pointer items-center gap-2">
                                    <input type="radio" wire:model.live="projectImportMode" value="merge" class="text-teal-600" />
                                    <span>Merge into current novel</span>
                                </label>
                                <label class="flex cursor-pointer items-center gap-2">
                                    <input type="radio" wire:model.live="projectImportMode" value="replace" class="text-rose-600" />
                                    <span class="font-semibold text-rose-600 dark:text-rose-400">Clean replacement</span>
                                </label>
                            </div>
                            @error ('projectImportMode')
                                <span class="mt-1 block text-xs text-rose-600" role="alert">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="flex gap-2">
                            <x-atoms.button type="button" wire:click="commitProjectImport" variant="primary" size="sm" icon="fa-check">Confirm & Restore</x-atoms.button>
                            <x-atoms.button type="button" wire:click="cancelProjectImport" variant="secondary" size="sm">Cancel</x-atoms.button>
                        </div>
                    </div>
                @else
                    <x-atoms.button type="button" wire:click="analyzeProjectFile" wire:loading.attr="disabled" variant="secondary" icon="fa-magnifying-glass" full="true">Inspect Archive File</x-atoms.button>
                @endif
            </div>
        </div>
    </div>
</div>
