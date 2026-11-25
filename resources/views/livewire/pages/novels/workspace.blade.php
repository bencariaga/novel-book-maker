<div
    class="workspace-page-container min-h-screen text-slate-800 dark:text-slate-100 {{ $distractionFree ? 'bg-white dark:bg-slate-950 p-4 sm:p-6 lg:p-8 max-w-4xl mx-auto' : 'space-y-4 sm:space-y-6' }}"
    x-data="{
        leftSidebarOpen: window.matchMedia('(min-width: 1024px)').matches,
        rightInspectorOpen: window.matchMedia('(min-width: 1024px)').matches,
        collapsedChapters: {},
        draggedSceneId: null,
        draggedChapterId: null,
        toggleChapter(id) {
            this.collapsedChapters[id] = ! this.collapsedChapters[id];
        },
    }"
>
    {{-- SAVING LOADING OVERLAY --}}
    <div
        wire:loading.flex
        wire:target="saveEditor, saveBookInfo, savePremise, saveQuickEditCard, saveCharacterIdentity, saveCharacterPersonality"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/40 backdrop-blur-xs"
        style="display: none;"
    >
        <div class="flex items-center gap-3 rounded-2xl border border-teal-500/30 bg-white/95 px-5 py-3.5 shadow-2xl dark:border-teal-500/30 dark:bg-slate-900/95">
            <i class="fa-solid fa-floppy-disk text-lg text-teal-600 dark:text-teal-400"></i>
            <div>
                <p class="text-xs font-bold text-slate-900 dark:text-slate-100">Saving manuscript...</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">Persisting changes securely</p>
            </div>
        </div>
    </div>
    @if (!$distractionFree)
        <x-organisms.workspace.header
            :novel="$novel"
            :progress-percent="$progressPercent"
            :total-words="$totalWords"
            :save-status="$saveStatus"
            :save-notification="$saveNotification"
        />
        <x-organisms.workspace.navigation :active-tab="$activeTab" :editor-revision="$editorRevision" />
    @endif

    {{-- TAB 1: MANUSCRIPT EDITOR (REDACTION) --}}
    @if ($activeTab === 'editor')
        <x-organisms.workspace.editor-canvas
            :distraction-free="$distractionFree"
            :selected-scene-id="$selectedSceneId"
            :selected-chapter-id="$selectedChapterId"
            :selected-chapter="$selectedChapter"
            :chapters="$chapters"
            :editor-revision="$editorRevision"
            :editor-title="$editorTitle"
            :editor-content="$editorContent"
            :editor-status="$editorStatus"
            :editor-importance="$editorImportance"
            :editor-pov-character-id="$editorPovCharacterId"
            :editor-setting-id="$editorSettingId"
            :editor-event-id="$editorEventId"
            :editor-target-words="$editorTargetWords"
            :current-scene-word-count="$currentSceneWordCount"
            :current-scene-char-count="$currentSceneCharCount"
            :characters="$characters"
            :settings="$settings"
            :franchise-events="$franchiseEvents"
            :storylines="$storylines"
        />
    @endif
    {{-- TAB 2: CORKBOARD / INDEX CARDS VIEW --}}
    @if ($activeTab === 'corkboard')
        <x-organisms.workspace.corkboard
            :chapters="$chapters"
            :all-chapters="$allChapters"
            :storylines="$storylines"
            :editor-revision="$editorRevision"
            :calculate-word-count="fn ($text) => $this->calculateWordCount($text)"
        />
    @endif

    {{-- TAB 3: HIERARCHICAL OUTLINE VIEW --}}
    @if ($activeTab === 'outline')
        <x-organisms.workspace.outline
            :chapters="$chapters"
            :editor-revision="$editorRevision"
            :calculate-word-count="fn ($text) => $this->calculateWordCount($text)"
        />
    @endif

    {{-- TAB 4: PREMISE & STORY DEVELOPMENT --}}
    @if ($activeTab === 'premise')
        <x-organisms.workspace.premise-development
            :novel="$novel"
            :premise-stage="$premiseStage"
            :premise-words="$premiseWords"
            :premise-one-sentence="$premiseOneSentence"
            :premise-one-paragraph="$premiseOneParagraph"
        />
    @endif

    {{-- TAB 5: CHARACTERS (MASTER-DETAIL DEVELOPMENT WORKSPACE) --}}
    @if ($activeTab === 'characters')
        <x-organisms.workspace.character-workspace
            :franchise-characters="$franchiseCharacters"
            :characters="$characters"
            :character-pov-scene-counts="$characterPovSceneCounts"
            :selected-character-id="$selectedCharacterId"
            :selected-character="$selectedCharacter"
            :character-sub-tab="$characterSubTab"
            :character-pov-scenes="$characterPovScenes"
            :novel="$novel"
            :editor-revision="$editorRevision"
        />
    @endif
    {{-- TAB 6: PLOTS & STORYLINES (OVERHAULED MANAGEMENT) --}}
    @if ($activeTab === 'storylines')
        <x-organisms.workspace.storylines :storylines="$storylines" :editor-revision="$editorRevision" />
    @endif

    {{-- TAB 7: CHARACTER-STORYLINE PROGRESSION MATRIX --}}
    @if ($activeTab === 'matrix')
        <x-organisms.workspace.character-storyline-progression-matrix
            :characters="$characters"
            :storylines="$storylines"
            :matrix-data="$matrixData"
            :editor-revision="$editorRevision"
        />
    @endif

    {{-- TAB 8: WORLD & SETTINGS --}}
    @if ($activeTab === 'world')
        <x-organisms.workspace.worldbuilding-workspace
            :franchise-settings="$franchiseSettings"
            :world-counts="$worldCounts"
            :world-category="$worldCategory"
            :settings="$settings"
            :scenes-grouped-by-setting="$scenesGroupedBySetting"
            :selected-setting-id="$selectedSettingId"
            :selected-setting="$selectedSetting"
            :cultures="$cultures"
            :species="$species"
            :languages="$languages"
            :religions="$religions"
            :organizations="$organizations"
            :items="$items"
            :technologies="$technologies"
            :magic-systems="$magicSystems"
            :editor-revision="$editorRevision"
        />
    @endif
    {{-- TAB: TIMELINE & CHRONOLOGY SEQUENCER --}}
    {{-- TAB 9: TIMELINE & CHRONOLOGY --}}
    @if ($activeTab === 'timeline')
        <x-organisms.workspace.timeline-chronology
            :selected-timeline="$selectedTimeline"
            :franchise-events="$franchiseEvents"
            :timelines="$timelines"
            :timeline-scope="$timelineScope"
            :selected-timeline-id="$selectedTimelineId"
            :timeline-sort-direction="$timelineSortDirection"
            :timeline-events="$timelineEvents"
            :editor-revision="$editorRevision"
        />
    @endif

    {{-- TAB 10: METADATA & GOALS --}}
    @if ($activeTab === 'infos')
        <x-organisms.workspace.metadata-goals />
    @endif

    {{-- TAB 11: IMPORT / EXPORT ENGINE --}}
    @if ($activeTab === 'export')
        <x-organisms.workspace.import-export
            :export-format="$exportFormat"
            :export-scope="$exportScope"
            :all-chapters="$allChapters"
            :manuscript-preview="$manuscriptPreview"
            :project-preview="$projectPreview"
        />
    @endif

    {{-- MODAL: QUICK EDIT CORKBOARD CARD --}}
    @if ($showQuickEditCardModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
            <div class="surface-panel w-full max-w-lg space-y-4 p-6">
                <div class="flex items-center justify-between border-b border-slate-200 pb-3 dark:border-slate-800">
                    <h3 class="font-display text-xl font-bold">Edit Index Card</h3>
                    <x-atoms.badge :variant="$quickEditStatus" size="sm">{{ $quickEditStatus }}</x-atoms.badge>
                </div>

                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Scene Title</x-atoms.label>
                    <input type="text" wire:model.defer="quickEditTitle" class="field-input" placeholder="Title..." />
                    @error('quickEditTitle')
                        <span class="text-xs font-bold text-rose-600">{{ $message }}</span>
                    @enderror
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Status</x-atoms.label>
                        <select wire:model.defer="quickEditStatus" class="field-input py-2 text-xs">
                            <option value="idea">Idea</option>
                            <option value="outline">Outline</option>
                            <option value="draft">Draft</option>
                            <option value="revised">Revised</option>
                            <option value="finished">Finished</option>
                        </select>
                    </div>
                    <div>
                        <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">
                            Chapter Assignment</x-atoms.label>
                        <select wire:model.defer="quickEditChapterId" class="field-input py-2 text-xs">
                            @foreach ($allChapters as $ch)
                                <option value="{{ $ch->id }}">{{ $ch->title }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">
                        Scene Summary / Index Card Notes</x-atoms.label>
                    <textarea
                        wire:model.defer="quickEditSummary"
                        rows="4"
                        class="field-input text-xs"
                        placeholder="What happens in this scene..."
                    ></textarea>
                </div>

                <div class="flex items-center justify-between border-t border-slate-200 pt-3 dark:border-slate-800">
                    <button
                        type="button"
                        wire:click="deleteSelectedScene({{ $quickEditSceneId }})"
                        wire:confirm="Are you sure you want to delete this scene?"
                        class="text-xs font-semibold text-rose-600  hover:text-rose-800 dark:text-rose-400"
                    >
                        <i class="fa-regular fa-trash-can mr-1"></i> Delete Scene
                    </button>
                    <div class="flex items-center gap-3">
                        <x-atoms.button
                            type="button"
                            wire:click="$set('showQuickEditCardModal', false)"
                            variant="secondary"
                        >
                            Cancel</x-atoms.button>
                        <x-atoms.button type="button" wire:click="saveQuickEditCard" variant="primary">
                            Save Changes</x-atoms.button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL: NEW CHAPTER --}}
    @if ($showNewChapterModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
            <div class="surface-panel w-full max-w-md space-y-4 p-6">
                <h3 class="font-display text-xl font-bold">Create New Chapter</h3>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Chapter Title</x-atoms.label>
                    <input
                        type="text"
                        wire:model.defer="newChapterTitle"
                        wire:keydown.enter="createChapter"
                        placeholder="e.g. Chapter 1: The First Step"
                        class="field-input"
                        autofocus
                    />
                    @error('newChapterTitle')
                        <span class="text-xs text-rose-600">{{ $message }}</span>
                    @enderror
                </div>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <x-atoms.button type="button" wire:click="$set('showNewChapterModal', false)" variant="secondary">
                        Cancel</x-atoms.button>
                    <x-atoms.button type="button" wire:click="createChapter({{ $editorRevision }})" variant="primary">
                        Add Chapter</x-atoms.button>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL: RENAME CHAPTER --}}
    @if ($showEditChapterModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
            <div class="surface-panel w-full max-w-md space-y-4 p-6">
                <h3 class="font-display text-xl font-bold">Rename Chapter</h3>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Chapter Title</x-atoms.label>
                    <input
                        type="text"
                        wire:model.defer="editingChapterTitle"
                        wire:keydown.enter="updateChapter"
                        class="field-input"
                        autofocus
                    />
                    @error('editingChapterTitle')
                        <span class="text-xs text-rose-600">{{ $message }}</span>
                    @enderror
                </div>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <x-atoms.button type="button" wire:click="$set('showEditChapterModal', false)" variant="secondary">
                        Cancel</x-atoms.button>
                    <x-atoms.button type="button" wire:click="updateChapter" variant="primary">
                        Save Changes</x-atoms.button>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL: NEW STORYLINE --}}
    @if ($showNewStorylineModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
            <div class="surface-panel w-full max-w-md space-y-4 p-6">
                <h3 class="font-display text-xl font-bold">New Storyline / Plot Thread</h3>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Title</x-atoms.label>
                    <input
                        type="text"
                        wire:model.defer="newStorylineTitle"
                        placeholder="e.g. Main Plot: Finding the Relic"
                        class="field-input"
                    />
                </div>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Color Badge</x-atoms.label>
                    <input
                        type="color"
                        wire:model.defer="newStorylineColor"
                        class="h-10 w-full cursor-pointer rounded-lg"
                    />
                </div>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">
                        Description / Goal</x-atoms.label>
                    <textarea
                        wire:model.defer="newStorylineDescription"
                        rows="3"
                        class="field-input text-xs"
                        placeholder="What is the conflict or progression of this plot thread?"
                    ></textarea>
                </div>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <x-atoms.button type="button" wire:click="$set('showNewStorylineModal', false)" variant="secondary">
                        Cancel</x-atoms.button>
                    <x-atoms.button type="button" wire:click="createStoryline" variant="primary">
                        Create Storyline</x-atoms.button>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL: NEW CHARACTER --}}
    @if ($showNewCharacterModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
            <div class="surface-panel w-full max-w-md space-y-4 p-6">
                <h3 class="font-display text-xl font-bold">Add Character to Novel</h3>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Name</x-atoms.label>
                    <input
                        type="text"
                        wire:model.defer="newCharacterName"
                        class="field-input"
                        placeholder="Character Name"
                    />
                    @error('newCharacterName')
                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Role</x-atoms.label>
                        <input
                            type="text"
                            wire:model.defer="newCharacterRole"
                            class="field-input text-xs"
                            placeholder="e.g. Protagonist, Detective"
                        />
                        @error('newCharacterRole')
                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">
                            Significance</x-atoms.label>
                        <select wire:model.defer="newCharacterSignificance" class="field-input text-xs">
                            <option value="Main">Main Cast</option>
                            <option value="Supporting">Supporting</option>
                            <option value="Minor">Minor</option>
                            <option value="Background">Background</option>
                        </select>
                    </div>
                </div>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">
                        Short Description</x-atoms.label>
                    <textarea
                        wire:model.defer="newCharacterSummary"
                        rows="3"
                        class="field-input text-xs"
                        placeholder="Core motivation, traits..."
                    ></textarea>
                </div>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <x-atoms.button type="button" wire:click="$set('showNewCharacterModal', false)" variant="secondary">
                        Cancel</x-atoms.button>
                    <x-atoms.button type="button" wire:click="createCharacter" variant="primary">
                        Save Character</x-atoms.button>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL: LINK EXISTING FRANCHISE CHARACTER --}}
    @if ($showAttachCharacterModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
            <div class="surface-panel w-full max-w-md space-y-4 p-6">
                <h3 class="font-display text-xl font-bold">Link Franchise Character</h3>
                <p class="text-xs text-slate-500">
                    Include an existing character from your franchise universe without duplicating records.
                </p>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">
                        Franchise Character</x-atoms.label>
                    <select wire:model="attachCharacterId" class="field-input text-xs">
                        <option value="">Select a character...</option>
                        @foreach ($franchiseCharacters as $fChar)
                            <option value="{{ $fChar->id }}">
                                {{ $fChar->name }} ({{ $fChar->full_name ?: 'No canon name' }})
                            </option>
                        @endforeach
                    </select>
                    @error('attachCharacterId')
                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">
                            Role in Novel</x-atoms.label>
                        <input
                            type="text"
                            wire:model.defer="attachCharacterRole"
                            class="field-input text-xs"
                            placeholder="e.g. Supporting, Mentor"
                        />
                    </div>
                    <div>
                        <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">
                            Significance</x-atoms.label>
                        <select wire:model.defer="attachCharacterSignificance" class="field-input text-xs">
                            <option value="Main">Main Cast</option>
                            <option value="Supporting">Supporting</option>
                            <option value="Minor">Minor</option>
                            <option value="Background">Background</option>
                        </select>
                    </div>
                </div>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <x-atoms.button
                        type="button"
                        wire:click="$set('showAttachCharacterModal', false)"
                        variant="secondary"
                    >
                        Cancel</x-atoms.button>
                    <x-atoms.button type="button" wire:click="attachExistingCharacter" variant="primary">
                        Link to Novel</x-atoms.button>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL: EDIT STORYLINE --}}
    @if ($showEditStorylineModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
            <div class="surface-panel w-full max-w-md space-y-4 p-6">
                <h3 class="font-display text-xl font-bold">Edit Storyline</h3>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Title</x-atoms.label>
                    <input
                        type="text"
                        wire:model.defer="editStorylineTitle"
                        class="field-input"
                        placeholder="Storyline Title"
                    />
                    @error('editStorylineTitle')
                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Color Code</x-atoms.label>
                    <div class="flex items-center gap-3">
                        <input
                            type="color"
                            wire:model.defer="editStorylineColor"
                            class="h-9 w-12 cursor-pointer rounded-lg border border-slate-200 bg-transparent p-0.5"
                        />
                        <input
                            type="text"
                            wire:model.defer="editStorylineColor"
                            class="field-input text-xs"
                            placeholder="#0d9488"
                        />
                    </div>
                </div>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Description</x-atoms.label>
                    <textarea
                        wire:model.defer="editStorylineDescription"
                        rows="3"
                        class="field-input text-xs"
                        placeholder="Plot thread summary, stakes..."
                    ></textarea>
                </div>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <x-atoms.button
                        type="button"
                        wire:click="$set('showEditStorylineModal', false)"
                        variant="secondary"
                    >
                        Cancel</x-atoms.button>
                    <x-atoms.button type="button" wire:click="updateStoryline" variant="primary">
                        Update Storyline</x-atoms.button>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL: NEW SETTING / LOCATION --}}
    @if ($showNewSettingModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
            <div class="surface-panel w-full max-w-md space-y-4 p-6">
                <h3 class="font-display text-xl font-bold">New Setting / Location</h3>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Location Name</x-atoms.label>
                    <input
                        type="text"
                        wire:model.defer="settingName"
                        class="field-input"
                        placeholder="e.g. Ironspire Keep, Blackwood Forest"
                    />
                    @error('settingName')
                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">
                            Type / Scale</x-atoms.label>
                        <select wire:model.defer="settingType" class="field-input text-xs">
                            @foreach (App\Enums\SettingType::cases() as $stType)
                                <option value="{{ $stType->value }}">{{ $stType->value }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">
                            Parent Realm</x-atoms.label>
                        <select wire:model.defer="settingParentId" class="field-input text-xs">
                            <option value="">None (Top-Level)</option>
                            @foreach ($settings as $parentOpt)
                                <option value="{{ $parentOpt->id }}">{{ $parentOpt->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Brief Summary</x-atoms.label>
                    <textarea
                        wire:model.defer="settingSummary"
                        rows="2"
                        class="field-input text-xs"
                        placeholder="Core atmospheric visual hook..."
                    ></textarea>
                </div>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <x-atoms.button type="button" wire:click="$set('showNewSettingModal', false)" variant="secondary">
                        Cancel</x-atoms.button>
                    <x-atoms.button type="button" wire:click="createSetting" variant="primary">
                        Create Location</x-atoms.button>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL: LINK FRANCHISE SETTING --}}
    @if ($showAttachSettingModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
            <div class="surface-panel w-full max-w-md space-y-4 p-6">
                <h3 class="font-display text-xl font-bold">Link Franchise Location</h3>
                <p class="text-xs text-slate-500">
                    Include an existing canonical location from your franchise without duplicating records.
                </p>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">
                        Franchise Location</x-atoms.label>
                    <select wire:model="attachSettingId" class="field-input text-xs">
                        <option value="">Select a location...</option>
                        @foreach ($franchiseSettings as $fSet)
                            <option value="{{ $fSet->id }}">
                                {{ $fSet->name }} ({{ is_object($fSet->setting_type) ? $fSet->setting_type->value : $fSet->setting_type }})
                            </option>
                        @endforeach
                    </select>
                    @error('attachSettingId')
                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <x-atoms.button
                        type="button"
                        wire:click="$set('showAttachSettingModal', false)"
                        variant="secondary"
                    >
                        Cancel</x-atoms.button>
                    <x-atoms.button type="button" wire:click="attachExistingSetting" variant="primary">
                        Link to Novel</x-atoms.button>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL: NEW ENCYCLOPEDIA RECORD --}}
    @if ($showNewWorldEntityModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
            <div class="surface-panel w-full max-w-md space-y-4 p-6">
                <h3 class="font-display text-xl font-bold">New Lore Record</h3>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Category</x-atoms.label>
                    <select wire:model="newWorldEntityType" class="field-input text-xs">
                        <option value="culture">Culture / Society</option>
                        <option value="species">Species / Lineage</option>
                        <option value="language">Language / Dialect</option>
                        <option value="religion">Religion / Belief System</option>
                        <option value="organization">Faction / Guild / Order</option>
                        <option value="item">Artifact / Weapon / Relic</option>
                        <option value="technology">Technology / Invention</option>
                        <option value="magic_system">Magic System / Arcane Rule</option>
                    </select>
                </div>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Name</x-atoms.label>
                    <input
                        type="text"
                        wire:model.defer="newWorldEntityName"
                        class="field-input"
                        placeholder="Entity name"
                    />
                    @error('newWorldEntityName')
                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">
                        Description & Lore</x-atoms.label>
                    <textarea
                        wire:model.defer="newWorldEntityDescription"
                        rows="4"
                        class="field-input text-xs"
                        placeholder="Historical notes, cultural traits, rules..."
                    ></textarea>
                </div>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <x-atoms.button
                        type="button"
                        wire:click="$set('showNewWorldEntityModal', false)"
                        variant="secondary"
                    >
                        Cancel</x-atoms.button>
                    <x-atoms.button type="button" wire:click="createWorldEntity" variant="primary">
                        Save Lore Record</x-atoms.button>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL: NEW TIMELINE --}}
    @if ($showNewTimelineModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
            <div class="surface-panel w-full max-w-md space-y-4 p-6">
                <h3 class="font-display text-xl font-bold">Create New Timeline</h3>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Timeline Name</x-atoms.label>
                    <input
                        type="text"
                        wire:model.defer="newTimelineName"
                        class="field-input"
                        placeholder="e.g. Master Novel Chronology, Great Imperial Wars"
                    />
                    @error('newTimelineName')
                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Scope</x-atoms.label>
                    <select wire:model.defer="newTimelineScope" class="field-input text-xs">
                        <option value="novel">Novel-Specific Timeline</option>
                        <option value="franchise">Franchise-Wide Historical Lore</option>
                    </select>
                </div>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Description</x-atoms.label>
                    <textarea
                        wire:model.defer="newTimelineDescription"
                        rows="3"
                        class="field-input text-xs"
                        placeholder="Chronological scope, in-universe eras covered..."
                    ></textarea>
                </div>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <x-atoms.button type="button" wire:click="$set('showNewTimelineModal', false)" variant="secondary">
                        Cancel</x-atoms.button>
                    <x-atoms.button type="button" wire:click="createTimeline" variant="primary">
                        Create Timeline</x-atoms.button>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL: EDIT TIMELINE --}}
    @if ($showEditTimelineModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
            <div class="surface-panel w-full max-w-md space-y-4 p-6">
                <h3 class="font-display text-xl font-bold">Edit Timeline</h3>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Timeline Name</x-atoms.label>
                    <input type="text" wire:model.defer="editTimelineName" class="field-input" />
                    @error('editTimelineName')
                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Description</x-atoms.label>
                    <textarea
                        wire:model.defer="editTimelineDescription"
                        rows="3"
                        class="field-input text-xs"
                    ></textarea>
                </div>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <x-atoms.button type="button" wire:click="$set('showEditTimelineModal', false)" variant="secondary">
                        Cancel</x-atoms.button>
                    <x-atoms.button type="button" wire:click="updateTimeline" variant="primary">
                        Save Changes</x-atoms.button>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL: NEW TIMELINE EVENT --}}
    @if ($showNewEventModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
            <div class="surface-panel max-h-[90vh] w-full max-w-lg space-y-4 overflow-y-auto p-6">
                <h3 class="font-display text-xl font-bold">Add Event to Timeline</h3>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">
                            Event Title</x-atoms.label>
                        <input
                            type="text"
                            wire:model.defer="newEventTitle"
                            class="field-input text-xs"
                            placeholder="e.g. The Treaty of Ironspire, Discovery of the Sunken Glyph"
                        />
                        @error('newEventTitle')
                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">
                            Date / Time Label</x-atoms.label>
                        <input
                            type="text"
                            wire:model.defer="newEventDateLabel"
                            class="field-input text-xs"
                            placeholder="e.g. 1042 A.D., Year of Ash, Solstice Eve"
                        />
                    </div>

                    <div>
                        <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">
                            Importance</x-atoms.label>
                        <select wire:model.defer="newEventImportance" class="field-input text-xs">
                            <option value="major">Major Milestone</option>
                            <option value="normal">Normal Beat</option>
                            <option value="minor">Minor Background Detail</option>
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">
                            Description / Narrative Impact</x-atoms.label>
                        <textarea
                            wire:model.defer="newEventDescription"
                            rows="3"
                            class="field-input text-xs"
                            placeholder="What happened? Consequences, historical aftermath..."
                        ></textarea>
                    </div>

                    {{-- Manuscript Integrations --}}
                    <div>
                        <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">
                            Associated Scene (Optional)</x-atoms.label>
                        <select wire:model.defer="newEventSceneId" class="field-input text-xs">
                            <option value="">None (Historical / Lore only)</option>
                            @foreach ($eventSceneChapters as $ch)
                                <optgroup label="{{ $ch->title }}">
                                    @foreach ($ch->scenes as $sc)
                                        <option value="{{ $sc->id }}">{{ $sc->title ?: 'Untitled Scene' }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">
                            Associated Storyline (Optional)</x-atoms.label>
                        <select wire:model.defer="newEventStorylineId" class="field-input text-xs">
                            <option value="">None</option>
                            @foreach ($storylines as $sl)
                                <option value="{{ $sl->id }}">{{ $sl->title }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">
                            Location / Setting (Optional)</x-atoms.label>
                        <select wire:model.defer="newEventSettingId" class="field-input text-xs">
                            <option value="">None</option>
                            @foreach ($settings as $st)
                                <option value="{{ $st->id }}">{{ $st->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <x-atoms.button type="button" wire:click="$set('showNewEventModal', false)" variant="secondary">
                        Cancel</x-atoms.button>
                    <x-atoms.button type="button" wire:click="createTimelineEvent" variant="primary">
                        Add to Chronology</x-atoms.button>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL: LINK CANON FRANCHISE EVENT --}}
    @if ($showAttachEventModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
            <div class="surface-panel w-full max-w-md space-y-4 p-6">
                <h3 class="font-display text-xl font-bold">Link Franchise Canon Event</h3>
                <p class="text-xs text-slate-500">
                    Include an existing historical event from your franchise universe without duplicating records.
                </p>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">Canon Event</x-atoms.label>
                    <select wire:model="attachEventId" class="field-input text-xs">
                        <option value="">Select an event...</option>
                        @foreach ($franchiseEvents as $fe)
                            <option value="{{ $fe->id }}">{{ $fe->name }}</option>
                        @endforeach
                    </select>
                    @error('attachEventId')
                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <x-atoms.label class="mb-1 text-xs font-bold text-slate-500 uppercase">
                        Date / Time Position</x-atoms.label>
                    <input
                        type="text"
                        wire:model.defer="attachEventDateLabel"
                        class="field-input text-xs"
                        placeholder="e.g. 500 Before Fall, Age of Myth"
                    />
                </div>
                <div class="flex items-center justify-end gap-3 pt-2">
                    <x-atoms.button type="button" wire:click="$set('showAttachEventModal', false)" variant="secondary">
                        Cancel</x-atoms.button>
                    <x-atoms.button type="button" wire:click="attachExistingEvent" variant="primary">
                        Link to Timeline</x-atoms.button>
                </div>
            </div>
        </div>
    @endif
</div>
