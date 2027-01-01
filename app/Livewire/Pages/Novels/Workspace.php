<?php

declare(strict_types=1);

namespace App\Livewire\Pages\Novels;

use App\Features\Novels\Workspace\Actions\ChapterCreationAction;
use App\Features\Novels\Workspace\Actions\ChapterSceneMutationAction;
use App\Features\Novels\Workspace\Actions\CharacterMutationAction;
use App\Features\Novels\Workspace\Actions\ManuscriptEditorPersistenceAction;
use App\Features\Novels\Workspace\Actions\PersonalityTraitMutationAction;
use App\Features\Novels\Workspace\Actions\PremiseBookInfoMutationAction;
use App\Features\Novels\Workspace\Actions\SceneCreationAction;
use App\Features\Novels\Workspace\Actions\StorylineMutationAction;
use App\Features\Novels\Workspace\Actions\TimelineMutationAction;
use App\Features\Novels\Workspace\Actions\WorkspaceImportExportAction;
use App\Features\Novels\Workspace\Actions\WorldbuildingMutationAction;
use App\Features\Novels\Workspace\Actions\WorldbuildingChartMutationAction;
use App\Features\Novels\Workspace\Data\WorkspaceViewDataBuilder;
use App\Features\Novels\Workspace\Queries\CharacterWorkspaceQuery;
use App\Features\Novels\Workspace\Queries\TimelineQuery;
use App\Features\Novels\Workspace\Queries\WorldbuildingQuery;
use App\Features\Novels\Workspace\Services\ManuscriptAnalyticsService;
use App\Models\Chapter;
use App\Models\Character;
use App\Models\Novel;
use App\Models\Scene;
use App\Models\Setting;
use App\Models\Timeline;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

#[Layout('layouts.app')]
class Workspace extends Component
{
    use AuthorizesRequests;
    use WithFileUploads;

    private const VALID_TABS = [
        'metadata',
        'premise',
        'outline',
        'board',
        'characters',
        'storylines',
        'story-arcs',
        'worldbuilding',
        'chronology',
        'editor',
        'import-export',
    ];

    private const LEGACY_TAB_ALIASES = [
        'infos' => 'metadata',
        'corkboard' => 'board',
        'matrix' => 'story-arcs',
        'world' => 'worldbuilding',
        'timeline' => 'chronology',
        'export' => 'import-export',
    ];

    private const VALID_CATEGORIES = [
        'settings',
        'cultures',
        'species',
        'languages',
        'religions',
        'organizations',
        'items',
        'technologies',
        'magic_systems',
    ];

    private const PERSONALITY_FRAMEWORK_DEFAULTS = [
        'mbti_energy' => '',
        'mbti_information' => '',
        'mbti_decision' => '',
        'mbti_lifestyle' => '',
        'mbti_notes' => '',
        'enneagram_type' => '',
        'enneagram_wing' => '',
        'enneagram_motivations' => '',
        'enneagram_fears' => '',
        'enneagram_desires' => '',
        'enneagram_tendencies' => '',
        'enneagram_notes' => '',
        'big_five_openness' => null,
        'big_five_conscientiousness' => null,
        'big_five_extraversion' => null,
        'big_five_agreeableness' => null,
        'big_five_neuroticism' => null,
        'big_five_openness_notes' => '',
        'big_five_conscientiousness_notes' => '',
        'big_five_extraversion_notes' => '',
        'big_five_agreeableness_notes' => '',
        'big_five_neuroticism_notes' => '',
        'big_five_notes' => '',
        'tki_competing' => null,
        'tki_collaborating' => null,
        'tki_compromising' => null,
        'tki_avoiding' => null,
        'tki_accommodating' => null,
        'tki_assertiveness' => null,
        'tki_cooperativeness' => null,
        'tki_examples' => '',
        'tki_notes' => '',
        'expected_tendencies' => '',
        'expected_strengths' => '',
        'expected_weaknesses' => '',
        'expected_development' => '',
        'expected_changes' => '',
        'expected_notes' => '',
    ];

    public Novel $novel;

    // Canonical tabs are metadata, premise, outline, board, characters, storylines,
    // story-arcs, worldbuilding, chronology, editor, and import-export.
    #[Url(as: 'tab', history: true, keep: true)]
    public string $activeTab = 'metadata';

    // Selection in outline / editor
    public ?int $selectedChapterId = null;

    public ?int $selectedSceneId = null;

    // Editor live fields
    public string $editorTitle = '';

    public string $editorContent = '';

    public string $editorSummary = '';

    public string $editorNotes = '';

    public string $editorStatus = 'draft';

    public int $editorImportance = 1;

    public ?int $editorPovCharacterId = null;

    public ?int $editorSettingId = null;

    public ?int $editorEventId = null;

    public array $editorStorylineIds = [];

    public array $editorCharacterIds = [];

    public ?int $editorTargetWords = null;

    // General Book Info fields
    public string $novelTitle = '';

    public string $novelSubtitle = '';

    public string $novelSeries = '';

    public ?int $novelVolume = null;

    public string $novelGenre = '';

    public string $novelAuthor = '';

    public int $novelTargetWords = 50_000;

    public string $novelBlurb = '';

    // Premise Development fields (Manuskript Step 1 - 4)
    public string $premiseOneSentence = '';

    public string $premiseOneParagraph = '';

    public string $premiseOnePage = '';

    public string $fullSynopsis = '';

    // Active Premise Stage Sub-tab: 1 (Logline), 2 (Summary), 3 (Synopsis), 4 (Breakdown), 'all' (Overview)
    public string $premiseStage = '1';

    // Modals & New Element State
    public bool $showNewChapterModal = false;

    public string $newChapterTitle = '';

    public bool $showEditChapterModal = false;

    public ?int $editingChapterId = null;

    public string $editingChapterTitle = '';

    public bool $showNewSceneModal = false;

    public string $newSceneTitle = '';

    public ?int $newSceneChapterId = null;

    public bool $showNewStorylineModal = false;

    public string $newStorylineTitle = '';

    public string $newStorylineColor = '#0d9488';

    public string $newStorylineDescription = '';

    public bool $showNewCharacterModal = false;

    public string $newCharacterName = '';

    public string $newCharacterRole = 'Protagonist';

    public string $newCharacterSignificance = 'Main';

    public string $newCharacterSummary = '';

    // Phase 4D Character Development Workspace State
    public ?int $selectedCharacterId = null;

    public string $characterSubTab = 'identity'; // identity, personality, motivations, arcs, relationships, appearances

    public string $characterSearch = '';

    public string $characterSignificanceFilter = 'all';

    // Character identity & profile editing
    public string $charEditName = '';

    public string $charEditFullName = '';

    public string $charEditAlias = '';

    public string $charEditStatus = 'active';

    public string $charEditRole = '';

    public string $charEditSignificance = 'Main';

    public string $charEditSummary = '';

    public string $charEditBio = '';

    public string $charEditAge = '';

    public string $charEditGender = '';

    // Character personality editing
    public string $charPersonalityOverview = '';

    public string $charPersonalityTemperament = '';

    public string $charPersonalityMannerisms = '';

    public array $personalityFramework = self::PERSONALITY_FRAMEWORK_DEFAULTS;

    public string $traitSearch = '';

    public string $traitCategoryFilter = 'all';

    public string $newPersonalityTraitName = '';

    public string $newPersonalityTraitCategory = 'neutral';

    public array $traitAssignmentNotes = [];

    public array $traitAssignmentPolarity = [];

    // Motivation item creation (goal, desire, fear, value, strength, flaw)
    public string $newMotivationType = 'goal'; // goal, desire, fear, value, strength, flaw

    public string $newMotivationTitle = '';

    public string $newMotivationDescription = '';

    // Character Arc creation
    public string $newArcTitle = '';

    public string $newArcStage = 'Introduction'; // Introduction, Inciting Change, Conflict, Development,
    // Crisis, Climax, Resolution

    public string $newArcDescription = '';

    // Character Relationship creation
    public ?int $newRelRelatedCharacterId = null;

    public string $newRelType = 'Ally';

    public string $newRelDescription = '';

    // Storyline Management State
    public ?int $editingStorylineId = null;

    public string $editStorylineTitle = '';

    public string $editStorylineColor = '#0d9488';

    public string $editStorylineDescription = '';

    public bool $showEditStorylineModal = false;

    // Attach existing franchise character modal
    public bool $showAttachCharacterModal = false;

    public ?int $attachCharacterId = null;

    public string $attachCharacterRole = 'Supporting';

    public string $attachCharacterSignificance = 'Supporting';

    // Phase 4E: Worldbuilding Wiki & Setting Manager State
    #[Url(as: 'category', history: true)]
    public string $worldCategory = 'settings'; // settings, cultures, species, languages, religions,
    // organizations, items, technologies, magic_systems

    public ?int $selectedSettingId = null;

    public string $worldSearch = '';

    public string $worldMode = 'roster';

    public string $worldChartView = 'grid';

    public string $worldChartPillar = 'all';

    public ?int $selectedWorldElementId = null;

    public ?int $editingWorldElementId = null;

    public ?int $worldElementCategoryId = null;

    public string $worldElementName = '';

    public string $worldElementDescription = '';

    public ?int $worldRelatedElementId = null;

    public string $worldRelationshipStyle = 'solid';

    public bool $showWorldElementForm = false;

    // Setting management fields
    public bool $showNewSettingModal = false;

    public string $settingName = '';

    public string $settingType = 'City';

    public ?int $settingParentId = null;

    public string $settingSummary = '';

    public string $settingDescription = '';

    public bool $showAttachSettingModal = false;

    public ?int $attachSettingId = null;

    public string $newAttributeName = '';

    public string $newAttributeValue = '';

    // Worldbuilding entity modal (cultures, species, items, etc.)
    public bool $showNewWorldEntityModal = false;

    public string $newWorldEntityType = 'culture'; // culture, species, language, religion, organization,
    // item, technology, magic_system

    public string $newWorldEntityName = '';

    public string $newWorldEntityDescription = '';

    // Phase 4F: Timeline & Chronology Sequencer State
    public ?int $selectedTimelineId = null;

    public string $timelineScope = 'novel'; // 'novel' or 'franchise'

    public string $timelineSearch = '';

