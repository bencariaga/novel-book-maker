@props ([
    'distractionFree',
    'selectedSceneId',
    'selectedChapterId',
    'selectedChapter',
    'chapters',
    'editorRevision' => 0,
    'editorTitle',
    'editorContent',
    'editorStatus',
    'editorImportance',
    'editorPovCharacterId',
    'editorSettingId',
    'editorEventId',
    'editorTargetWords',
    'currentSceneWordCount',
    'currentSceneCharCount',
    'characters',
    'settings',
    'franchiseEvents',
    'storylines',
    'saveStatus' => 'saved',
    'saveNotification' => '',
])

        @if (!$distractionFree)
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="text-xs font-semibold text-slate-500">Writing workspace panels</p>
                <div class="flex flex-wrap gap-2">
                    <button
                        type="button"
                        @click="leftSidebarOpen = ! leftSidebarOpen"
                        :aria-expanded="leftSidebarOpen"
                        aria-controls="structure-panel"
                        aria-label="Toggle structure panel"
                        class="secondary-button px-3 py-2 text-xs"
                    >
                        <i class="fa-solid fa-folder-tree" aria-hidden="true"></i>
                        Structure
                    </button>
                    <button
                        type="button"
                        @click="rightInspectorOpen = ! rightInspectorOpen"
                        :aria-expanded="rightInspectorOpen"
                        aria-controls="scene-inspector-panel"
                        aria-label="Toggle scene inspector panel"
                        class="secondary-button px-3 py-2 text-xs"
                    >
                        <i class="fa-solid fa-sliders" aria-hidden="true"></i>
                        Inspector
                    </button>
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 gap-4 sm:gap-6">
            {{-- LEFT TREE STRUCTURE --}}
            @if (!$distractionFree)
                <x-organisms.novels.workspace.editor-structure
                    :chapters="$chapters"
                    :selected-chapter-id="$selectedChapterId"
                    :selected-scene-id="$selectedSceneId"
                    :editor-revision="$editorRevision"
                />
            @endif

            {{-- CENTER WRITING SURFACE --}}
            <section class="space-y-4">
                <div
                    class="surface-card p-5 sm:p-7"
                    x-data="{
                        history: [$wire.editorContent],
                        historyIndex: 0,
                        isUpdating: false,
                        isLocallyDirty: false,
                        beforeUnloadHandler: null,
                        init() {
                            this.beforeUnloadHandler = (e) => {
                                if (this.isLocallyDirty || $wire.saveStatus === 'unsaved' || $wire.saveStatus === 'saving' || $wire.saveStatus === 'error') {
                                    e.preventDefault();
                                    e.returnValue = '';
                                }
                            };
                            window.addEventListener('beforeunload', this.beforeUnloadHandler);
                            this.$watch('$wire.saveStatus', (status) => {
                                if (status === 'saved') {
                                    this.isLocallyDirty = false;
                                }
                            });
                        },
                        destroy() {
                            if (this.beforeUnloadHandler) {
                                window.removeEventListener('beforeunload', this.beforeUnloadHandler);
                            }
                        },
                        markDirty() {
                            this.isLocallyDirty = true;
                        },
                        get canUndo() { return this.historyIndex > 0; },
                        get canRedo() { return this.historyIndex < this.history.length - 1; },
                        record(content) {
                            this.markDirty();
                            if (this.isUpdating) return;
                            if (this.history[this.historyIndex] === content) return;
                            this.history = this.history.slice(0, this.historyIndex + 1);
                            this.history.push(content);
                            if (this.history.length > 50) this.history.shift();
                            else this.historyIndex++;
                        },
                        undo() {
                            if (!this.canUndo) return;
                            this.isUpdating = true;
                            this.historyIndex--;
                            $wire.set('editorContent', this.history[this.historyIndex]);
                            this.markDirty();
                            this.$nextTick(() => { this.isUpdating = false; });
                        },
                        redo() {
                            if (!this.canRedo) return;
                            this.isUpdating = true;
                            this.historyIndex++;
                            $wire.set('editorContent', this.history[this.historyIndex]);
                            this.markDirty();
                            this.$nextTick(() => { this.isUpdating = false; });
                        }
                    }"
                    @keydown.window.ctrl.z.prevent="if ($event.target.tagName === 'TEXTAREA') undo()"
                    @keydown.window.ctrl.y.prevent="if ($event.target.tagName === 'TEXTAREA') redo()"
                >
                    @if ($distractionFree)
                        <div class="mb-4 flex items-center justify-between border-b border-slate-200 pb-3 dark:border-slate-800">
                            <x-atoms.button
                                type="button"
                                wire:click="toggleDistractionFree"
                                variant="secondary"
                                icon="fa-compress"
                            >
                                Exit Focus
                            </x-atoms.button>

                            <div class="flex items-center gap-3">
                                <div
                                    role="status"
                                    aria-live="polite"
                                    aria-atomic="true"
                                    class="flex items-center gap-1.5 rounded-lg border px-2 py-0.5 text-xs font-semibold {{
                                        match ($saveStatus) {
                                            'saving' => 'border-amber-300 bg-amber-50 text-amber-700 dark:border-amber-800 dark:bg-amber-950/60 dark:text-amber-300',
                                            'error' => 'border-rose-300 bg-rose-50 text-rose-700 dark:border-rose-800 dark:bg-rose-950/60 dark:text-rose-300',
                                            'unsaved' => 'border-amber-300 bg-amber-50 text-amber-700 dark:border-amber-800 dark:bg-amber-950/60 dark:text-amber-300',
                                            default => 'border-teal-200 bg-teal-50 text-teal-700 dark:border-teal-800 dark:bg-teal-950/60 dark:text-teal-300',
                                        }
                                    }}"
                                >
                                    @if ($saveStatus === 'saving')
                                        <i class="fa-solid fa-floppy-disk text-[10px]" aria-hidden="true"></i>
                                        <span>Saving...</span>
                                    @elseif ($saveStatus === 'error')
                                        <i class="fa-solid fa-triangle-exclamation text-[10px]" aria-hidden="true"></i>
                                        <span>Save Error</span>
                                    @elseif ($saveStatus === 'unsaved')
                                        <i class="fa-regular fa-circle text-[10px]" aria-hidden="true"></i>
                                        <span>{{ $saveNotification ?: 'Unsaved changes' }}</span>
                                    @else
                                        <i class="fa-solid fa-check text-[10px]" aria-hidden="true"></i>
                                        <span>{{ $saveNotification ?: 'All changes saved' }}</span>
                                    @endif
                                </div>

                                <span class="text-xs text-slate-500 dark:text-slate-400">
                                    Words:
                                    <strong class="text-slate-800 dark:text-slate-200">{{ $currentSceneWordCount }}</strong>
                                </span>
                            </div>
                        </div>
                    @endif

                    {{-- Title row & actions --}}
                    <div class="mb-5 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                        <div class="min-w-0 flex-1">
                            <input
                                type="text"
                                wire:model.live.debounce.500ms="editorTitle"
                                @input="markDirty()"
                                placeholder="{{ $selectedSceneId ? 'Scene title...' : 'Chapter title...' }}"
                                class="font-display w-full border-0 bg-transparent p-0 text-2xl font-bold text-slate-900 placeholder:text-slate-300 focus:ring-0 sm:text-3xl dark:text-slate-100 dark:placeholder:text-slate-600"
                            />
                            @error('editorTitle')
                                <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex shrink-0 items-center gap-2">
                            {{-- Undo and Redo Controls --}}
                            <div class="flex items-center gap-1 border-r border-slate-200/80 pr-2 mr-1 dark:border-slate-800">
                                <button
                                    type="button"
                                    @click="undo()"
                                    :disabled="!canUndo"
                                    title="Undo (Ctrl+Z)"
                                    aria-label="Undo"
                                    class="flex h-8 w-8 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-700 shadow-xs hover:bg-slate-100 disabled:opacity-40 disabled:cursor-not-allowed dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                                >
                                    <i class="fa-solid fa-rotate-left text-xs"></i>
                                </button>
                                <button
                                    type="button"
                                    @click="redo()"
                                    :disabled="!canRedo"
                                    title="Redo (Ctrl+Y)"
                                    aria-label="Redo"
                                    class="flex h-8 w-8 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-700 shadow-xs hover:bg-slate-100 disabled:opacity-40 disabled:cursor-not-allowed dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                                >
                                    <i class="fa-solid fa-rotate-right text-xs"></i>
                                </button>
                            </div>

                            <x-atoms.badge :variant="$editorStatus" size="sm"> {{ $editorStatus }} </x-atoms.badge>

                            <x-atoms.button
                                type="button"
                                wire:click="saveEditor(false, {{ $editorRevision }})"
                                wire:loading.attr="disabled"
                                variant="primary"
                                icon="fa-floppy-disk"
                            >
                                Save
                            </x-atoms.button>
                        </div>
                    </div>

                    {{-- Writing Surface Textarea with reliable debounced auto-save & client-side undo/redo history --}}
                    <div class="relative">
                        <textarea
                            wire:model.live.debounce.800ms="editorContent"
                            @input="record($event.target.value)"
                            rows="22"
                            placeholder="Begin writing your narrative here..."
                            class="w-full resize-y rounded-2xl border-0 bg-white/95 p-5 font-serif text-base leading-relaxed text-slate-800 shadow-inner ring-1 ring-slate-200/80 focus:ring-2 focus:ring-teal-700 focus:outline-none sm:p-7 sm:text-lg dark:bg-slate-900/95 dark:text-slate-100 dark:ring-slate-800"
                        ></textarea>
                    </div>

                    @if ($selectedSceneId && $selectedChapter)
                        <section class="mt-4 rounded-xl border border-amber-200 bg-amber-50/60 p-4 dark:border-amber-900/50 dark:bg-amber-950/20" aria-labelledby="chapter-manuscript-heading">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <h3 id="chapter-manuscript-heading" class="text-xs font-bold text-slate-800 dark:text-slate-100">
                                        Chapter-level manuscript
                                    </h3>
                                    <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                        Stored separately from this scene.
                                        @if (filled($selectedChapter->content))
                                            {{ number_format($this->calculateWordCount($selectedChapter->content)) }} words
                                        @else
                                            No chapter text yet.
                                        @endif
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    wire:click="selectChapter({{ $selectedChapter->id }}, {{ $editorRevision }})"
                                    class="secondary-button px-3 py-2 text-xs"
                                >
                                    Edit chapter text
                                </button>
                            </div>
                            @if (filled($selectedChapter->content))
                                <details open class="mt-3 border-t border-amber-200 pt-3 dark:border-amber-900/50">
                                    <summary class="cursor-pointer text-xs font-semibold text-slate-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600 dark:text-slate-300">
                                        Chapter text
                                    </summary>
                                    <p class="mt-2 whitespace-pre-wrap text-sm leading-relaxed text-slate-700 dark:text-slate-200">{{ $selectedChapter->content }}</p>
                                </details>
                            @endif
                        </section>
                    @endif

                    {{-- Metrics and word goal footer --}}
                    <div class="mt-4 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500 dark:text-slate-400">
                        <div class="flex items-center gap-3">
                            <span
                                >{{ $selectedSceneId ? 'Scene' : 'Chapter' }} Words:
                                <strong
                                    class="text-slate-700 dark:text-slate-200"
                                    >{{ $currentSceneWordCount }}</strong
                                ></span>
                            <span>Chars: {{ $currentSceneCharCount }}</span>
                            @if ($editorTargetWords)
                                <span>Target: {{ $editorTargetWords }} words ({{ min(100, round(($currentSceneWordCount / max(1, $editorTargetWords)) * 100)) }}%)</span>
                            @endif
                        </div>
                        <span class="flex items-center gap-1.5 text-teal-600 dark:text-teal-400">
                            <i class="fa-solid fa-circle-info text-[11px]" aria-hidden="true"></i> Saves on click or section switch
                        </span>
                    </div>
                </div>
            </section>

            {{-- RIGHT CONTEXTUAL INSPECTOR --}}
            @if (!$distractionFree)
                <x-organisms.novels.workspace.editor-inspector
                    :selected-scene-id="$selectedSceneId"
                    :selected-chapter-id="$selectedChapterId"
                    :editor-status="$editorStatus"
                    :editor-importance="$editorImportance"
                    :editor-pov-character-id="$editorPovCharacterId"
                    :editor-setting-id="$editorSettingId"
                    :editor-event-id="$editorEventId"
                    :characters="$characters"
                    :settings="$settings"
                    :franchise-events="$franchiseEvents"
                    :storylines="$storylines"
                />
            @endif
        </div>
    
