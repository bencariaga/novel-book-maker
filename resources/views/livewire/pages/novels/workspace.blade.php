<div
    class="workspace-page-container min-h-screen text-slate-800 dark:text-slate-100"
    :class="distractionFree ? 'mx-auto max-w-4xl bg-white p-4 dark:bg-slate-950 sm:p-6 lg:p-8' : 'space-y-4 sm:space-y-6'"
    x-data="{
        distractionFree: false,
        workflowModalOpen: false,
        leftSidebarOpen: window.matchMedia('(min-width: 1024px)').matches,
        rightInspectorOpen: window.matchMedia('(min-width: 1024px)').matches,
        collapsedChapters: {},
        draggedSceneId: null,
        draggedChapterId: null,
        toggleChapter(id) {
            this.collapsedChapters[id] = !this.collapsedChapters[id];
        },
    }"
>
    {{-- SAVING LOADING OVERLAY --}}
    <div wire:loading.flex wire:target="saveEditor, saveBookInfo, savePremise, saveQuickEditCard, saveCharacterIdentity, saveCharacterPersonality" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/40 backdrop-blur-xs" style="display: none">
        <div class="flex items-center gap-3 rounded-2xl border border-teal-500/30 bg-white/95 px-5 py-3.5 shadow-2xl dark:border-teal-500/30 dark:bg-slate-900/95">
            <i class="fa-solid fa-floppy-disk text-lg text-teal-600 dark:text-teal-400"></i>
            <div>
                <p class="text-xs font-bold text-slate-900 dark:text-slate-100">Saving manuscript...</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">Persisting changes securely</p>
            </div>
        </div>
    </div>
    <div x-show="!distractionFree" x-cloak class="space-y-4 sm:space-y-6">
        <x-organisms.novels.workspace.header :novel="$novel" :active-tab="$activeTab" :progress-percent="$progressPercent" :total-words="$totalWords" :save-status="$saveStatus" :save-notification="$saveNotification" />
        <x-organisms.novels.workspace.navigation :active-tab="$activeTab" :editor-revision="$editorRevision" />
    </div>
    <x-organisms.novels.workspace.workflow-guide :editor-revision="$editorRevision" />

    @if ($showFrequencyModal)
        <div x-data @keydown.escape.window="$wire.set('showFrequencyModal', false)" @click.self="$wire.set('showFrequencyModal', false)" role="dialog" aria-modal="true" aria-labelledby="word-frequency-title" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
            <div class="surface-panel flex max-h-[85vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-center justify-between border-b border-slate-200/80 px-5 py-4 dark:border-slate-800">
                    <div>
                        <h2 id="word-frequency-title" class="text-base font-bold text-slate-900 dark:text-slate-100">Manuscript Word Frequency</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ number_format($frequencyStats['totalWords']) }} total words · {{ number_format($frequencyStats['uniqueWords']) }} unique significant words (4+ chars)</p>
                    </div>
                    <button type="button" wire:click="$set('showFrequencyModal', false)" class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800" aria-label="Close word frequency modal">
                        <i class="fa-solid fa-xmark text-sm" aria-hidden="true"></i>
                    </button>
                </div>
                <div class="overflow-y-auto p-5">
                    @if (empty($frequencyStats['topWords']))
                        <p class="text-sm text-slate-500 dark:text-slate-400">No significant repeated words found yet. Write some manuscript content first.</p>
                    @else
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                            @foreach ($frequencyStats['topWords'] as $entry)
                                <div class="flex items-center justify-between rounded-xl border border-slate-200/80 bg-slate-50/70 px-3.5 py-2 dark:border-slate-800 dark:bg-slate-950/40">
                                    <span class="text-sm font-semibold text-slate-800 dark:text-slate-200">{{ $entry['word'] }}</span>
                                    <span class="rounded-full bg-teal-100 px-2.5 py-0.5 text-xs font-bold text-teal-800 dark:bg-teal-900/60 dark:text-teal-300">{{ $entry['count'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    <div wire:loading.class="opacity-60 pointer-events-none transition-opacity" wire:target="setTab">
        {{-- TAB 1: MANUSCRIPT EDITOR (REDACTION) --}}
        @if ($activeTab === 'editor')
            <x-organisms.novels.workspace.editor-canvas :selected-scene-id="$selectedSceneId" :selected-chapter-id="$selectedChapterId" :selected-chapter="$selectedChapter" :chapters="$chapters" :editor-revision="$editorRevision" :editor-title="$editorTitle" :editor-content="$editorContent" :editor-status="$editorStatus" :editor-importance="$editorImportance" :editor-pov-character-id="$editorPovCharacterId" :editor-character-ids="$editorCharacterIds" :editor-setting-id="$editorSettingId" :editor-event-id="$editorEventId" :editor-target-words="$editorTargetWords" :current-scene-word-count="$currentSceneWordCount" :current-scene-char-count="$currentSceneCharCount" :characters="$characters" :settings="$settings" :franchise-events="$franchiseEvents" :storylines="$storylines" :save-status="$saveStatus" :save-notification="$saveNotification" />
        @endif
        {{-- TAB 2: CORKBOARD / INDEX CARDS VIEW --}}
        @if ($activeTab === 'board')
            <x-organisms.novels.workspace.corkboard :chapters="$chapters" :all-chapters="$allChapters" :storylines="$storylines" :editor-revision="$editorRevision" :calculate-word-count="fn ($text) => $this->calculateWordCount($text)" :filter-chapter-id="$filterChapterId" :filter-status="$filterStatus" :filter-storyline-id="$filterStorylineId" :outline-search="$outlineSearch" />
        @endif

        {{-- TAB 3: HIERARCHICAL OUTLINE VIEW --}}
        @if ($activeTab === 'outline')
            <x-organisms.novels.workspace.outline :chapters="$chapters" :editor-revision="$editorRevision" :calculate-word-count="fn ($text) => $this->calculateWordCount($text)" :outline-search="$outlineSearch" />
        @endif

        {{-- TAB 4: PREMISE & STORY DEVELOPMENT --}}
        @if ($activeTab === 'premise')
            <x-organisms.novels.workspace.premise-development :novel="$novel" :premise-stage="$premiseStage" :premise-words="$premiseWords" :premise-one-sentence="$premiseOneSentence" :premise-one-paragraph="$premiseOneParagraph" />
        @endif

        {{-- TAB 5: CHARACTERS (MASTER-DETAIL DEVELOPMENT WORKSPACE) --}}
        @if ($activeTab === 'characters')
            <x-organisms.novels.workspace.character-workspace :franchise-characters="$franchiseCharacters" :characters="$characters" :character-appearance-counts="$characterAppearanceCounts" :selected-character-id="$selectedCharacterId" :selected-character="$selectedCharacter" :character-sub-tab="$characterSubTab" :character-appearance-scenes="$characterAppearanceScenes" :novel="$novel" :editor-revision="$editorRevision" :character-significance-filter="$characterSignificanceFilter" :character-search="$characterSearch" :personality-traits="$personalityTraits" :personality-framework="$personalityFramework" :char-personality-overview="$charPersonalityOverview" />
        @endif
        {{-- TAB 6: PLOTS & STORYLINES (OVERHAULED MANAGEMENT) --}}
        @if ($activeTab === 'storylines')
            <x-organisms.novels.workspace.storylines :storylines="$storylines" :editor-revision="$editorRevision" />
        @endif

        {{-- TAB 7: CHARACTER-STORYLINE PROGRESSION MATRIX --}}
        @if ($activeTab === 'story-arcs')
            <x-organisms.novels.workspace.character-storyline-progression-matrix
                :characters="$characters"
                :storylines="$storylines"
                :matrix-data="$matrixData"
                :matrix-scene-results="$matrixSceneResults"
                :matrix-scene-search="$matrixSceneSearch"
                :matrix-character-id="$matrixCharacterId"
                :matrix-storyline-id="$matrixStorylineId"
                :editor-revision="$editorRevision"
            />
        @endif

        {{-- TAB 8: WORLD & SETTINGS --}}
        @if ($activeTab === 'worldbuilding')
            <x-organisms.novels.workspace.worldbuilding-workspace :franchise-settings="$franchiseSettings" :world-counts="$worldCounts" :world-category="$worldCategory" :settings="$settings" :scenes-grouped-by-setting="$scenesGroupedBySetting" :selected-setting-id="$selectedSettingId" :selected-setting="$selectedSetting" :cultures="$cultures" :species="$species" :languages="$languages" :religions="$religions" :organizations="$organizations" :items="$items" :technologies="$technologies" :magic-systems="$magicSystems" :editor-revision="$editorRevision" :world-search="$worldSearch" :worldbuilding-categories="$worldbuildingCategories" :worldbuilding-category-links="$worldbuildingCategoryLinks" :worldbuilding-elements="$worldbuildingElements" :worldbuilding-relationship-candidates="$worldbuildingRelationshipCandidates" :selected-world-element="$selectedWorldElement" :editing-world-element-id="$editingWorldElementId" :show-attach-setting-modal="$showAttachSettingModal" :show-new-setting-modal="$showNewSettingModal" :show-new-world-entity-modal="$showNewWorldEntityModal" :world-mode="$worldMode" :world-chart-view="$worldChartView" :world-chart-pillar="$worldChartPillar" :show-world-element-form="$showWorldElementForm" />
        @endif
        {{-- TAB: TIMELINE & CHRONOLOGY SEQUENCER --}}
        {{-- TAB 9: TIMELINE & CHRONOLOGY --}}
        @if ($activeTab === 'chronology')
            <x-organisms.novels.workspace.timeline-chronology :selected-timeline="$selectedTimeline" :franchise-events="$franchiseEvents" :timelines="$timelines" :timeline-scope="$timelineScope" :selected-timeline-id="$selectedTimelineId" :timeline-sort-direction="$timelineSortDirection" :timeline-events="$timelineEvents" :editor-revision="$editorRevision" :timeline-importance-filter="$timelineImportanceFilter" :timeline-search="$timelineSearch" />
        @endif

        {{-- TAB 10: METADATA & GOALS --}}
        @if ($activeTab === 'metadata')
            <x-organisms.novels.workspace.metadata-goals />
        @endif

        {{-- TAB 11: IMPORT / EXPORT ENGINE --}}
        @if ($activeTab === 'import-export')
            <x-organisms.novels.workspace.import-export :export-format="$exportFormat" :export-scope="$exportScope" :all-chapters="$allChapters" :manuscript-preview="$manuscriptPreview" :project-preview="$projectPreview" />
        @endif
    </div>

    <x-organisms.novels.workspace.modals :all-chapters="$allChapters" :editor-revision="$editorRevision" :event-scene-chapters="$eventSceneChapters" :franchise-characters="$franchiseCharacters" :franchise-events="$franchiseEvents" :franchise-settings="$franchiseSettings" :quick-edit-status="$quickEditStatus" :quick-edit-scene-id="$quickEditSceneId" :settings="$settings" :show-attach-character-modal="$showAttachCharacterModal" :show-attach-event-modal="$showAttachEventModal" :show-edit-chapter-modal="$showEditChapterModal" :show-edit-storyline-modal="$showEditStorylineModal" :show-edit-timeline-modal="$showEditTimelineModal" :show-new-chapter-modal="$showNewChapterModal" :show-new-character-modal="$showNewCharacterModal" :show-new-event-modal="$showNewEventModal" :show-new-storyline-modal="$showNewStorylineModal" :show-new-timeline-modal="$showNewTimelineModal" :show-quick-edit-card-modal="$showQuickEditCardModal" :storylines="$storylines" />
</div>