    public string $timelineImportanceFilter = 'all'; // 'all', 'major', 'normal', 'minor'

    public string $timelineSortDirection = 'asc'; // 'asc' or 'desc'

    // Timeline modal fields
    public bool $showNewTimelineModal = false;

    public string $newTimelineName = '';

    public string $newTimelineDescription = '';

    public string $newTimelineScope = 'novel';

    public bool $showEditTimelineModal = false;

    public string $editTimelineName = '';

    public string $editTimelineDescription = '';

    // Timeline event modal fields
    public bool $showNewEventModal = false;

    public string $newEventTitle = '';

    public string $newEventDateLabel = '';

    public string $newEventDescription = '';

    public string $newEventImportance = 'normal'; // 'major', 'normal', 'minor'

    public ?int $newEventSceneId = null;

    public ?int $newEventStorylineId = null;

    public ?int $newEventSettingId = null;

    public array $newEventCharacterIds = [];

    // Attach existing event modal
    public bool $showAttachEventModal = false;

    public ?int $attachEventId = null;

    public string $attachEventDateLabel = '';

    // Corkboard & Outline Quick-Edit Card Modal
    public bool $showQuickEditCardModal = false;

    public ?int $quickEditSceneId = null;

    public string $quickEditTitle = '';

    public string $quickEditSummary = '';

    public string $quickEditStatus = 'draft';

    public int $quickEditImportance = 1;

    public ?int $quickEditChapterId = null;

    // Corkboard & Outline Filter States
    public ?int $filterChapterId = null;

    public string $filterStatus = 'all';

    public ?int $filterStorylineId = null;

    public string $outlineSearch = '';

    public string $matrixSceneSearch = '';

    public ?int $matrixCharacterId = null;

    public ?int $matrixStorylineId = null;

    // Import / Export properties
    public ?TemporaryUploadedFile $importFile = null;

    public string $importMode = 'append'; // 'append' or 'replace'

    public ?array $manuscriptPreview = null;

    public string $exportFormat = 'markdown';

    public string $exportScope = 'all'; // 'all' or 'selected'

    public array $exportChapterIds = [];

    public bool $exportIncludeTitles = true;

    public bool $exportIncludeSummary = true;

    public bool $exportIncludeNumbering = false;

    public bool $exportIncludeTitlePage = true;

    // Project Backup & Restore properties
    public ?TemporaryUploadedFile $projectImportFile = null;

    public ?array $projectPreview = null;

    public string $projectImportMode = 'merge'; // 'merge' or 'replace'

    // Save state indicator: 'idle', 'saving', 'saved', 'error'
    public string $saveStatus = 'saved';

    public string $saveNotification = '';

    #[Locked]
    public int $editorRevision = 0;

    public bool $showFrequencyModal = false;

    /**
     * @var array{totalWords: int, uniqueWords: int, topWords: array<int, array{word: string, count: int}>}
     */
    public array $frequencyStats = ['totalWords' => 0, 'uniqueWords' => 0, 'topWords' => []];

    public function mount(Novel $novel): void
    {
        $this->novel = $novel;
        $this->authorize('view', $novel);

        $this->activeTab = $this->resolveTab($this->activeTab);

        if (! in_array($this->worldCategory, self::VALID_CATEGORIES, true)) {
            $this->worldCategory = 'settings';
        }

        $this->loadNovelInfo();
        $this->initializeDefaultSelection();
    }

    public function updated(string $property): void
    {
        if (str_starts_with($property, 'editor')) {
            $this->saveStatus = 'unsaved';
            $this->saveNotification = 'Unsaved changes';
        }
    }

    public function loadNovelInfo(): void
    {
        $this->novelTitle = $this->novel->title ?? '';
        $this->novelSubtitle = $this->novel->subtitle ?? '';
        $this->novelSeries = $this->novel->series_name ?? '';
        $this->novelVolume = $this->novel->volume_number;
        $this->novelGenre = $this->novel->genre ?? '';
        $this->novelAuthor = $this->novel->author_name ?? '';
        $this->novelTargetWords = $this->novel->target_words ?: 50_000;
        $this->novelBlurb = $this->novel->blurb ?? '';

        $this->premiseOneSentence = $this->novel->premise_one_sentence ?? '';
        $this->premiseOneParagraph = $this->novel->premise_one_paragraph ?? '';
        $this->premiseOnePage = $this->novel->premise_one_page ?? '';
        $this->fullSynopsis = $this->novel->full_synopsis ?? '';
    }

    public function initializeDefaultSelection(): void
    {
        $firstChapter = $this->novel->chapters()->whereNull('parent_id')->orderBy('sort_order')->first();
        if ($firstChapter) {
            $this->selectedChapterId = $firstChapter->id;
            $firstScene = $firstChapter->scenes()->orderBy('sort_order')->first();
            if ($firstScene) {
                $this->populateSceneState($firstScene);
            } else {
                $this->populateChapterState($firstChapter);
            }
        } else {
            $this->clearEditorState();
        }
    }

    protected function clearEditorState(): void
    {
        $this->editorRevision++;
        $this->selectedChapterId = null;
        $this->selectedSceneId = null;

        $this->editorTitle = '';
        $this->editorContent = '';
        $this->editorSummary = '';
        $this->editorNotes = '';
        $this->editorStatus = 'draft';
        $this->editorImportance = 1;
        $this->editorPovCharacterId = null;
        $this->editorSettingId = null;
        $this->editorEventId = null;
        $this->editorStorylineIds = [];
        $this->editorCharacterIds = [];
        $this->editorTargetWords = null;
        $this->saveStatus = 'saved';
        $this->saveNotification = '';
    }

    public function setTab(string $tab, ?int $expectedRevision = null): void
    {
        if ($expectedRevision !== null && $expectedRevision !== $this->editorRevision) {
            return;
        }

        $resolvedTab = self::LEGACY_TAB_ALIASES[$tab] ?? $tab;

        if (! in_array($resolvedTab, self::VALID_TABS, true)) {
            throw ValidationException::withMessages([
                'activeTab' => 'The selected workspace section is invalid.',
            ]);
        }

        if ($this->selectedSceneId || $this->selectedChapterId) {
            if ($this->saveStatus !== 'saved' && ! $this->saveEditor(quiet: true, revision: $this->editorRevision)) {
                return;
            }
        }
        if ($this->activeTab === 'premise') {
            $this->autoSavePremise();
        }
        $this->activeTab = $resolvedTab;
    }

    public function updatedActiveTab(string $tab): void
    {
        $this->activeTab = $this->resolveTab($tab);
    }

    private function resolveTab(string $tab): string
    {
        $resolved = self::LEGACY_TAB_ALIASES[$tab] ?? $tab;

        return in_array($resolved, self::VALID_TABS, true) ? $resolved : 'metadata';
    }

    public function setPremiseStage(string $stage): void
    {
        $this->autoSavePremise();
        $this->premiseStage = $stage;
    }

    public function selectChapter(int $chapterId, ?int $expectedRevision = null): void
    {
        if ($expectedRevision !== null && $expectedRevision !== $this->editorRevision) {
            return;
        }

        $revision = $this->editorRevision;
        if ($this->selectedSceneId || $this->selectedChapterId) {
            if (! $this->saveEditor(quiet: true, revision: $revision)) {
                return;
            }
        }

        $chapter = app(ManuscriptEditorPersistenceAction::class)
            ->findOwnedChapter($this->novel, $chapterId);
        if (! $chapter) {
            return;
        }

        $this->populateChapterState($chapter);
    }

    protected function populateChapterState(Chapter $chapter): void
    {
        $this->editorRevision++;
        $this->selectedChapterId = $chapter->id;
        $this->selectedSceneId = null;

        $this->editorTitle = $chapter->title;
        $this->editorContent = $chapter->content ?? '';
        $this->editorSummary = $chapter->summary ?? '';
        $this->editorNotes = $chapter->notes ?? '';
        $this->editorStatus = $chapter->status ?? 'draft';
        $this->editorImportance = 1;
        $this->editorPovCharacterId = null;
        $this->editorSettingId = null;
        $this->editorEventId = null;
        $this->editorStorylineIds = [];
        $this->editorCharacterIds = [];
        $this->editorTargetWords = null;
        $this->saveStatus = 'saved';
        $this->saveNotification = '';
    }

    public function selectScene(int $sceneId, ?int $expectedRevision = null): void
    {
        if ($expectedRevision !== null && $expectedRevision !== $this->editorRevision) {
            return;
        }

        $revision = $this->editorRevision;
        if ($this->selectedSceneId || $this->selectedChapterId) {
            if (! $this->saveEditor(quiet: true, revision: $revision)) {
                return;
            }
        }

        $scene = app(ManuscriptEditorPersistenceAction::class)
            ->findOwnedScene($this->novel, $sceneId, true);

        if (! $scene) {
            return;
        }

        $this->populateSceneState($scene);
    }

    protected function populateSceneState(Scene $scene): void
    {
        $this->editorRevision++;
        $this->selectedSceneId = $scene->id;
        $this->selectedChapterId = $scene->chapter_id;

        $this->editorTitle = $scene->title ?? 'Untitled Scene';
        $this->editorContent = $scene->content ?? '';
        $this->editorSummary = $scene->summary ?? '';
        $this->editorNotes = $scene->notes ?? '';
        $this->editorStatus = $scene->status ?? 'idea';
        $this->editorImportance = $scene->importance ?? 1;
        $this->editorPovCharacterId = $scene->pov_character_id;
        $this->editorSettingId = $scene->setting_id;
        $this->editorEventId = $scene->event_id;
        $this->editorStorylineIds = $scene->storylines->pluck('id')->all();
        $this->editorCharacterIds = $scene->characters->pluck('id')->all();
        $this->editorTargetWords = $scene->target_words;
        $this->saveStatus = 'saved';
        $this->saveNotification = '';
    }

    public function autoSaveEditor(?int $revision = null): void
    {
        $this->saveEditor(quiet: true, revision: $revision);
    }

