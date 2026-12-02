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
        <x-organisms.novels.workspace.header
            :novel="$novel"
            :progress-percent="$progressPercent"
            :total-words="$totalWords"
            :save-status="$saveStatus"
            :save-notification="$saveNotification"
        />
        <x-organisms.novels.workspace.navigation :active-tab="$activeTab" :editor-revision="$editorRevision" />
    @endif

    {{-- TAB 1: MANUSCRIPT EDITOR (REDACTION) --}}
    @if ($activeTab === 'editor')
        <x-organisms.novels.workspace.editor-canvas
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
            :save-status="$saveStatus"
            :save-notification="$saveNotification"
        />
    @endif
    {{-- TAB 2: CORKBOARD / INDEX CARDS VIEW --}}
    @if ($activeTab === 'corkboard')
        <x-organisms.novels.workspace.corkboard
            :chapters="$chapters"
            :all-chapters="$allChapters"
            :storylines="$storylines"
            :editor-revision="$editorRevision"
            :calculate-word-count="fn ($text) => $this->calculateWordCount($text)"
            :filter-chapter-id="$filterChapterId"
            :filter-status="$filterStatus"
            :filter-storyline-id="$filterStorylineId"
            :outline-search="$outlineSearch"
        />
    @endif

    {{-- TAB 3: HIERARCHICAL OUTLINE VIEW --}}
    @if ($activeTab === 'outline')
        <x-organisms.novels.workspace.outline
            :chapters="$chapters"
            :editor-revision="$editorRevision"
            :calculate-word-count="fn ($text) => $this->calculateWordCount($text)"
            :outline-search="$outlineSearch"
        />
    @endif

    {{-- TAB 4: PREMISE & STORY DEVELOPMENT --}}
    @if ($activeTab === 'premise')
        <x-organisms.novels.workspace.premise-development
            :novel="$novel"
            :premise-stage="$premiseStage"
            :premise-words="$premiseWords"
            :premise-one-sentence="$premiseOneSentence"
            :premise-one-paragraph="$premiseOneParagraph"
        />
    @endif

    {{-- TAB 5: CHARACTERS (MASTER-DETAIL DEVELOPMENT WORKSPACE) --}}
    @if ($activeTab === 'characters')
        <x-organisms.novels.workspace.character-workspace
            :franchise-characters="$franchiseCharacters"
            :characters="$characters"
            :character-pov-scene-counts="$characterPovSceneCounts"
            :selected-character-id="$selectedCharacterId"
            :selected-character="$selectedCharacter"
            :character-sub-tab="$characterSubTab"
            :character-pov-scenes="$characterPovScenes"
            :novel="$novel"
            :editor-revision="$editorRevision"
            :character-significance-filter="$characterSignificanceFilter"
            :character-search="$characterSearch"
        />
    @endif
    {{-- TAB 6: PLOTS & STORYLINES (OVERHAULED MANAGEMENT) --}}
    @if ($activeTab === 'storylines')
        <x-organisms.novels.workspace.storylines :storylines="$storylines" :editor-revision="$editorRevision" />
    @endif

    {{-- TAB 7: CHARACTER-STORYLINE PROGRESSION MATRIX --}}
    @if ($activeTab === 'matrix')
        <x-organisms.novels.workspace.character-storyline-progression-matrix
            :characters="$characters"
            :storylines="$storylines"
            :matrix-data="$matrixData"
            :editor-revision="$editorRevision"
        />
    @endif

    {{-- TAB 8: WORLD & SETTINGS --}}
    @if ($activeTab === 'world')
        <x-organisms.novels.workspace.worldbuilding-workspace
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
            :world-search="$worldSearch"
        />
    @endif
    {{-- TAB: TIMELINE & CHRONOLOGY SEQUENCER --}}
    {{-- TAB 9: TIMELINE & CHRONOLOGY --}}
    @if ($activeTab === 'timeline')
        <x-organisms.novels.workspace.timeline-chronology
            :selected-timeline="$selectedTimeline"
            :franchise-events="$franchiseEvents"
            :timelines="$timelines"
            :timeline-scope="$timelineScope"
            :selected-timeline-id="$selectedTimelineId"
            :timeline-sort-direction="$timelineSortDirection"
            :timeline-events="$timelineEvents"
            :editor-revision="$editorRevision"
            :timeline-importance-filter="$timelineImportanceFilter"
            :timeline-search="$timelineSearch"
        />
    @endif

    {{-- TAB 10: METADATA & GOALS --}}
    @if ($activeTab === 'infos')
        <x-organisms.novels.workspace.metadata-goals />
    @endif

    {{-- TAB 11: IMPORT / EXPORT ENGINE --}}
    @if ($activeTab === 'export')
        <x-organisms.novels.workspace.import-export
            :export-format="$exportFormat"
            :export-scope="$exportScope"
            :all-chapters="$allChapters"
            :manuscript-preview="$manuscriptPreview"
            :project-preview="$projectPreview"
        />
    @endif

    <x-organisms.novels.workspace.modals
        :all-chapters="$allChapters"
        :editor-revision="$editorRevision"
        :event-scene-chapters="$eventSceneChapters"
        :franchise-characters="$franchiseCharacters"
        :franchise-events="$franchiseEvents"
        :franchise-settings="$franchiseSettings"
        :quick-edit-status="$quickEditStatus"
        :quick-edit-scene-id="$quickEditSceneId"
        :settings="$settings"
        :show-attach-character-modal="$showAttachCharacterModal"
        :show-attach-event-modal="$showAttachEventModal"
        :show-attach-setting-modal="$showAttachSettingModal"
        :show-edit-chapter-modal="$showEditChapterModal"
        :show-edit-storyline-modal="$showEditStorylineModal"
        :show-edit-timeline-modal="$showEditTimelineModal"
        :show-new-chapter-modal="$showNewChapterModal"
        :show-new-character-modal="$showNewCharacterModal"
        :show-new-event-modal="$showNewEventModal"
        :show-new-setting-modal="$showNewSettingModal"
        :show-new-storyline-modal="$showNewStorylineModal"
        :show-new-timeline-modal="$showNewTimelineModal"
        :show-new-world-entity-modal="$showNewWorldEntityModal"
        :show-quick-edit-card-modal="$showQuickEditCardModal"
        :storylines="$storylines"
    />
</div>
