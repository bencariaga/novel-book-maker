<?php

namespace App\Livewire\Pages\Novels;

use App\Enums\CharacterSignificance;
use App\Enums\CharacterStatus;
use App\Livewire\Pages\Novels\Workspace\Actions\ChapterCreationAction;
use App\Livewire\Pages\Novels\Workspace\Actions\ChapterSceneMutationAction;
use App\Livewire\Pages\Novels\Workspace\Actions\CharacterMutationAction;
use App\Livewire\Pages\Novels\Workspace\Actions\TimelineMutationAction;
use App\Livewire\Pages\Novels\Workspace\Actions\WorldbuildingMutationAction;
use App\Livewire\Pages\Novels\Workspace\Actions\SceneCreationAction;
use App\Livewire\Pages\Novels\Workspace\Actions\SceneUpdateAction;
use App\Livewire\Pages\Novels\Workspace\Queries\ChapterSceneQuery;
use App\Livewire\Pages\Novels\Workspace\Queries\CharacterWorkspaceQuery;
use App\Livewire\Pages\Novels\Workspace\Queries\StorylineMatrixQuery;
use App\Livewire\Pages\Novels\Workspace\Queries\TimelineQuery;
use App\Livewire\Pages\Novels\Workspace\Queries\WorldbuildingQuery;
use App\Models\Chapter;
use App\Models\Character;
use App\Models\Culture;
use App\Models\Event;
use App\Models\Item;
use App\Models\Language;
use App\Models\MagicSystem;
use App\Models\Novel;
use App\Models\Organization;
use App\Models\Religion;
use App\Models\Scene;
use App\Models\Setting;
use App\Models\Species;
use App\Models\Technology;
use App\Models\Timeline;
use App\Services\ExportService;
use App\Services\ImportService;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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
        'infos',
        'premise',
        'characters',
        'storylines',
        'outline',
        'corkboard',
        'editor',
        'world',
        'timeline',
        'export',
        'matrix',
    ];

    public Novel $novel;

    // Active Navigation Tabs: infos, premise, characters, storylines, outline, corkboard,
    // editor, world, timeline, export
    #[Url(as: 'tab', history: true, keep: true)]
    public string $activeTab = 'editor';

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

    public ?int $editorTargetWords = null;

    // General Book Info fields
    public string $novelTitle = '';

    public string $novelSubtitle = '';

    public string $novelSeries = '';

    public ?int $novelVolume = null;

    public string $novelGenre = '';

    public string $novelAuthor = '';

    public int $novelTargetWords = 50000;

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
    public string $worldCategory = 'settings'; // settings, cultures, species, languages, religions,
    // organizations, items, technologies, magic_systems

    public ?int $selectedSettingId = null;

    public string $worldSearch = '';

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

    // Full screen distraction-free mode
    public bool $distractionFree = false;

    // Save state indicator: 'idle', 'saving', 'saved', 'error'
    public string $saveStatus = 'saved';

    public string $saveNotification = '';

    #[Locked]
    public int $editorRevision = 0;

    public function mount(Novel $novel): void
    {
        $this->novel = $novel;
        $this->novel->loadMissing('characters');
        $this->authorize('view', $novel);

        if (!in_array($this->activeTab, self::VALID_TABS, true)) {
            $this->activeTab = 'editor';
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
        $this->novelTargetWords = $this->novel->target_words ?: 50000;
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
        }
    }

    public function setTab(string $tab, ?int $expectedRevision = null): void
    {
        if ($expectedRevision !== null && $expectedRevision !== $this->editorRevision) {
            return;
        }

        if (!in_array($tab, self::VALID_TABS, true)) {
            throw ValidationException::withMessages([
                'activeTab' => 'The selected workspace section is invalid.',
            ]);
        }

        if ($this->selectedSceneId || $this->selectedChapterId) {
            if (!$this->saveEditor(quiet: true, revision: $this->editorRevision)) {
                return;
            }
        }
        if ($this->activeTab === 'premise') {
            $this->autoSavePremise();
        }
        $this->activeTab = $tab;
    }

    public function updatedActiveTab(string $tab): void
    {
        if (!in_array($tab, self::VALID_TABS, true)) {
            $this->activeTab = 'editor';
        }
    }

    public function setPremiseStage(string $stage): void
    {
        $this->autoSavePremise();
        $this->premiseStage = $stage;
    }

    public function toggleDistractionFree(): void
    {
        $this->distractionFree = !$this->distractionFree;
    }

    public function selectChapter(int $chapterId, ?int $expectedRevision = null): void
    {
        if ($expectedRevision !== null && $expectedRevision !== $this->editorRevision) {
            return;
        }

        $revision = $this->editorRevision;
        if ($this->selectedSceneId || $this->selectedChapterId) {
            if (!$this->saveEditor(quiet: true, revision: $revision)) {
                return;
            }
        }

        $chapter = Chapter::where('novel_id', $this->novel->id)->find($chapterId);
        if (!$chapter) {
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
            if (!$this->saveEditor(quiet: true, revision: $revision)) {
                return;
            }
        }

        $scene = Scene::with('storylines')
            ->whereHas('chapter', fn ($q) => $q->where('novel_id', $this->novel->id))
            ->find($sceneId);

        if (!$scene) {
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
            $scene = Scene::whereHas('chapter', fn ($q) => $q->where('novel_id', $this->novel->id))
                ->find($this->selectedSceneId);

            if (!$scene) {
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
                    'editorTargetWords' => 'nullable|integer|min:0',
                ]);
            } catch (Throwable $exception) {
                if (!$exception instanceof ValidationException) {
                    throw $exception;
                }
                $this->saveStatus = 'error';
                $this->saveNotification = 'Fix the highlighted editor fields.';
                throw $exception;
            }

            // Validate relational ownership boundaries
            try {
                $povId = $this->validatePovCharacter();
                $settingId = $this->validateSetting();
                $eventId = $this->validateTimelineEvent();
                $validStorylineIds = $this->validateStorylines();
            } catch (Throwable $exception) {
                if (!$exception instanceof ValidationException) {
                    throw $exception;
                }
                $this->saveStatus = 'error';
                $this->saveNotification = 'Fix the highlighted editor fields.';
                throw $exception;
            }

            $wordCount = $this->calculateWordCount($this->editorContent);

            try {
                app(SceneUpdateAction::class)->update(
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
            $chapter = Chapter::where('novel_id', $this->novel->id)->find($this->selectedChapterId);

            if (!$chapter) {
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
                if (!$exception instanceof ValidationException) {
                    throw $exception;
                }
                $this->saveStatus = 'error';
                $this->saveNotification = 'Fix the highlighted editor fields.';
                throw $exception;
            }

            try {
                DB::transaction(function () use ($chapter) {
                    $freshChapter = Chapter::whereKey($chapter->id)
                        ->where('novel_id', $this->novel->id)
                        ->lockForUpdate()
                        ->first();

                    if (!$freshChapter) {
                        throw ValidationException::withMessages([
                            'editorTitle' => 'The chapter was deleted before it could be saved.',
                        ]);
                    }

                    $freshChapter->update([
                        'title' => $this->editorTitle,
                        'content' => $this->editorContent,
                        'summary' => $this->editorSummary,
                        'notes' => $this->editorNotes,
                        'status' => $this->editorStatus,
                    ]);
                });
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
        if (!$quiet) {
            $this->dispatch('content-saved');
        }

        return true;
    }

    protected function validatePovCharacter(): ?int
    {
        if (!$this->editorPovCharacterId) {
            return null;
        }

        $exists = $this->novel->characters()
            ->whereKey($this->editorPovCharacterId)
            ->exists();

        if (!$exists) {
            throw ValidationException::withMessages([
                'editorPovCharacterId' => 'The selected POV character is not attached to this novel.',
            ]);
        }

        return $this->editorPovCharacterId;
    }

    protected function validateSetting(): ?int
    {
        if (!$this->editorSettingId) {
            return null;
        }

        $exists = $this->novel->settings()
            ->whereKey($this->editorSettingId)
            ->exists();

        if (!$exists) {
            throw ValidationException::withMessages([
                'editorSettingId' => 'The selected setting is not attached to this novel.',
            ]);
        }

        return $this->editorSettingId;
    }

    protected function validateTimelineEvent(): ?int
    {
        if (!$this->editorEventId) {
            return null;
        }

        $exists = Event::where('franchise_id', $this->novel->franchise_id)
            ->whereKey($this->editorEventId)
            ->exists();

        if (!$exists) {
            throw ValidationException::withMessages([
                'editorEventId' => 'The selected timeline event is not in this novel franchise.',
            ]);
        }

        return $this->editorEventId;
    }

    protected function validateStorylines(): array
    {
        if (empty($this->editorStorylineIds)) {
            return [];
        }

        $validIds = $this->novel->storylines()
            ->whereIn('id', $this->editorStorylineIds)
            ->pluck('id')
            ->all();

        if (count(array_unique($this->editorStorylineIds)) !== count($validIds)) {
            throw ValidationException::withMessages([
                'editorStorylineIds' => 'One or more selected storylines are not in this novel.',
            ]);
        }

        return $validIds;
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
            'novelTargetWords' => 'required|integer|min:100',
        ]);

        $this->novel->update([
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

        $this->novel->update([
            'premise_one_sentence' => $this->premiseOneSentence,
            'premise_one_paragraph' => $this->premiseOneParagraph,
            'premise_one_page' => $this->premiseOnePage,
            'full_synopsis' => $this->fullSynopsis,
        ]);

        $this->saveStatus = 'saved';
        $this->saveNotification = 'Premise updated at ' . now()->format('H:i:s');
        if (!$quiet) {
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
            ($this->selectedSceneId || $this->selectedChapterId)
            && !$this->saveEditor(quiet: true, revision: $this->editorRevision)
        ) {
            return;
        }

        $this->validate([
            'newChapterTitle' => 'required|string|max:255',
        ]);

        $chapter = app(ChapterCreationAction::class)
            ->createWithInitialScene($this->novel, $this->newChapterTitle);

        $this->newChapterTitle = '';
        $this->showNewChapterModal = false;
        $this->populateSceneState($chapter['scene']);
    }

    public function editChapter(int $chapterId): void
    {
        $chapter = Chapter::where('novel_id', $this->novel->id)->find($chapterId);
        if (!$chapter) {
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
            if ($this->selectedChapterId === $chapter->id && !$this->selectedSceneId) {
                $this->editorTitle = $chapter->title;
            }
        }

        $this->showEditChapterModal = false;
        $this->editingChapterId = null;
        $this->editingChapterTitle = '';
    }

    public function moveChapter(int $chapterId, string $direction): void
    {
        $this->authorize('update', $this->novel);
        app(ChapterSceneMutationAction::class)->moveChapter($this->novel, $chapterId, $direction);
    }

    public function reorderChapters(array $orderedIds): void
    {
        $this->authorize('update', $this->novel);
        app(ChapterSceneMutationAction::class)->reorderChapters($this->novel, $orderedIds);
    }

    public function createScene(?int $chapterId = null, ?int $expectedRevision = null): void
    {
        $this->authorize('update', $this->novel);

        if ($expectedRevision !== null && $expectedRevision !== $this->editorRevision) {
            return;
        }

        if (
            ($this->selectedSceneId || $this->selectedChapterId)
            && !$this->saveEditor(quiet: true, revision: $this->editorRevision)
        ) {
            return;
        }

        $targetChapterId = $chapterId ?: $this->newSceneChapterId ?: $this->selectedChapterId;
        $chapter = Chapter::where('novel_id', $this->novel->id)->find($targetChapterId);

        if (!$chapter) {
            return;
        }

        $scene = app(SceneCreationAction::class)
            ->create($chapter, $this->newSceneTitle);

        $this->newSceneTitle = '';
        $this->showNewSceneModal = false;
        $this->populateSceneState($scene);
    }

    public function moveScene(int $sceneId, string $direction): void
    {
        $this->authorize('update', $this->novel);
        app(ChapterSceneMutationAction::class)->moveScene($this->novel, $sceneId, $direction);
    }

    public function reorderScenes(int $chapterId, array $orderedIds): void
    {
        $this->authorize('update', $this->novel);
        app(ChapterSceneMutationAction::class)->reorderScenes($this->novel, $chapterId, $orderedIds);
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

    public function openQuickEditCard(int $sceneId): void
    {
        $scene = Scene::whereHas('chapter', fn ($q) => $q->where('novel_id', $this->novel->id))
            ->find($sceneId);

        if (!$scene) {
            return;
        }

        $this->quickEditSceneId = $scene->id;
        $this->quickEditTitle = $scene->title ?? '';
        $this->quickEditSummary = $scene->summary ?? '';
        $this->quickEditStatus = $scene->status ?? 'draft';
        $this->quickEditImportance = $scene->importance ?? 1;
        $this->quickEditChapterId = $scene->chapter_id;
        $this->showQuickEditCardModal = true;
    }

    public function saveQuickEditCard(): void
    {
        $this->authorize('update', $this->novel);

        $this->validate([
            'quickEditTitle' => 'required|string|max:255',
            'quickEditStatus' => 'required|in:idea,outline,draft,revised,finished',
            'quickEditImportance' => 'required|integer|between:1,5',
            'quickEditChapterId' => 'required|integer',
        ]);

        $result = app(ChapterSceneMutationAction::class)->saveQuickEdit(
            $this->novel,
            (int) $this->quickEditSceneId,
            $this->quickEditChapterId,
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
        $this->saveNotification = 'Card updated';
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
            $nextScene = Scene::where('chapter_id', $chapterId)
                ->orderBy('sort_order')
                ->first();

            if ($nextScene) {
                $this->populateSceneState($nextScene);
            } else {
                $chapter = Chapter::where('novel_id', $this->novel->id)->find($chapterId);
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
        app(ChapterSceneMutationAction::class)->deleteChapter($this->novel, $chapterId);
        $this->initializeDefaultSelection();
    }

    public function createStoryline(): void
    {
        $this->authorize('update', $this->novel);

        $this->validate([
            'newStorylineTitle' => 'required|string|max:255',
            'newStorylineColor' => 'required|string|max:30',
        ]);

        $maxOrder = (int) ($this->novel->storylines()->max('sort_order') ?? 0);
        $this->novel->storylines()->create([
            'title' => $this->newStorylineTitle,
            'color' => $this->newStorylineColor,
            'description' => $this->newStorylineDescription,
            'sort_order' => $maxOrder + 1,
        ]);

        $this->newStorylineTitle = '';
        $this->newStorylineDescription = '';
        $this->showNewStorylineModal = false;
    }

    public function editStoryline(int $storylineId): void
    {
        $this->authorize('update', $this->novel);

        $storyline = $this->novel->storylines()->findOrFail($storylineId);
        $this->editingStorylineId = $storyline->id;
        $this->editStorylineTitle = $storyline->title;
        $this->editStorylineColor = $storyline->color ?: '#0d9488';
        $this->editStorylineDescription = $storyline->description ?: '';
        $this->showEditStorylineModal = true;
    }

    public function updateStoryline(): void
    {
        $this->authorize('update', $this->novel);

        $this->validate([
            'editStorylineTitle' => 'required|string|max:255',
            'editStorylineColor' => 'required|string|max:30',
        ]);

        if (!$this->editingStorylineId) {
            return;
        }

        $storyline = $this->novel->storylines()->findOrFail($this->editingStorylineId);
        $storyline->update([
            'title' => $this->editStorylineTitle,
            'color' => $this->editStorylineColor,
            'description' => $this->editStorylineDescription,
        ]);

        $this->showEditStorylineModal = false;
        $this->editingStorylineId = null;
    }

    public function deleteStoryline(int $storylineId): void
    {
        $this->authorize('update', $this->novel);

        $storyline = $this->novel->storylines()->findOrFail($storylineId);
        $storyline->delete();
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

        $this->newCharacterName = '';
        $this->newCharacterSummary = '';
        $this->showNewCharacterModal = false;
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
        $this->selectCharacter($character->id);
    }

    public function selectCharacter(int $characterId): void
    {
        $this->authorize('view', $this->novel);

        $character = $this->novel->characters()->with(['profile', 'personality'])->findOrFail($characterId);
        $this->selectedCharacterId = $character->id;

        $this->charEditName = $character->name ?? '';
        $this->charEditFullName = $character->full_name ?? '';
        $this->charEditAlias = $character->alias ?? '';
        $this->charEditStatus = $character->status instanceof CharacterStatus
            ? $character->status->value
            : ($character->status ?: 'active');
        $pivotSignificance = $character->pivot->getAttribute('significance');
        $this->charEditRole = $character->pivot->getAttribute('role') ?: 'Cast Member';
        $this->charEditSignificance = $pivotSignificance instanceof CharacterSignificance
            ? $pivotSignificance->value
            : ($pivotSignificance ?: 'Main');
        $this->charEditSummary = $character->summary ?? '';

        $this->charEditBio = $character->profile->bio ?? '';
        $this->charEditAge = $character->profile->age ?? '';
        $this->charEditGender = $character->profile->gender ?? '';

        $this->charPersonalityOverview = $character->personality->overview ?? '';
        $this->charPersonalityTemperament = $character->personality->temperament ?? '';
        $this->charPersonalityMannerisms = $character->personality->mannerisms ?? '';
    }

    public function setCharacterSubTab(string $subTab): void
    {
        $this->characterSubTab = in_array(
            $subTab,
            ['identity', 'personality', 'motivations', 'arcs', 'relationships', 'appearances'],
        )
            ? $subTab
            : 'identity';
    }

    public function saveCharacterIdentity(): void
    {
        $this->authorize('update', $this->novel);

        if (!$this->selectedCharacterId) {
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

        if (!$this->selectedCharacterId) {
            return;
        }

        $character = app(CharacterMutationAction::class)->savePersonality(
            $this->novel,
            (int) $this->selectedCharacterId,
            [
                'overview' => $this->charPersonalityOverview,
                'temperament' => $this->charPersonalityTemperament,
                'mannerisms' => $this->charPersonalityMannerisms,
            ],
        );

        $this->saveNotification = "Personality notes saved for '{$character->name}'.";
    }

    public function addCharacterMotivation(): void
    {
        $this->authorize('update', $this->novel);

        if (!$this->selectedCharacterId) {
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

        if (!$this->selectedCharacterId) {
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

        if (!$this->selectedCharacterId) {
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

        if (!$this->selectedCharacterId) {
            return;
        }
        app(CharacterMutationAction::class)->deleteArc(
            $this->novel,
            (int) $this->selectedCharacterId,
            $arcId,
        );
    }

    public function addCharacterRelationship(): void
    {
        $this->authorize('update', $this->novel);

        if (!$this->selectedCharacterId) {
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

        if (!$this->selectedCharacterId) {
            return;
        }
        app(CharacterMutationAction::class)->deleteRelationship(
            $this->novel,
            (int) $this->selectedCharacterId,
            $relId,
        );
    }

    public function detachCharacter(int $characterId): void
    {
        $this->authorize('update', $this->novel);
        app(CharacterMutationAction::class)->detach($this->novel, $characterId);

        if ($this->selectedCharacterId === $characterId) {
            $this->selectedCharacterId = null;
        }
    }

    // Phase 4E: Worldbuilding & Setting Manager Methods
    public function setWorldCategory(string $category): void
    {
        $validCategories = [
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
        $this->worldCategory = in_array($category, $validCategories) ? $category : 'settings';
    }

    public function selectSetting(int $settingId): void
    {
        $this->authorize('view', $this->novel);
        $setting = Setting::where('franchise_id', $this->novel->franchise_id)->findOrFail($settingId);
        $this->selectedSettingId = $setting->id;

        $this->settingName = $setting->name ?? '';
        $this->settingType = is_object($setting->setting_type)
            ? $setting->setting_type->value
            : ($setting->setting_type ?? 'City');
        $this->settingParentId = $setting->parent_id;
        $this->settingSummary = $setting->summary ?? '';
        $this->settingDescription = $setting->description ?? '';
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
    }

    public function updateSetting(): void
    {
        $this->authorize('update', $this->novel);

        if (!$this->selectedSettingId) {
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
    }

    public function deleteSetting(int $settingId): void
    {
        $this->authorize('update', $this->novel);
        app(WorldbuildingMutationAction::class)->deleteSetting($this->novel, $settingId);

        if ($this->selectedSettingId === $settingId) {
            $this->selectedSettingId = null;
        }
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
        $this->selectSetting($setting->id);
    }

    public function detachSetting(int $settingId): void
    {
        $this->authorize('update', $this->novel);
        app(WorldbuildingMutationAction::class)->detachSetting($this->novel, $settingId);

        if ($this->selectedSettingId === $settingId) {
            $this->selectedSettingId = null;
        }
    }

    public function addSettingAttribute(): void
    {
        $this->authorize('update', $this->novel);

        if (!$this->selectedSettingId) {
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

        if (!$this->selectedSettingId) {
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
    }

    public function deleteWorldEntity(string $category, int $id): void
    {
        $this->authorize('update', $this->novel);
        app(WorldbuildingMutationAction::class)->deleteWorldEntity($this->novel, $category, $id);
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

        $content = file_get_contents($this->importFile->getRealPath());
        $filename = $this->importFile->getClientOriginalName();

        $service = app(ImportService::class);
        $this->manuscriptPreview = $service->previewContent($content, $filename);
    }

    public function commitManuscriptImport(): void
    {
        $this->authorize('update', $this->novel);

        if (!$this->importFile) {
            return;
        }

        $content = file_get_contents($this->importFile->getRealPath());
        $service = app(ImportService::class);
        $result = $service->importContent($this->novel, $content, [
            'mode' => $this->importMode,
        ]);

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

        $content = file_get_contents($this->projectImportFile->getRealPath());
        $service = app(ImportService::class);
        $validation = $service->validateProjectJson($content);

        if (!$validation['valid']) {
            $this->addError('projectImportFile', $validation['error']);
            $this->projectPreview = null;

            return;
        }

        $this->projectPreview = $validation;
    }

    public function commitProjectImport(): void
    {
        $this->authorize('update', $this->novel);

        if (!$this->projectPreview || empty($this->projectPreview['data'])) {
            return;
        }

        $service = app(ImportService::class);
        $result = $service->importProject($this->novel, $this->projectPreview['data'], [
            'mode' => $this->projectImportMode,
        ]);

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

        $service = app(ExportService::class);
        $safeTitle = Str::slug($this->novel->title ?: 'project');

        return response()->streamDownload(
            fn () => print ($service->exportProjectJson($this->novel)),
            "{$safeTitle}-project-backup.json",
            ['Content-Type' => 'application/json'],
        );
    }

    // Phase 4F: Timeline & Chronology Sequencer Methods
    public function selectTimeline(int $timelineId): void
    {
        $this->authorize('view', $this->novel);
        $timeline = Timeline::where('franchise_id', $this->novel->franchise_id)->findOrFail($timelineId);
        $this->selectedTimelineId = $timeline->id;
        $this->editTimelineName = $timeline->name;
        $this->editTimelineDescription = $timeline->description ?? '';
    }

    public function setTimelineScope(string $scope): void
    {
        $this->timelineScope = in_array($scope, ['novel', 'franchise']) ? $scope : 'novel';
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
    }

    public function updateTimeline(): void
    {
        $this->authorize('update', $this->novel);

        if (!$this->selectedTimelineId) {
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
    }

    public function deleteTimeline(int $timelineId): void
    {
        $this->authorize('update', $this->novel);
        app(TimelineMutationAction::class)->delete($this->novel, $timelineId);

        if ($this->selectedTimelineId === $timelineId) {
            $this->selectedTimelineId = null;
        }

        $this->saveNotification = 'Timeline deleted.';
    }

    public function createTimelineEvent(): void
    {
        $this->authorize('update', $this->novel);

        if (!$this->selectedTimelineId) {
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
    }

    public function attachExistingEvent(): void
    {
        $this->authorize('update', $this->novel);

        if (!$this->selectedTimelineId) {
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
    }

    public function deleteTimelineEvent(int $timelineEventId): void
    {
        $this->authorize('update', $this->novel);

        if (!$this->selectedTimelineId) {
            return;
        }
        app(TimelineMutationAction::class)->deleteEvent(
            $this->novel,
            (int) $this->selectedTimelineId,
            $timelineEventId,
        );

        $this->saveNotification = 'Event unlinked from timeline.';
    }

    public function moveTimelineEvent(int $timelineEventId, string $direction): void
    {
        $this->authorize('update', $this->novel);

        if (!$this->selectedTimelineId) {
            return;
        }
        app(TimelineMutationAction::class)->moveEvent(
            $this->novel,
            (int) $this->selectedTimelineId,
            $timelineEventId,
            $direction,
        );
    }

    public function handleExport(): StreamedResponse
    {
        $this->authorize('view', $this->novel);

        $service = app(ExportService::class);
        $options = [
            'include_scene_titles' => $this->exportIncludeTitles,
            'include_summary' => $this->exportIncludeSummary,
            'include_numbering' => $this->exportIncludeNumbering,
            'include_title_page' => $this->exportIncludeTitlePage,
            'chapter_ids' => $this->exportScope === 'selected' ? $this->exportChapterIds : null,
        ];

        $safeTitle = Str::slug($this->novel->title ?: 'manuscript');

        return match ($this->exportFormat) {
            'html' => response()->streamDownload(
                fn () => print ($service->exportHtml($this->novel, $options)),
                "{$safeTitle}.html",
                ['Content-Type' => 'text/html'],
            ),
            'txt' => response()->streamDownload(
                fn () => print ($service->exportPlainText($this->novel, $options)),
                "{$safeTitle}.txt",
                ['Content-Type' => 'text/plain'],
            ),
            'docx' => response()->streamDownload(
                fn () => print ($service->exportDocx($this->novel, $options)),
                "{$safeTitle}.doc",
                ['Content-Type' => 'application/msword'],
            ),
            default => response()->streamDownload(
                fn () => print ($service->exportMarkdown($this->novel, $options)),
                "{$safeTitle}.md",
                ['Content-Type' => 'text/markdown'],
            ),
        };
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
        $this->novel->loadMissing('characters');

        $chapterSceneQuery = app(ChapterSceneQuery::class);

        $chapters = $chapterSceneQuery->chaptersForWorkspace(
            $this->novel,
            $this->activeTab,
            $this->filterChapterId,
            $this->filterStatus,
            $this->filterStorylineId,
            $this->outlineSearch,
            $this->selectedCharacterId,
        );

        $allChapters = $chapterSceneQuery->chapterOptionsForWorkspace(
            $this->novel,
            $this->activeTab,
            $this->showQuickEditCardModal,
        );

        $wordCountChapters = $this->novel->chapters()
            ->select(['id', 'content'])
            ->with(['scenes' => fn ($query) => $query->select(['id', 'chapter_id', 'content', 'word_count'])])
            ->get();
        $selectedChapter = $this->selectedChapterId
            ? $wordCountChapters->firstWhere('id', $this->selectedChapterId)
            : null;

        $characterData = app(CharacterWorkspaceQuery::class)->forWorkspace(
            $this->novel,
            $this->activeTab,
            $this->characterSignificanceFilter,
            $this->characterSearch,
            $this->selectedCharacterId,
            $this->showAttachCharacterModal,
        );
        $characters = $characterData['characters'];
        $selectedCharacter = $characterData['selectedCharacter'];
        $characterPovSceneCounts = $characterData['characterPovSceneCounts'];
        $characterPovScenes = $characterData['characterPovScenes'];

        $eventSceneChapters = $this->activeTab === 'timeline' && $this->showNewEventModal
            ? $this->novel->chapters()
                ->with(['scenes' => fn ($query) => $query->orderBy('sort_order')])
                ->orderBy('sort_order')
                ->get(['id', 'title', 'sort_order'])
            : collect();

        $franchiseCharacters = $characterData['franchiseCharacters'];

        $storylineData = app(StorylineMatrixQuery::class)->forWorkspace(
            $this->novel,
            $this->activeTab,
            $this->showNewEventModal,
            $characters,
        );
        $storylines = $storylineData['storylines'];
        $matrixData = $storylineData['matrixData'];

        $franchiseId = $this->novel->franchise_id;
        $worldbuildingData = app(WorldbuildingQuery::class)->forWorkspace(
            $this->novel,
            $this->activeTab,
            $this->showNewSettingModal,
            $this->showNewEventModal,
            $this->showAttachSettingModal,
            $this->worldSearch,
            $this->selectedSettingId,
        );
        $settings = $worldbuildingData['settings'];
        $franchiseSettings = $worldbuildingData['franchiseSettings'];
        $selectedSetting = $worldbuildingData['selectedSetting'];
        $scenesGroupedBySetting = $worldbuildingData['scenesGroupedBySetting'];
        $cultures = $worldbuildingData['cultures'];
        $species = $worldbuildingData['species'];
        $languages = $worldbuildingData['languages'];
        $religions = $worldbuildingData['religions'];
        $organizations = $worldbuildingData['organizations'];
        $items = $worldbuildingData['items'];
        $technologies = $worldbuildingData['technologies'];
        $magicSystems = $worldbuildingData['magicSystems'];
        $worldCounts = $worldbuildingData['worldCounts'];

        $timelineData = app(TimelineQuery::class)->forWorkspace(
            $this->novel,
            $this->activeTab,
            $this->selectedTimelineId,
            $this->timelineScope,
            $this->timelineImportanceFilter,
            $this->timelineSearch,
            $this->timelineSortDirection,
        );
        $timelines = $timelineData['timelines'];
        $selectedTimelineId = $timelineData['selectedTimelineId'];
        $selectedTimeline = $timelineData['selectedTimeline'];
        $timelineEvents = $timelineData['timelineEvents'];

        if ($selectedTimelineId !== $this->selectedTimelineId) {
            $this->selectedTimelineId = $selectedTimelineId;
        }

        $franchiseEvents = in_array($this->activeTab, ['editor', 'timeline'], true) || $this->showAttachEventModal
            ? Event::where('franchise_id', $franchiseId)->orderBy('name')->get()
            : collect();

        $totalWords = $wordCountChapters->sum(function ($chapter) {
            $chapterDirectWords = $this->calculateWordCount($chapter->content ?? '');
            $scenesWords = $chapter->scenes->sum(
                fn ($scene) => $scene->word_count
                    ?: $this->calculateWordCount($scene->content ?? ''),
            );

            return $chapterDirectWords + $scenesWords;
        });

        $progressPercent = $this->novel->target_words > 0
            ? min(100, round(($totalWords / $this->novel->target_words) * 100))
            : 0;

        $currentSceneWordCount = $this->calculateWordCount($this->editorContent);
        $currentSceneCharCount = $this->calculateCharacterCount($this->editorContent);

        // Word counts for premise stages
        $p1 = $this->calculateWordCount($this->premiseOneSentence);
        $p2 = $this->calculateWordCount($this->premiseOneParagraph);
        $p3 = $this->calculateWordCount($this->premiseOnePage);
        $p4 = $this->calculateWordCount($this->fullSynopsis);

        $premiseWords = [
            '1' => $p1,
            '2' => $p2,
            '3' => $p3,
            '4' => $p4,
            'sentence' => $p1,
            'paragraph' => $p2,
            'page' => $p3,
            'synopsis' => $p4,
            'total' => $p1 + $p2 + $p3 + $p4,
        ];

        return [
            'chapters' => $chapters,
            'selectedChapter' => $selectedChapter,
            'allChapters' => $allChapters,
            'characters' => $characters,
            'selectedCharacter' => $selectedCharacter,
            'characterPovSceneCounts' => $characterPovSceneCounts,
            'characterPovScenes' => $characterPovScenes,
            'eventSceneChapters' => $eventSceneChapters,
            'franchiseCharacters' => $franchiseCharacters,
            'settings' => $settings,
            'franchiseSettings' => $franchiseSettings,
            'selectedSetting' => $selectedSetting,
            'scenesGroupedBySetting' => $scenesGroupedBySetting,
            'cultures' => $cultures,
            'species' => $species,
            'languages' => $languages,
            'religions' => $religions,
            'organizations' => $organizations,
            'items' => $items,
            'technologies' => $technologies,
            'magicSystems' => $magicSystems,
            'worldCounts' => $worldCounts,
            'timelines' => $timelines,
            'selectedTimeline' => $selectedTimeline,
            'timelineEvents' => $timelineEvents,
            'franchiseEvents' => $franchiseEvents,
            'storylines' => $storylines,
            'matrixData' => $matrixData,
            'totalWords' => $totalWords,
            'progressPercent' => $progressPercent,
            'currentSceneWordCount' => $currentSceneWordCount,
            'currentSceneCharCount' => $currentSceneCharCount,
            'premiseWords' => $premiseWords,
        ];
    }
}