    public function saveEditor(bool $quiet = false, ?int $revision = null): bool
    {
        $this->authorize('update', $this->novel);

        if ($revision !== null && $revision !== $this->editorRevision) {
            return false;
        }

        $this->saveStatus = 'saving';

        if ($this->selectedSceneId) {
            $scene = app(ManuscriptEditorPersistenceAction::class)
                ->findOwnedScene($this->novel, $this->selectedSceneId);

            if (! $scene) {
                $this->saveStatus = 'error';
                $this->saveNotification = 'Scene not found or was deleted.';

                return false;
            }

            try {
                $this->validate([
                    'editorTitle' => 'required|string|max:255',
                    'editorContent' => 'string',
                    'editorSummary' => 'nullable|string',
                    'editorNotes' => 'nullable|string',
                    'editorStatus' => 'required|in:idea,outline,draft,revised,finished',
                    'editorImportance' => 'required|integer|between:1,5',
                    'editorPovCharacterId' => 'nullable|integer',
                    'editorSettingId' => 'nullable|integer',
                    'editorEventId' => 'nullable|integer',
                    'editorStorylineIds' => 'nullable|array',
                    'editorStorylineIds.*' => 'integer',
                    'editorCharacterIds' => 'nullable|array',
                    'editorCharacterIds.*' => 'integer',
                    'editorTargetWords' => 'nullable|integer|min:0|max:1000000',
                ]);
            } catch (Throwable $exception) {
                if (! $exception instanceof ValidationException) {
                    throw $exception;
                }
                $this->saveStatus = 'error';
                $this->saveNotification = 'Fix the highlighted editor fields.';
                throw $exception;
            }

            // Validate relational ownership boundaries
            try {
                $editorAction = app(ManuscriptEditorPersistenceAction::class);
                $povId = $editorAction->resolvePovCharacter($this->novel, $this->editorPovCharacterId);
                $settingId = $editorAction->resolveSetting($this->novel, $this->editorSettingId);
                $eventId = $editorAction->resolveTimelineEvent($this->novel, $this->editorEventId);
                $validStorylineIds = $editorAction->resolveStorylines($this->novel, $this->editorStorylineIds);
                $validCharacterIds = $editorAction->resolveCharacters($this->novel, $this->editorCharacterIds);
            } catch (Throwable $exception) {
                if (! $exception instanceof ValidationException) {
                    throw $exception;
                }
                $this->saveStatus = 'error';
                $this->saveNotification = 'Fix the highlighted editor fields.';
                throw $exception;
            }

            $wordCount = $this->calculateWordCount($this->editorContent);

            try {
                app(ManuscriptEditorPersistenceAction::class)->saveScene(
                    $this->novel,
                    $scene->id,
                    [
                        'title' => $this->editorTitle,
                        'content' => $this->editorContent,
                        'summary' => $this->editorSummary,
                        'notes' => $this->editorNotes,
                        'status' => $this->editorStatus,
                        'importance' => $this->editorImportance,
                        'pov_character_id' => $povId,
                        'setting_id' => $settingId,
                        'event_id' => $eventId,
                        'target_words' => $this->editorTargetWords ?: null,
                        'word_count' => $wordCount,
                    ],
                    $validStorylineIds,
                    $validCharacterIds,
                );
            } catch (Throwable $exception) {
                if ($exception instanceof ValidationException) {
                    $this->saveStatus = 'error';
                    $this->saveNotification = 'Fix the highlighted editor fields.';
                    throw $exception;
                }
                report($exception);
                $this->saveStatus = 'error';
                $this->saveNotification = 'Save failed. Please try again.';
                $this->dispatch('toast', message: 'Save failed. Please try again.', type: 'error');

                return false;
            }
        } elseif ($this->selectedChapterId) {
            $chapter = app(ManuscriptEditorPersistenceAction::class)
                ->findOwnedChapter($this->novel, $this->selectedChapterId);

            if (! $chapter) {
                $this->saveStatus = 'error';
                $this->saveNotification = 'Chapter not found or was deleted.';

                return false;
            }

            try {
                $this->validate([
                    'editorTitle' => 'required|string|max:255',
                    'editorContent' => 'string',
                    'editorSummary' => 'nullable|string',
                    'editorNotes' => 'nullable|string',
                    'editorStatus' => 'required|in:idea,outline,draft,revised,finished',
                ]);
            } catch (Throwable $exception) {
                if (! $exception instanceof ValidationException) {
                    throw $exception;
                }
                $this->saveStatus = 'error';
                $this->saveNotification = 'Fix the highlighted editor fields.';
                throw $exception;
            }

            try {
                app(ManuscriptEditorPersistenceAction::class)->saveChapter(
                    $this->novel,
                    $chapter->id,
                    [
                        'title' => $this->editorTitle,
                        'content' => $this->editorContent,
                        'summary' => $this->editorSummary,
                        'notes' => $this->editorNotes,
                        'status' => $this->editorStatus,
                    ],
                );
            } catch (Throwable $exception) {
                if ($exception instanceof ValidationException) {
                    $this->saveStatus = 'error';
                    $this->saveNotification = 'Fix the highlighted editor fields.';
                    throw $exception;
                }
                report($exception);
                $this->saveStatus = 'error';
                $this->saveNotification = 'Save failed. Please try again.';
                $this->dispatch('toast', message: 'Save failed. Please try again.', type: 'error');

                return false;
            }
        } else {
            $this->saveStatus = 'error';
            $this->saveNotification = 'Select a chapter or scene before saving.';

            return false;
        }

        $this->saveStatus = 'saved';
        $this->saveNotification = 'Saved at ' . now()->format('H:i:s');
        if (! $quiet) {
            $this->dispatch('content-saved');
        }

        return true;
    }

    public function calculateWordCount(?string $text): int
    {
        if (empty($text)) {
            return 0;
        }

        // Clean text and count words accurately
        $stripped = strip_tags($text);

        return str_word_count($stripped);
    }

    public function calculateCharacterCount(?string $text): int
    {
        if (empty($text)) {
            return 0;
        }

        return mb_strlen(strip_tags($text));
    }

    public function saveBookInfo(): void
    {
        $this->authorize('update', $this->novel);

        $this->validate([
            'novelTitle' => 'required|string|max:255',
            'novelAuthor' => 'nullable|string|max:255',
            'novelTargetWords' => 'required|integer|min:1000|max:10000000',
        ]);

        app(PremiseBookInfoMutationAction::class)->updateBookInfo($this->novel, [
            'title' => $this->novelTitle,
            'subtitle' => $this->novelSubtitle,
            'series_name' => $this->novelSeries,
            'volume_number' => $this->novelVolume,
            'genre' => $this->novelGenre,
            'author_name' => $this->novelAuthor,
            'target_words' => $this->novelTargetWords,
            'blurb' => $this->novelBlurb,
        ]);

        $this->saveNotification = 'Book details updated';
    }

    public function autoSavePremise(): void
    {
        $this->savePremise(quiet: true);
    }

    public function savePremise(bool $quiet = false): void
    {
        $this->authorize('update', $this->novel);
        $this->saveStatus = 'saving';

        $this->validate([
            'premiseOneSentence' => 'nullable|string|max:10000',
            'premiseOneParagraph' => 'nullable|string|max:50000',
            'premiseOnePage' => 'nullable|string|max:1000000',
            'fullSynopsis' => 'nullable|string|max:1000000',
        ]);

        app(PremiseBookInfoMutationAction::class)->updatePremise($this->novel, [
            'premise_one_sentence' => $this->premiseOneSentence,
            'premise_one_paragraph' => $this->premiseOneParagraph,
            'premise_one_page' => $this->premiseOnePage,
            'full_synopsis' => $this->fullSynopsis,
        ]);

        $this->saveStatus = 'saved';
        $this->saveNotification = 'Premise updated at ' . now()->format('H:i:s');
        if (! $quiet) {
            $this->dispatch('content-saved');
        }
    }

    public function createChapter(?int $expectedRevision = null): void
    {
        $this->authorize('update', $this->novel);

        if ($expectedRevision !== null && $expectedRevision !== $this->editorRevision) {
            return;
        }

        if (
            ($this->selectedSceneId
            || $this->selectedChapterId)
            && ! $this->saveEditor(quiet: true, revision: $this->editorRevision)
        ) {
            return;
        }

        $this->validate([
            'newChapterTitle' => 'required|string|max:255',
        ]);

        $chapter = app(ChapterCreationAction::class)
            ->createWithInitialScene($this->novel, $this->newChapterTitle);

        $chapterTitle = $this->newChapterTitle;
        $this->newChapterTitle = '';
        $this->showNewChapterModal = false;
        $this->populateSceneState($chapter['scene']);
        $this->dispatch('toast', message: "Chapter '{$chapterTitle}' created successfully.", type: 'success');
    }

    public function editChapter(int $chapterId): void
    {
        $chapter = app(ChapterSceneMutationAction::class)->findChapter($this->novel, $chapterId);
        if (! $chapter) {
            return;
        }

        $this->editingChapterId = $chapter->id;
        $this->editingChapterTitle = $chapter->title;
        $this->showEditChapterModal = true;
    }

    public function updateChapter(): void
    {
        $this->authorize('update', $this->novel);

        $this->validate([
            'editingChapterTitle' => 'required|string|max:255',
        ]);

        $chapter = app(ChapterSceneMutationAction::class)
            ->updateChapter($this->novel, (int) $this->editingChapterId, $this->editingChapterTitle);

        if ($chapter) {
            if ($this->selectedChapterId === $chapter->id && ! $this->selectedSceneId) {
                $this->editorTitle = $chapter->title;
            }
            $this->saveNotification = "Chapter renamed to '{$chapter->title}'.";
            $this->dispatch('toast', message: "Chapter renamed to '{$chapter->title}' successfully.", type: 'success');
        }

        $this->showEditChapterModal = false;
        $this->editingChapterId = null;
        $this->editingChapterTitle = '';
    }

    public function moveChapter(int $chapterId, string $direction): void
    {
        $this->authorize('update', $this->novel);
        app(ChapterSceneMutationAction::class)->moveChapter($this->novel, $chapterId, $direction);
        $this->saveNotification = "Chapter moved {$direction}.";
        $this->dispatch('toast', message: "Chapter moved {$direction}.", type: 'info');
    }

    public function reorderChapters(array $orderedIds): void
    {
        $this->authorize('update', $this->novel);
        app(ChapterSceneMutationAction::class)->reorderChapters(
            $this->novel,
            $this->validatedOrderedIds($orderedIds),
        );
    }

