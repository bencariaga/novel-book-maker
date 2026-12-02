@props([
    'allChapters',
    'editorRevision' => 0,
    'eventSceneChapters',
    'franchiseCharacters',
    'franchiseEvents',
    'franchiseSettings',
    'quickEditStatus' => 'idea',
    'quickEditSceneId' => null,
    'settings',
    'showAttachCharacterModal' => false,
    'showAttachEventModal' => false,
    'showAttachSettingModal' => false,
    'showEditChapterModal' => false,
    'showEditStorylineModal' => false,
    'showEditTimelineModal' => false,
    'showNewChapterModal' => false,
    'showNewCharacterModal' => false,
    'showNewEventModal' => false,
    'showNewSettingModal' => false,
    'showNewStorylineModal' => false,
    'showNewTimelineModal' => false,
    'showNewWorldEntityModal' => false,
    'showQuickEditCardModal' => false,
    'storylines',
])

<x-organisms.novels.workspace.manuscript-modals
    :all-chapters="$allChapters"
    :editor-revision="$editorRevision"
    :quick-edit-status="$quickEditStatus"
    :quick-edit-scene-id="$quickEditSceneId"
    :show-edit-chapter-modal="$showEditChapterModal"
    :show-new-chapter-modal="$showNewChapterModal"
    :show-quick-edit-card-modal="$showQuickEditCardModal"
/>

<x-organisms.novels.workspace.storyline-modals
    :show-edit-storyline-modal="$showEditStorylineModal"
    :show-new-storyline-modal="$showNewStorylineModal"
/>

<x-organisms.novels.workspace.character-modals
    :franchise-characters="$franchiseCharacters"
    :show-attach-character-modal="$showAttachCharacterModal"
    :show-new-character-modal="$showNewCharacterModal"
/>

<x-organisms.novels.workspace.world-modals
    :franchise-settings="$franchiseSettings"
    :settings="$settings"
    :show-attach-setting-modal="$showAttachSettingModal"
    :show-new-setting-modal="$showNewSettingModal"
    :show-new-world-entity-modal="$showNewWorldEntityModal"
/>

<x-organisms.novels.workspace.timeline-modals
    :event-scene-chapters="$eventSceneChapters"
    :franchise-events="$franchiseEvents"
    :settings="$settings"
    :show-attach-event-modal="$showAttachEventModal"
    :show-edit-timeline-modal="$showEditTimelineModal"
    :show-new-event-modal="$showNewEventModal"
    :show-new-timeline-modal="$showNewTimelineModal"
    :storylines="$storylines"
/>