    public function createScene(?int $chapterId = null, ?int $expectedRevision = null): void
    {
        $this->authorize('update', $this->novel);

        if ($expectedRevision !== null && $expectedRevision !== $this->editorRevision) {
            return;
        }

        if (
            ($this->selectedSceneId
            || $this->selectedChapterId)
            && ! $this->saveEditor(quiet: true, revision: $this->editorRevision)
        ) {
            return;
        }

        $targetChapterId = $chapterId ?: $this->newSceneChapterId ?: $this->selectedChapterId;
        $chapter = Chapter::query()->where('novel_id', $this->novel->id)->find($targetChapterId);

        if (! $chapter) {
            return;
        }

        $scene = app(SceneCreationAction::class)
            ->create($chapter, $this->newSceneTitle);

        $sceneTitle = $scene->title;
        $this->newSceneTitle = '';
        $this->showNewSceneModal = false;
        $this->populateSceneState($scene);
        $this->saveNotification = "Scene '{$sceneTitle}' created.";
        $this->dispatch('toast', message: "Scene '{$sceneTitle}' created successfully.", type: 'success');
    }

    public function moveScene(int $sceneId, string $direction): void
    {
        $this->authorize('update', $this->novel);
        app(ChapterSceneMutationAction::class)->moveScene($this->novel, $sceneId, $direction);
        $this->saveNotification = "Scene moved {$direction}.";
        $this->dispatch('toast', message: "Scene moved {$direction}.", type: 'info');
    }

    public function reorderScenes(int $chapterId, array $orderedIds): void
    {
        $this->authorize('update', $this->novel);
        app(ChapterSceneMutationAction::class)->reorderScenes(
            $this->novel,
            $chapterId,
            $this->validatedOrderedIds($orderedIds),
        );
    }

    /**
     * @param array<array-key, mixed> $orderedIds
     * @return list<int>
     */
    private function validatedOrderedIds(array $orderedIds): array
    {
        $orderedIds = \array_values($orderedIds);

        Validator::make(
            ['orderedIds' => $orderedIds],
            [
                'orderedIds' => ['array', 'list'],
                'orderedIds.*' => ['required', 'integer', 'min:1'],
            ],
        )->validate();

        return \array_map(static fn ($id): int => (int) $id, $orderedIds);
    }

    public function moveSceneToChapter(int $sceneId, int $newChapterId, ?int $targetOrder = null): void
    {
        $this->authorize('update', $this->novel);
        $targetChapter = app(ChapterSceneMutationAction::class)
            ->moveSceneToChapter($this->novel, $sceneId, $newChapterId, $targetOrder);

        if ($targetChapter && $this->selectedSceneId === $sceneId) {
            $this->selectedChapterId = $targetChapter->id;
        }
    }

    public function resetCorkboardFilters(): void
    {
        $this->filterChapterId = null;
        $this->filterStatus = 'all';
        $this->filterStorylineId = null;
        $this->outlineSearch = '';
    }

    public function resetOutlineSearch(): void
    {
        $this->outlineSearch = '';
    }

    public function resetCharacterFilters(): void
    {
        $this->characterSignificanceFilter = 'all';
        $this->characterSearch = '';
    }

    public function resetTimelineFilters(): void
    {
        $this->timelineScope = 'novel';
        $this->timelineImportanceFilter = 'all';
        $this->timelineSearch = '';
    }

    public function resetWorldSearch(): void
    {
        $this->worldSearch = '';
    }

    public function setWorldChartView(string $view): void
    {
        $this->worldChartView = in_array($view, ['grid', 'graph'], true) ? $view : 'grid';
    }

    public function setWorldMode(string $mode): void
    {
        $this->worldMode = in_array($mode, ['roster', 'chart'], true) ? $mode : 'roster';
    }

    public function openNewSettingModal(): void
    {
        $this->authorize('update', $this->novel);
        $this->resetValidation(['settingName', 'settingType', 'settingParentId']);
        $this->settingName = '';
        $this->settingType = 'City';
        $this->settingParentId = null;
        $this->settingSummary = '';
        $this->settingDescription = '';
        $this->showNewSettingModal = true;
    }

    public function openNewWorldEntityModal(): void
    {
        $this->authorize('update', $this->novel);
        $this->resetValidation(['newWorldEntityType', 'newWorldEntityName']);
        $this->newWorldEntityType = 'culture';
        $this->newWorldEntityName = '';
        $this->newWorldEntityDescription = '';
        $this->showNewWorldEntityModal = true;
    }

    public function setWorldChartPillar(string $pillar): void
    {
        $this->worldChartPillar = in_array($pillar, ['all', 'geography', 'population', 'history'], true)
            ? $pillar
            : 'all';
    }

    public function selectWorldElement(int $elementId): void
    {
        $this->authorize('view', $this->novel);
        $element = $this->novel->worldbuildingElements()->findOrFail($elementId);
        $this->selectedWorldElementId = $element->id;
        $this->worldElementCategoryId = $element->category_id;
        $this->worldElementName = $element->name;
        $this->worldElementDescription = $element->description ?? '';
    }

    public function startCreatingWorldElement(): void
    {
        $this->authorize('update', $this->novel);
        $this->resetValidation(['worldElementCategoryId', 'worldElementName', 'worldElementDescription']);
        $this->editingWorldElementId = null;
        $this->selectedWorldElementId = null;
        $this->worldElementCategoryId = null;
        $this->worldElementName = '';
        $this->worldElementDescription = '';
        $this->showWorldElementForm = true;
    }

    public function saveWorldElement(): void
    {
        $this->authorize('update', $this->novel);
        $this->validate([
            'worldElementCategoryId' => 'required|integer|exists:worldbuilding_categories,id',
            'worldElementName' => 'required|string|max:255',
            'worldElementDescription' => 'nullable|string|max:20000',
        ]);

        $action = app(WorldbuildingChartMutationAction::class);
        $element = $this->editingWorldElementId
            ? $action->update(
                $this->novel,
                $this->editingWorldElementId,
                (int) $this->worldElementCategoryId,
                $this->worldElementName,
                $this->worldElementDescription,
            )
            : $action->create(
                $this->novel,
                (int) $this->worldElementCategoryId,
                $this->worldElementName,
                $this->worldElementDescription,
            );

        $this->selectedWorldElementId = $element->id;
        $this->editingWorldElementId = null;
        $this->showWorldElementForm = false;
        $this->saveNotification = 'Worldbuilding chart element saved.';
    }

    public function editWorldElement(int $elementId): void
    {
        $this->authorize('update', $this->novel);
        $element = $this->novel->worldbuildingElements()->findOrFail($elementId);
        $this->editingWorldElementId = $element->id;
        $this->showWorldElementForm = true;
        $this->selectWorldElement($elementId);
    }

    public function deleteWorldElement(int $elementId): void
    {
        $this->authorize('update', $this->novel);
        app(WorldbuildingChartMutationAction::class)->delete($this->novel, $elementId);

        if ($this->selectedWorldElementId === $elementId) {
            $this->selectedWorldElementId = null;
            $this->editingWorldElementId = null;
            $this->showWorldElementForm = false;
        }

        $this->dispatch('toast', message: 'Worldbuilding element deleted.', type: 'success');
    }

    public function connectWorldElements(): void
    {
        $this->authorize('update', $this->novel);
        $this->validate([
            'selectedWorldElementId' => [
                'required',
                'integer',
                Rule::exists('worldbuilding_elements', 'id')->where('novel_id', $this->novel->id),
            ],
            'worldRelatedElementId' => [
                'required',
                'integer',
                'different:selectedWorldElementId',
                Rule::exists('worldbuilding_elements', 'id')->where('novel_id', $this->novel->id),
            ],
            'worldRelationshipStyle' => 'required|string|in:solid,dashed',
        ]);

        app(WorldbuildingChartMutationAction::class)->connect(
            $this->novel,
            (int) $this->selectedWorldElementId,
            $this->worldRelatedElementId,
            $this->worldRelationshipStyle,
        );
        $this->worldRelatedElementId = null;
    }

    public function deleteWorldRelationship(int $relationshipId): void
    {
        $this->authorize('update', $this->novel);
        app(WorldbuildingChartMutationAction::class)->deleteRelationship($this->novel, $relationshipId);
        $this->dispatch('toast', message: 'Worldbuilding relationship removed.', type: 'success');
    }

    public function openQuickEditCard(int $sceneId): void
    {
        $action = app(ChapterSceneMutationAction::class);
        $scene = $action->findQuickEditScene($this->novel, $sceneId);

        if (! $scene) {
            return;
        }

        $this->quickEditSceneId = $scene->id;
        $state = $action->toQuickEditState($scene);
        $this->quickEditTitle = $state['quickEditTitle'];
        $this->quickEditSummary = $state['quickEditSummary'];
        $this->quickEditStatus = $state['quickEditStatus'];
        $this->quickEditImportance = $state['quickEditImportance'];
        $this->quickEditChapterId = $state['quickEditChapterId'];
        $this->showQuickEditCardModal = true;
    }

    public function saveQuickEditCard(): void
    {
        $this->authorize('update', $this->novel);

        $this->validate([
            'quickEditSceneId' => 'required|integer|min:1',
            'quickEditTitle' => 'required|string|max:255',
            'quickEditStatus' => 'required|in:idea,outline,draft,revised,finished',
            'quickEditImportance' => 'required|integer|between:1,5',
            'quickEditChapterId' => 'required|integer|min:1',
        ]);

        $sceneId = $this->quickEditSceneId;
        if ($sceneId === null) {
            throw ValidationException::withMessages([
                'quickEditSceneId' => 'Select a scene before saving.',
            ]);
        }

        $chapterId = $this->quickEditChapterId;
        if ($chapterId === null) {
            throw ValidationException::withMessages([
                'quickEditChapterId' => 'Select a destination chapter before saving.',
            ]);
        }

        $result = app(ChapterSceneMutationAction::class)->saveQuickEdit(
            $this->novel,
            $sceneId,
            $chapterId,
            [
                'title' => $this->quickEditTitle,
                'summary' => $this->quickEditSummary,
                'status' => $this->quickEditStatus,
                'importance' => $this->quickEditImportance,
            ],
        );

        if (! $result) {
            return;
        }

        $scene = $result['scene'];
        $destinationChapter = $result['chapter'];

        if ($this->selectedSceneId === $scene->id) {
            $this->editorTitle = $scene->title;
            $this->editorSummary = $scene->summary ?? '';
            $this->editorStatus = $scene->status;
            $this->editorImportance = $scene->importance;
            $this->selectedChapterId = $destinationChapter->id;
        }

        $this->showQuickEditCardModal = false;
        $this->quickEditSceneId = null;
        $this->saveNotification = "Card '{$scene->title}' updated.";
        $this->dispatch('toast', message: "Card '{$scene->title}' updated successfully.", type: 'success');
    }

    public function deleteSelectedScene(int $sceneId): void
    {
        $this->authorize('update', $this->novel);

        $result = app(ChapterSceneMutationAction::class)->deleteScene($this->novel, $sceneId);

        if (! $result) {
            $this->saveNotification = 'Scene not found or already deleted.';
            $this->dispatch('toast', message: 'Scene not found or already deleted.', type: 'warning');

            return;
        }

        $chapterId = $result['chapterId'];
        $sceneTitle = $result['title'];

        if ($this->quickEditSceneId === $sceneId) {
            $this->showQuickEditCardModal = false;
            $this->quickEditSceneId = null;
        }

        if ($this->selectedSceneId === $sceneId) {
            $nextScene = Scene::query()
                ->where('chapter_id', $chapterId)
                ->orderBy('sort_order')
                ->first();

            if ($nextScene) {
                $this->populateSceneState($nextScene);
            } else {
                $chapter = Chapter::query()->where('novel_id', $this->novel->id)->find($chapterId);
                if ($chapter) {
                    $this->populateChapterState($chapter);
                } else {
                    $this->initializeDefaultSelection();
                }
            }
        }

        $this->saveNotification = "Scene '{$sceneTitle}' deleted.";
        $this->dispatch('toast', message: "Scene '{$sceneTitle}' deleted successfully.", type: 'success');
    }

    public function deleteSelectedChapter(int $chapterId): void
    {
        $this->authorize('update', $this->novel);
        $deleted = app(ChapterSceneMutationAction::class)->deleteChapter($this->novel, $chapterId);

        if (! $deleted) {
            $this->saveNotification = 'Chapter not found or already deleted.';
            $this->dispatch('toast', message: 'Chapter not found or already deleted.', type: 'warning');

            return;
        }

        if ($this->filterChapterId === $chapterId) {
            $this->filterChapterId = null;
        }
        $this->initializeDefaultSelection();
        $this->saveNotification = 'Chapter deleted.';
        $this->dispatch('toast', message: 'Chapter deleted successfully.', type: 'success');
    }

    public function createStoryline(): void
    {
        $this->authorize('update', $this->novel);

        $this->validate([
            'newStorylineTitle' => 'required|string|max:255',
            'newStorylineColor' => 'required|string|regex:/\A#[0-9A-Fa-f]{6}\z/',
        ]);

        app(StorylineMutationAction::class)->create(
            $this->novel,
            $this->newStorylineTitle,
            $this->newStorylineColor,
            $this->newStorylineDescription,
        );

        $this->saveNotification = 'Storyline created.';
        $this->dispatch('toast', message: 'Storyline created successfully.', type: 'success');
        $this->newStorylineTitle = '';
        $this->newStorylineDescription = '';
        $this->showNewStorylineModal = false;
    }

    public function editStoryline(int $storylineId): void
    {
        $this->authorize('update', $this->novel);

        $action = app(StorylineMutationAction::class);
        $storyline = $action->findForEdit($this->novel, $storylineId);

        if (! $storyline) {
            abort(404);
        }

        $this->editingStorylineId = $storyline->id;
        $state = $action->toEditState($storyline);
        $this->editStorylineTitle = $state['editStorylineTitle'];
        $this->editStorylineColor = $state['editStorylineColor'];
        $this->editStorylineDescription = $state['editStorylineDescription'];
        $this->showEditStorylineModal = true;
    }

    public function updateStoryline(): void
    {
        $this->authorize('update', $this->novel);

        $this->validate([
            'editStorylineTitle' => 'required|string|max:255',
            'editStorylineColor' => 'required|string|regex:/\A#[0-9A-Fa-f]{6}\z/',
        ]);

        if (! $this->editingStorylineId) {
            return;
        }

        app(StorylineMutationAction::class)->update(
            $this->novel,
            $this->editingStorylineId,
            $this->editStorylineTitle,
            $this->editStorylineColor,
            $this->editStorylineDescription,
        );

        $this->showEditStorylineModal = false;
        $this->editingStorylineId = null;
        $this->saveNotification = 'Storyline updated.';
        $this->dispatch('toast', message: 'Storyline updated successfully.', type: 'success');
    }

    public function deleteStoryline(int $storylineId): void
    {
        $this->authorize('update', $this->novel);
        app(StorylineMutationAction::class)->delete($this->novel, $storylineId);
        if ($this->filterStorylineId === $storylineId) {
            $this->filterStorylineId = null;
        }
        $this->saveNotification = 'Storyline deleted.';
        $this->dispatch('toast', message: 'Storyline deleted successfully.', type: 'success');
    }

    public function createCharacter(): void
    {
        $this->authorize('update', $this->novel);

        $this->validate([
            'newCharacterName' => 'required|string|max:255',
            'newCharacterRole' => 'required|string|max:100',
            'newCharacterSignificance' => 'required|string|in:Main,Supporting,Minor,Background',
        ]);

        $character = app(CharacterMutationAction::class)->create($this->novel, [
            'name' => $this->newCharacterName,
            'role' => $this->newCharacterRole,
            'significance' => $this->newCharacterSignificance,
            'summary' => $this->newCharacterSummary,
        ]);

        $charName = $character->name;
        $this->newCharacterName = '';
        $this->newCharacterRole = 'Protagonist';
        $this->newCharacterSignificance = 'Main';
        $this->newCharacterSummary = '';
        $this->showNewCharacterModal = false;
        $this->saveNotification = "Character '{$charName}' created.";
        $this->dispatch('toast', message: "Character '{$charName}' created successfully.", type: 'success');
        $this->selectCharacter($character->id);
    }

    public function attachExistingCharacter(): void
    {
        $this->authorize('update', $this->novel);

        $this->validate([
            'attachCharacterId' => 'required|integer',
            'attachCharacterRole' => 'required|string|max:100',
            'attachCharacterSignificance' => 'required|string|in:Main,Supporting,Minor,Background',
        ]);

        $character = app(CharacterMutationAction::class)->attach(
            $this->novel,
            (int) $this->attachCharacterId,
            $this->attachCharacterRole,
            $this->attachCharacterSignificance,
        );

        $this->showAttachCharacterModal = false;
        $this->attachCharacterId = null;
        $this->saveNotification = "Character '{$character->name}' linked to novel.";
        $this->dispatch(
            'toast',
            message: "Character '{$character->name}' linked to novel successfully.",
            type: 'success',
        );
        $this->selectCharacter($character->id);
    }

    public function selectCharacter(int $characterId): void
    {
        $this->authorize('view', $this->novel);

        $query = app(CharacterWorkspaceQuery::class);
        $character = $query->findForSelection($this->novel, $characterId);

        if (! $character) {
            abort(404);
        }

        $this->populateCharacterState($character);
        if ($this->characterSubTab === 'personality') {
            $this->hydratePersonalityTraitAssignments();
        }
        $this->activeTab = 'characters';
    }

    public function openMatrixInspector(int $characterId, int $storylineId): void
    {
        $this->authorize('view', $this->novel);
        $this->novel->characters()->findOrFail($characterId);
        $this->novel->storylines()->findOrFail($storylineId);
        $this->matrixCharacterId = $characterId;
        $this->matrixStorylineId = $storylineId;
        $this->matrixSceneSearch = '';
    }

    public function closeMatrixInspector(): void
    {
        $this->matrixCharacterId = null;
        $this->matrixStorylineId = null;
        $this->matrixSceneSearch = '';
    }

    public function associateMatrixScene(int $sceneId): void
    {
        $this->authorize('update', $this->novel);
        if ($this->matrixCharacterId === null || $this->matrixStorylineId === null) {
            throw ValidationException::withMessages([
                'matrixInspector' => 'Select a character and storyline first.',
            ]);
        }

        app(StorylineMutationAction::class)->associateScene(
            $this->novel,
            $this->matrixCharacterId,
            $this->matrixStorylineId,
            $sceneId,
        );
        $this->dispatch('toast', message: 'Scene association saved.', type: 'success');
    }

    public function detachMatrixScene(int $sceneId): void
    {
        $this->authorize('update', $this->novel);
        if ($this->matrixCharacterId === null || $this->matrixStorylineId === null) {
            throw ValidationException::withMessages([
                'matrixInspector' => 'Select a character and storyline first.',
            ]);
        }

        app(StorylineMutationAction::class)->detachSceneAssociation(
            $this->novel,
            $this->matrixCharacterId,
            $this->matrixStorylineId,
            $sceneId,
        );
        $this->dispatch('toast', message: 'Scene association removed.', type: 'success');
    }

    protected function populateCharacterState(Character $character): void
    {
        $this->selectedCharacterId = $character->id;

        $state = app(CharacterWorkspaceQuery::class)->toFormState($character);
        $this->charEditName = $state['charEditName'];
        $this->charEditFullName = $state['charEditFullName'];
        $this->charEditAlias = $state['charEditAlias'];
        $this->charEditStatus = $state['charEditStatus'];
        $this->charEditRole = $state['charEditRole'];
        $this->charEditSignificance = $state['charEditSignificance'];
        $this->charEditSummary = $state['charEditSummary'];
        $this->charEditBio = $state['charEditBio'];
        $this->charEditAge = $state['charEditAge'];
        $this->charEditGender = $state['charEditGender'];
        $this->charPersonalityOverview = $state['charPersonalityOverview'];
        $this->charPersonalityTemperament = $state['charPersonalityTemperament'];
        $this->charPersonalityMannerisms = $state['charPersonalityMannerisms'];
        $this->personalityFramework = array_replace(
            self::PERSONALITY_FRAMEWORK_DEFAULTS,
            array_intersect_key(
                $character->personality?->getAttributes() ?? [],
                self::PERSONALITY_FRAMEWORK_DEFAULTS,
            ),
        );
    }

    public function setCharacterSubTab(string $subTab): void
    {
        $this->characterSubTab = in_array(
            $subTab,
            ['identity', 'personality', 'motivations', 'arcs', 'relationships', 'appearances'],
            strict: true,
        )
            ? $subTab
            : 'identity';

        if ($this->characterSubTab === 'personality' && $this->selectedCharacterId) {
            $this->hydratePersonalityTraitAssignments();
        }
    }

    private function hydratePersonalityTraitAssignments(): void
    {
        if (! $this->selectedCharacterId) {
            return;
        }

        $character = $this->novel->characters()
            ->with('traits')
            ->findOrFail($this->selectedCharacterId);
        $this->traitAssignmentNotes = [];
        $this->traitAssignmentPolarity = [];

        foreach ($character->traits as $assignment) {
            $this->traitAssignmentNotes[$assignment->id] = $assignment->notes ?? '';
            $this->traitAssignmentPolarity[$assignment->id] = $assignment->polarity->value;
        }
    }

    public function saveCharacterIdentity(): void
    {
        $this->authorize('update', $this->novel);

        if (! $this->selectedCharacterId) {
            return;
        }

        $this->validate([
            'charEditName' => 'required|string|max:255',
            'charEditRole' => 'required|string|max:100',
            'charEditSignificance' => 'required|string|in:Main,Supporting,Minor,Background',
            'charEditStatus' => 'required|string|in:active,inactive,deceased,unknown',
        ]);

        $character = app(CharacterMutationAction::class)->saveIdentity(
            $this->novel,
            (int) $this->selectedCharacterId,
            [
                'name' => $this->charEditName,
                'full_name' => $this->charEditFullName,
                'alias' => $this->charEditAlias,
                'status' => $this->charEditStatus,
                'summary' => $this->charEditSummary,
                'role' => $this->charEditRole,
                'significance' => $this->charEditSignificance,
                'bio' => $this->charEditBio,
                'age' => $this->charEditAge,
                'gender' => $this->charEditGender,
            ],
        );

        $this->saveNotification = "Character '{$character->name}' updated.";
    }

    public function saveCharacterPersonality(): void
    {
        $this->authorize('update', $this->novel);

        if (! $this->selectedCharacterId) {
            return;
        }

        $rules = [
            'personalityFramework.mbti_energy' => 'nullable|string|in:E,I',
            'personalityFramework.mbti_information' => 'nullable|string|in:S,N',
            'personalityFramework.mbti_decision' => 'nullable|string|in:T,F',
            'personalityFramework.mbti_lifestyle' => 'nullable|string|in:J,P',
            'personalityFramework.enneagram_type' => 'nullable|integer|between:1,9',
            'personalityFramework.enneagram_wing' => 'nullable|integer|between:1,9',
        ];

        foreach ([
            'big_five_openness',
            'big_five_conscientiousness',
            'big_five_extraversion',
            'big_five_agreeableness',
            'big_five_neuroticism',
            'tki_competing',
            'tki_collaborating',
            'tki_compromising',
            'tki_avoiding',
            'tki_accommodating',
            'tki_assertiveness',
            'tki_cooperativeness',
        ] as $scoreField) {
            $rules["personalityFramework.{$scoreField}"] = 'nullable|integer|between:0,100';
        }

        foreach ([
            'mbti_notes',
            'enneagram_motivations',
            'enneagram_fears',
            'enneagram_desires',
            'enneagram_tendencies',
            'enneagram_notes',
            'big_five_notes',
            'big_five_openness_notes',
            'big_five_conscientiousness_notes',
            'big_five_extraversion_notes',
            'big_five_agreeableness_notes',
            'big_five_neuroticism_notes',
            'tki_examples',
            'tki_notes',
            'expected_tendencies',
            'expected_strengths',
            'expected_weaknesses',
            'expected_development',
            'expected_changes',
            'expected_notes',
        ] as $textField) {
            $rules["personalityFramework.{$textField}"] = 'nullable|string|max:10000';
        }

        $validated = $this->validate($rules);
        $framework = $validated['personalityFramework'];
        foreach ([
            'enneagram_type',
            'enneagram_wing',
            'big_five_openness',
            'big_five_conscientiousness',
            'big_five_extraversion',
            'big_five_agreeableness',
            'big_five_neuroticism',
            'tki_competing',
            'tki_collaborating',
            'tki_compromising',
            'tki_avoiding',
            'tki_accommodating',
            'tki_assertiveness',
            'tki_cooperativeness',
        ] as $numericField) {
            if (($framework[$numericField] ?? null) === '') {
                $framework[$numericField] = null;
            }
        }

        if (
            $framework['enneagram_wing'] !== null
            && ($framework['enneagram_type'] === null || $framework['enneagram_type'] === '')
        ) {
            throw ValidationException::withMessages([
                'personalityFramework.enneagram_wing' => 'Choose a core type before assigning a wing.',
            ]);
        }

        if (
            $framework['enneagram_type'] !== null
            && $framework['enneagram_type'] !== ''
            && $framework['enneagram_wing'] !== null
            && $framework['enneagram_wing'] !== ''
            && ! in_array(
                (int) $framework['enneagram_wing'],
                [
                    ((int) $framework['enneagram_type'] + 7) % 9 + 1,
                    (int) $framework['enneagram_type'] % 9 + 1,
                ],
                true,
            )
        ) {
            throw ValidationException::withMessages([
                'personalityFramework.enneagram_wing' => 'Choose an adjacent Enneagram wing.',
            ]);
        }

        $character = app(CharacterMutationAction::class)->savePersonality(
            $this->novel,
            (int) $this->selectedCharacterId,
            array_merge([
                'overview' => $this->charPersonalityOverview,
                'temperament' => $this->charPersonalityTemperament,
                'mannerisms' => $this->charPersonalityMannerisms,
            ], $framework),
        );

        $this->saveNotification = "Personality notes saved for '{$character->name}'.";
    }

    public function addPersonalityTrait(int $traitId): void
    {
        $this->authorize('update', $this->novel);
        if (! $this->selectedCharacterId) {
            return;
        }

        app(PersonalityTraitMutationAction::class)->add(
            $this->novel,
            $this->selectedCharacterId,
            $traitId,
        );
        $this->hydratePersonalityTraitAssignments();
    }

    public function createPersonalityTrait(): void
    {
        $this->authorize('update', $this->novel);
        if (! $this->selectedCharacterId) {
            return;
        }

        $this->validate([
            'newPersonalityTraitName' => 'required|string|max:100',
            'newPersonalityTraitCategory' => 'required|string|in:positive,negative,neutral,emotional,intellectual,social,moral,behavioral',
        ]);

        app(PersonalityTraitMutationAction::class)->createAndAdd(
            $this->novel,
            $this->selectedCharacterId,
            trim($this->newPersonalityTraitName),
            $this->newPersonalityTraitCategory,
        );

        $this->newPersonalityTraitName = '';
        $this->hydratePersonalityTraitAssignments();
    }

    public function removePersonalityTrait(int $characterTraitId): void
    {
        $this->authorize('update', $this->novel);
        if (! $this->selectedCharacterId) {
            return;
        }

        app(PersonalityTraitMutationAction::class)->remove(
            $this->novel,
            $this->selectedCharacterId,
            $characterTraitId,
        );
        unset($this->traitAssignmentNotes[$characterTraitId], $this->traitAssignmentPolarity[$characterTraitId]);
    }

    public function savePersonalityTraitDetails(int $characterTraitId): void
    {
        $this->authorize('update', $this->novel);
        if (! $this->selectedCharacterId) {
            return;
        }

        $polarity = $this->traitAssignmentPolarity[$characterTraitId] ?? 'Neutral';
        $notes = $this->traitAssignmentNotes[$characterTraitId] ?? null;
        $validated = Validator::make(
            ['polarity' => $polarity, 'notes' => $notes],
            ['polarity' => 'required|string|in:Positive,Negative,Neutral', 'notes' => 'nullable|string|max:5000'],
        )->validate();

        app(PersonalityTraitMutationAction::class)->update(
            $this->novel,
            $this->selectedCharacterId,
            $characterTraitId,
            $validated['polarity'],
            $validated['notes'],
        );
    }

    public function addCharacterMotivation(): void
    {
        $this->authorize('update', $this->novel);

        if (! $this->selectedCharacterId) {
            return;
        }

        $this->validate([
            'newMotivationType' => 'required|string|in:goal,desire,fear,value,strength,flaw',
            'newMotivationTitle' => 'required|string|max:255',
        ]);

        app(CharacterMutationAction::class)->addMotivation(
            $this->novel,
            (int) $this->selectedCharacterId,
            $this->newMotivationType,
            $this->newMotivationTitle,
            $this->newMotivationDescription,
        );

        $this->newMotivationTitle = '';
        $this->newMotivationDescription = '';
    }

    public function deleteCharacterMotivation(string $type, int $id): void
    {
        $this->authorize('update', $this->novel);

        if (! $this->selectedCharacterId) {
            return;
        }
        app(CharacterMutationAction::class)->deleteMotivation(
            $this->novel,
            (int) $this->selectedCharacterId,
            $type,
            $id,
        );
    }

    public function addCharacterArc(): void
    {
        $this->authorize('update', $this->novel);

        if (! $this->selectedCharacterId) {
            return;
        }

        $this->validate([
            'newArcTitle' => 'required|string|max:255',
            'newArcStage' => 'required|string|max:100',
        ]);

        app(CharacterMutationAction::class)->addArc(
            $this->novel,
            (int) $this->selectedCharacterId,
            [
                'title' => $this->newArcTitle,
                'stage' => $this->newArcStage,
                'description' => $this->newArcDescription,
            ],
        );

        $this->newArcTitle = '';
        $this->newArcDescription = '';
    }

    public function deleteCharacterArc(int $arcId): void
    {
        $this->authorize('update', $this->novel);

        if (! $this->selectedCharacterId) {
            return;
        }
        app(CharacterMutationAction::class)->deleteArc(
            $this->novel,
            (int) $this->selectedCharacterId,
            $arcId,
        );
        $this->saveNotification = 'Arc milestone deleted.';
        $this->dispatch('toast', message: 'Arc milestone deleted successfully.', type: 'success');
    }

    public function addCharacterRelationship(): void
    {
        $this->authorize('update', $this->novel);

        if (! $this->selectedCharacterId) {
            return;
        }

        $this->validate([
            'newRelRelatedCharacterId' => 'required|integer|different:selectedCharacterId',
            'newRelType' => 'required|string|max:100',
        ]);

        app(CharacterMutationAction::class)->addRelationship(
            $this->novel,
            (int) $this->selectedCharacterId,
            (int) $this->newRelRelatedCharacterId,
            $this->newRelType,
            $this->newRelDescription,
        );

        $this->newRelRelatedCharacterId = null;
        $this->newRelDescription = '';
    }

    public function deleteCharacterRelationship(int $relId): void
    {
        $this->authorize('update', $this->novel);

        if (! $this->selectedCharacterId) {
            return;
        }
        app(CharacterMutationAction::class)->deleteRelationship(
            $this->novel,
            (int) $this->selectedCharacterId,
            $relId,
        );
        $this->saveNotification = 'Relationship removed.';
        $this->dispatch('toast', message: 'Relationship removed successfully.', type: 'success');
    }

    public function detachCharacter(int $characterId): void
    {
        $this->authorize('update', $this->novel);
        app(CharacterMutationAction::class)->detach($this->novel, $characterId);

        if ($this->selectedCharacterId === $characterId) {
            $this->selectedCharacterId = null;
        }

        $this->saveNotification = 'Character detached from novel.';
        $this->dispatch('toast', message: 'Character detached from novel successfully.', type: 'success');
    }

    // Phase 4E: Worldbuilding & Setting Manager Methods
    public function setWorldCategory(string $category): void
    {
        $this->worldCategory = in_array($category, self::VALID_CATEGORIES, true) ? $category : 'settings';
    }

    public function selectSetting(int $settingId): void
    {
        $this->authorize('view', $this->novel);
        $setting = app(WorldbuildingQuery::class)->findSettingForSelection($this->novel, $settingId);

        if (! $setting) {
            abort(404);
        }

        $this->populateSettingState($setting);
    }

    protected function populateSettingState(Setting $setting): void
    {
        $this->selectedSettingId = $setting->id;

        $state = app(WorldbuildingQuery::class)->toSettingFormState($setting);
        $this->settingName = $state['settingName'];
        $this->settingType = $state['settingType'];
        $this->settingParentId = $state['settingParentId'];
        $this->settingSummary = $state['settingSummary'];
        $this->settingDescription = $state['settingDescription'];
    }

    public function createSetting(): void
    {
        $this->authorize('update', $this->novel);

        $this->validate([
            'settingName' => 'required|string|max:255',
            'settingType' => 'required|string',
            'settingParentId' => 'nullable|integer',
        ]);

        $setting = app(WorldbuildingMutationAction::class)->createSetting($this->novel, [
            'parent_id' => $this->settingParentId,
            'name' => $this->settingName,
            'type' => $this->settingType,
            'summary' => $this->settingSummary,
            'description' => $this->settingDescription,
        ]);

        $this->showNewSettingModal = false;
        $this->settingName = '';
        $this->settingSummary = '';
        $this->settingDescription = '';
        $this->settingParentId = null;
        $this->selectSetting($setting->id);
        $this->saveNotification = "Setting '{$setting->name}' created and linked.";
        $this->dispatch('toast', message: "Location '{$setting->name}' created successfully.", type: 'success');
    }

    public function updateSetting(): void
    {
        $this->authorize('update', $this->novel);

        if (! $this->selectedSettingId) {
            return;
        }

        $this->validate([
            'settingName' => 'required|string|max:255',
            'settingType' => 'required|string',
            'settingParentId' => 'nullable|integer|different:selectedSettingId',
        ]);

        $setting = app(WorldbuildingMutationAction::class)->updateSetting(
            $this->novel,
            (int) $this->selectedSettingId,
            [
                'name' => $this->settingName,
                'type' => $this->settingType,
                'parent_id' => $this->settingParentId,
                'summary' => $this->settingSummary,
                'description' => $this->settingDescription,
            ],
        );

        $this->saveNotification = "Setting '{$setting->name}' updated.";
        $this->dispatch('toast', message: "Location '{$setting->name}' updated successfully.", type: 'success');
    }

    public function deleteSetting(int $settingId): void
    {
        $this->authorize('update', $this->novel);
        app(WorldbuildingMutationAction::class)->deleteSetting($this->novel, $settingId);

        if ($this->selectedSettingId === $settingId) {
            $this->selectedSettingId = null;
        }

        $this->saveNotification = 'Setting deleted.';
        $this->dispatch('toast', message: 'Setting deleted successfully.', type: 'success');
    }

    public function attachExistingSetting(): void
    {
        $this->authorize('update', $this->novel);

        $this->validate([
            'attachSettingId' => 'required|integer',
        ]);

        $setting = app(WorldbuildingMutationAction::class)->attachSetting(
            $this->novel,
            (int) $this->attachSettingId,
        );

        $this->showAttachSettingModal = false;
        $this->attachSettingId = null;
        $this->saveNotification = "Location '{$setting->name}' linked to novel.";
        $this->dispatch('toast', message: "Location '{$setting->name}' linked to novel successfully.", type: 'success');
        $this->selectSetting($setting->id);
    }

    public function detachSetting(int $settingId): void
    {
        $this->authorize('update', $this->novel);
        app(WorldbuildingMutationAction::class)->detachSetting($this->novel, $settingId);

        if ($this->selectedSettingId === $settingId) {
            $this->selectedSettingId = null;
        }

        $this->saveNotification = 'Setting detached.';
        $this->dispatch('toast', message: 'Setting detached successfully.', type: 'success');
    }

    public function addSettingAttribute(): void
    {
        $this->authorize('update', $this->novel);

        if (! $this->selectedSettingId) {
            return;
        }

        $this->validate([
            'newAttributeName' => 'required|string|max:255',
            'newAttributeValue' => 'nullable|string',
        ]);

        app(WorldbuildingMutationAction::class)->addAttribute(
            $this->novel,
            (int) $this->selectedSettingId,
            $this->newAttributeName,
            $this->newAttributeValue,
        );

        $this->newAttributeName = '';
        $this->newAttributeValue = '';
    }

    public function deleteSettingAttribute(int $attrId): void
    {
        $this->authorize('update', $this->novel);

        if (! $this->selectedSettingId) {
            return;
        }
        app(WorldbuildingMutationAction::class)->deleteAttribute(
            $this->novel,
            (int) $this->selectedSettingId,
            $attrId,
        );
    }

    public function createWorldEntity(): void
    {
        $this->authorize('update', $this->novel);

        $this->validate([
            'newWorldEntityType' => [
                'required',
                'in:culture,species,language,religion,organization,item,technology,magic_system',
            ],
            'newWorldEntityName' => 'required|string|max:255',
        ]);

        app(WorldbuildingMutationAction::class)->createWorldEntity(
            $this->novel,
            $this->newWorldEntityType,
            $this->newWorldEntityName,
            $this->newWorldEntityDescription,
        );

        $this->showNewWorldEntityModal = false;
        $this->newWorldEntityName = '';
        $this->newWorldEntityDescription = '';
        $this->saveNotification = 'New encyclopedic entity recorded.';
        $this->dispatch('toast', message: 'World lore entry created successfully.', type: 'success');
    }

    public function deleteWorldEntity(string $category, int $id): void
    {
        $this->authorize('update', $this->novel);
        app(WorldbuildingMutationAction::class)->deleteWorldEntity($this->novel, $category, $id);
        $this->saveNotification = 'World lore entry deleted.';
        $this->dispatch('toast', message: 'World lore entry deleted successfully.', type: 'success');
    }

    public function handleImport(): void
    {
        $this->analyzeManuscriptFile();
    }

    public function analyzeManuscriptFile(): void
    {
        $this->authorize('update', $this->novel);

        $this->validate([
            'importFile' => 'required|file|max:10240', // 10MB
        ]);

        $file = $this->importFile;

        if ($file === null) {
            throw ValidationException::withMessages([
                'importFile' => 'A manuscript file is required.',
            ]);
        }

        $this->manuscriptPreview = app(WorkspaceImportExportAction::class)
            ->previewManuscriptFile($file);
    }

    public function commitManuscriptImport(): void
    {
        $this->authorize('update', $this->novel);

        $this->validate([
            'importFile' => 'required|file|max:10240',
            'importMode' => 'required|in:append,replace',
        ]);

        $file = $this->importFile;

        if ($file === null) {
            throw ValidationException::withMessages([
                'importFile' => 'A manuscript file is required.',
            ]);
        }

        $result = app(WorkspaceImportExportAction::class)
            ->commitManuscriptFile($this->novel, $file, $this->importMode);

        $this->saveNotification = sprintf(
            'Successfully imported %s chapters and %s scenes.',
            $result['chapters_created'],
            $result['scenes_created'],
        );
        $this->importFile = null;
        $this->manuscriptPreview = null;
        $this->initializeDefaultSelection();
        $this->activeTab = 'editor';
    }

    public function cancelManuscriptImport(): void
    {
        $this->importFile = null;
        $this->manuscriptPreview = null;
    }

    public function analyzeProjectFile(): void
    {
        $this->authorize('update', $this->novel);

        $this->validate([
            'projectImportFile' => 'required|file|max:20480', // 20MB
        ]);

        $file = $this->projectImportFile;

        if ($file === null) {
            throw ValidationException::withMessages([
                'projectImportFile' => 'A project archive is required.',
            ]);
        }

        $validation = app(WorkspaceImportExportAction::class)
            ->validateProjectFile($file);

        if (! $validation['valid']) {
            $this->addError('projectImportFile', $validation['error']);
            $this->projectPreview = null;

            return;
        }

        $this->projectPreview = $validation;
    }

    public function commitProjectImport(): void
    {
        $this->authorize('update', $this->novel);

        $this->validate([
            'projectImportMode' => 'required|in:merge,replace',
        ]);

        $projectData = $this->projectPreview['data'] ?? null;

        if (! \is_array($projectData) || $projectData === []) {
            throw ValidationException::withMessages([
                'projectImportFile' => 'Review a valid project archive before restoring it.',
            ]);
        }

        $result = app(WorkspaceImportExportAction::class)->commitProject(
            $this->novel,
            $projectData,
            $this->projectImportMode,
        );

        $this->saveNotification = sprintf(
            'Project restored: %s chapters, %s scenes, %s characters.',
            $result['chapters_imported'],
            $result['scenes_imported'],
            $result['characters_imported'],
        );
        $this->projectImportFile = null;
        $this->projectPreview = null;
        $this->initializeDefaultSelection();
        $this->activeTab = 'editor';
    }

    public function cancelProjectImport(): void
    {
        $this->projectImportFile = null;
        $this->projectPreview = null;
    }

    public function handleProjectExport(): StreamedResponse
    {
        $this->authorize('view', $this->novel);

        return app(WorkspaceImportExportAction::class)->downloadProjectBackup($this->novel);
    }

    // Phase 4F: Timeline & Chronology Sequencer Methods
    public function selectTimeline(int $timelineId): void
    {
        $this->authorize('view', $this->novel);
        $timeline = app(TimelineQuery::class)->findForSelection($this->novel, $timelineId);

        if (! $timeline) {
            abort(404);
        }

        $this->populateTimelineState($timeline);
    }

    protected function populateTimelineState(Timeline $timeline): void
    {
        $this->selectedTimelineId = $timeline->id;

        $state = app(TimelineQuery::class)->toFormState($timeline);
        $this->editTimelineName = $state['editTimelineName'];
        $this->editTimelineDescription = $state['editTimelineDescription'];
    }

    public function setTimelineScope(string $scope): void
    {
        $this->timelineScope = in_array($scope, ['novel', 'franchise'], strict: true) ? $scope : 'novel';
    }

    public function createTimeline(): void
    {
        $this->authorize('update', $this->novel);

        $this->validate([
            'newTimelineName' => 'required|string|max:255',
            'newTimelineScope' => 'required|in:novel,franchise',
        ]);

        $timeline = app(TimelineMutationAction::class)->create($this->novel, [
            'scope' => $this->newTimelineScope,
            'name' => $this->newTimelineName,
            'description' => $this->newTimelineDescription,
        ]);

        $this->showNewTimelineModal = false;
        $this->newTimelineName = '';
        $this->newTimelineDescription = '';
        $this->selectedTimelineId = $timeline->id;
        $this->saveNotification = "Timeline '{$timeline->name}' created.";
        $this->dispatch('toast', message: "Timeline '{$timeline->name}' created successfully.", type: 'success');
    }

    public function updateTimeline(): void
    {
        $this->authorize('update', $this->novel);

        if (! $this->selectedTimelineId) {
            return;
        }

        $this->validate([
            'editTimelineName' => 'required|string|max:255',
        ]);

        $timeline = app(TimelineMutationAction::class)->update(
            $this->novel,
            (int) $this->selectedTimelineId,
            $this->editTimelineName,
            $this->editTimelineDescription,
        );

        $this->showEditTimelineModal = false;
        $this->saveNotification = "Timeline '{$timeline->name}' updated.";
        $this->dispatch('toast', message: "Timeline '{$timeline->name}' updated successfully.", type: 'success');
    }

    public function deleteTimeline(int $timelineId): void
    {
        $this->authorize('update', $this->novel);
        app(TimelineMutationAction::class)->delete($this->novel, $timelineId);

        if ($this->selectedTimelineId === $timelineId) {
            $this->selectedTimelineId = null;
        }

        $this->saveNotification = 'Timeline deleted.';
        $this->dispatch('toast', message: 'Timeline deleted successfully.', type: 'success');
    }

    public function createTimelineEvent(): void
    {
        $this->authorize('update', $this->novel);

        if (! $this->selectedTimelineId) {
            return;
        }

        $this->validate([
            'newEventTitle' => 'required|string|max:255',
            'newEventDateLabel' => 'nullable|string|max:100',
            'newEventImportance' => 'required|in:major,normal,minor',
            'newEventSceneId' => 'nullable|integer',
            'newEventStorylineId' => 'nullable|integer',
            'newEventSettingId' => 'nullable|integer',
        ]);

        $event = app(TimelineMutationAction::class)->createEvent(
            $this->novel,
            (int) $this->selectedTimelineId,
            [
                'title' => $this->newEventTitle,
                'date_label' => $this->newEventDateLabel,
                'description' => $this->newEventDescription,
                'importance' => $this->newEventImportance,
                'scene_id' => $this->newEventSceneId,
                'storyline_id' => $this->newEventStorylineId,
                'setting_id' => $this->newEventSettingId,
                'character_ids' => $this->newEventCharacterIds,
            ],
        );

        $this->showNewEventModal = false;
        $this->newEventTitle = '';
        $this->newEventDateLabel = '';
        $this->newEventDescription = '';
        $this->newEventImportance = 'normal';
        $this->newEventSceneId = null;
        $this->newEventStorylineId = null;
        $this->newEventSettingId = null;
        $this->newEventCharacterIds = [];
        $this->saveNotification = "Event '{$event->name}' added to chronology.";
        $this->dispatch('toast', message: "Event '{$event->name}' added to chronology successfully.", type: 'success');
    }

    public function attachExistingEvent(): void
    {
        $this->authorize('update', $this->novel);

        if (! $this->selectedTimelineId) {
            return;
        }

        $this->validate([
            'attachEventId' => 'required|integer',
            'attachEventDateLabel' => 'nullable|string|max:100',
        ]);

        $event = app(TimelineMutationAction::class)->attachEvent(
            $this->novel,
            (int) $this->selectedTimelineId,
            (int) $this->attachEventId,
            $this->attachEventDateLabel,
        );

        $this->showAttachEventModal = false;
        $this->attachEventId = null;
        $this->attachEventDateLabel = '';
        $this->saveNotification = "Event '{$event->name}' linked to timeline.";
        $this->dispatch('toast', message: "Event '{$event->name}' linked to timeline successfully.", type: 'success');
    }

    public function deleteTimelineEvent(int $timelineEventId): void
    {
        $this->authorize('update', $this->novel);

        if (! $this->selectedTimelineId) {
            return;
        }
        app(TimelineMutationAction::class)->deleteEvent(
            $this->novel,
            (int) $this->selectedTimelineId,
            $timelineEventId,
        );

        $this->saveNotification = 'Event unlinked from timeline.';
        $this->dispatch('toast', message: 'Event unlinked from timeline successfully.', type: 'success');
    }

    public function moveTimelineEvent(int $timelineEventId, string $direction): void
    {
        $this->authorize('update', $this->novel);

        if (! $this->selectedTimelineId) {
            return;
        }
        app(TimelineMutationAction::class)->moveEvent(
            $this->novel,
            (int) $this->selectedTimelineId,
            $timelineEventId,
            $direction,
        );
        $this->saveNotification = "Event moved {$direction}.";
        $this->dispatch('toast', message: "Event moved {$direction}.", type: 'info');
    }

    public function handleExport(): StreamedResponse
    {
        $this->authorize('view', $this->novel);
        $options = [
            'include_scene_titles' => $this->exportIncludeTitles,
            'include_summary' => $this->exportIncludeSummary,
            'include_numbering' => $this->exportIncludeNumbering,
            'include_title_page' => $this->exportIncludeTitlePage,
            'chapter_ids' => $this->exportScope === 'selected' ? $this->exportChapterIds : null,
        ];

        return app(WorkspaceImportExportAction::class)
            ->downloadManuscript($this->novel, $this->exportFormat, $options);
    }

    public function analyzeManuscriptFrequency(): void
    {
        $this->authorize('view', $this->novel);
        $this->frequencyStats = app(ManuscriptAnalyticsService::class)->analyzeWordFrequency($this->novel);
        $this->showFrequencyModal = true;
    }

    public function render(): View
    {
        return view('livewire.pages.novels.workspace', $this->workspaceViewData());
    }

    /**
     * @return array<string, mixed>
     */
    private function workspaceViewData(): array
    {
        $viewData = app(WorkspaceViewDataBuilder::class)->build($this->novel, [
            'activeTab' => $this->activeTab,
            'filterChapterId' => $this->filterChapterId,
            'filterStatus' => $this->filterStatus,
            'filterStorylineId' => $this->filterStorylineId,
            'outlineSearch' => $this->outlineSearch,
            'matrixSceneSearch' => $this->matrixSceneSearch,
            'selectedCharacterId' => $this->selectedCharacterId,
            'characterSubTab' => $this->characterSubTab,
            'showQuickEditCardModal' => $this->showQuickEditCardModal,
            'characterSignificanceFilter' => $this->characterSignificanceFilter,
            'characterSearch' => $this->characterSearch,
            'traitSearch' => $this->traitSearch,
            'traitCategoryFilter' => $this->traitCategoryFilter,
            'showAttachCharacterModal' => $this->showAttachCharacterModal,
            'worldSearch' => $this->worldSearch,
            'worldMode' => $this->worldMode,
            'worldChartView' => $this->worldChartView,
            'worldChartPillar' => $this->worldChartPillar,
            'selectedWorldElementId' => $this->selectedWorldElementId,
            'showNewSettingModal' => $this->showNewSettingModal,
            'showNewEventModal' => $this->showNewEventModal,
            'showAttachSettingModal' => $this->showAttachSettingModal,
            'selectedSettingId' => $this->selectedSettingId,
            'selectedTimelineId' => $this->selectedTimelineId,
            'timelineScope' => $this->timelineScope,
            'timelineImportanceFilter' => $this->timelineImportanceFilter,
            'timelineSearch' => $this->timelineSearch,
            'timelineSortDirection' => $this->timelineSortDirection,
            'showAttachEventModal' => $this->showAttachEventModal,
            'selectedChapterId' => $this->selectedChapterId,
            'editorContent' => $this->editorContent,
            'premiseOneSentence' => $this->premiseOneSentence,
            'premiseOneParagraph' => $this->premiseOneParagraph,
            'premiseOnePage' => $this->premiseOnePage,
            'fullSynopsis' => $this->fullSynopsis,
        ]);

        $selectedTimelineId = $viewData['_selectedTimelineId'];
        unset($viewData['_selectedTimelineId']);

        if ($selectedTimelineId !== $this->selectedTimelineId) {
            $this->selectedTimelineId = $selectedTimelineId;
        }

        return $viewData;
    }
}
