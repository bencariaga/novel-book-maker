<?php

namespace App\Livewire\Pages\Novels;

use App\Models\Chapter;
use App\Models\Character;
use App\Models\Novel;
use App\Models\Scene;
use App\Models\Storyline;
use App\Services\ExportService;
use App\Services\ImportService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('layouts.app')]
class Workspace extends Component
{
    use AuthorizesRequests;
    use WithFileUploads;

    public Novel $novel;

    // Active Navigation Tab: infos, premise, characters, storylines, outline, corkboard, editor, world, timeline, export
    #[Url(as: 'tab')]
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

    public string $newCharacterSummary = '';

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

    // Import file property
    public $importFile = null;

    // Export options
    public string $exportFormat = 'markdown';

    public bool $exportIncludeTitles = true;

    public bool $exportIncludeSummary = true;

    // Full screen distraction-free mode
    public bool $distractionFree = false;

    // Save state indicator: 'idle', 'saving', 'saved', 'error'
    public string $saveStatus = 'saved';

    public string $saveNotification = '';

    public function mount(Novel $novel): void
    {
        $this->novel = $novel;
        $this->authorize('view', $novel);

        $this->loadNovelInfo();
        $this->initializeDefaultSelection();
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

    public function setTab(string $tab): void
    {
        // Flush any active changes before switching tab
        if ($this->selectedSceneId || $this->selectedChapterId) {
            $this->saveEditor(quiet: true);
        }
        if ($this->activeTab === 'premise') {
            $this->autoSavePremise();
        }
        $this->activeTab = $tab;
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

    public function selectChapter(int $chapterId): void
    {
        // Flush active editor state if any
        if ($this->selectedSceneId || $this->selectedChapterId) {
            $this->saveEditor(quiet: true);
        }

        $chapter = Chapter::where('novel_id', $this->novel->id)->find($chapterId);
        if (!$chapter) {
            return;
        }

        $this->populateChapterState($chapter);
    }

    protected function populateChapterState(Chapter $chapter): void
    {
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
        $this->editorStorylineIds = [];
        $this->editorTargetWords = null;
        $this->saveStatus = 'saved';
    }

    public function selectScene(int $sceneId): void
    {
        // Flush active editor state before changing selection to prevent losing work
        if ($this->selectedSceneId || $this->selectedChapterId) {
            $this->saveEditor(quiet: true);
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
        $this->editorStorylineIds = $scene->storylines->pluck('id')->all();
        $this->editorTargetWords = $scene->target_words;
        $this->saveStatus = 'saved';
    }

    public function autoSaveEditor(): void
    {
        $this->saveEditor(quiet: true);
    }

    public function saveEditor(bool $quiet = false): void
    {
        $this->authorize('update', $this->novel);
        $this->saveStatus = 'saving';

        if ($this->selectedSceneId) {
            $scene = Scene::whereHas('chapter', fn ($q) => $q->where('novel_id', $this->novel->id))
                ->find($this->selectedSceneId);

            if (!$scene) {
                $this->saveStatus = 'error';

                return;
            }

            // Validate scene properties
            $this->validate([
                'editorTitle' => 'required|string|max:255',
                'editorStatus' => 'required|in:idea,outline,draft,revised,finished',
                'editorImportance' => 'required|integer|between:1,5',
                'editorPovCharacterId' => 'nullable|integer',
                'editorSettingId' => 'nullable|integer',
                'editorStorylineIds' => 'nullable|array',
                'editorTargetWords' => 'nullable|integer|min:0',
            ]);

            // Validate relational ownership boundaries
            $povId = null;
            if ($this->editorPovCharacterId) {
                $validPov = $this->novel->characters()->where('characters.id', $this->editorPovCharacterId)->exists();
                if ($validPov) {
                    $povId = $this->editorPovCharacterId;
                }
            }

            $settingId = null;
            if ($this->editorSettingId) {
                $validSetting = $this->novel->settings()->where('settings.id', $this->editorSettingId)->exists();
                if ($validSetting) {
                    $settingId = $this->editorSettingId;
                }
            }

            $validStorylineIds = [];
            if (!empty($this->editorStorylineIds)) {
                $validStorylineIds = $this->novel->storylines()
                    ->whereIn('id', $this->editorStorylineIds)
                    ->pluck('id')
                    ->all();
            }

            $wordCount = $this->calculateWordCount($this->editorContent);

            DB::transaction(function () use ($scene, $wordCount, $povId, $settingId, $validStorylineIds) {
                $scene->update([
                    'title' => $this->editorTitle,
                    'content' => $this->editorContent,
                    'summary' => $this->editorSummary,
                    'notes' => $this->editorNotes,
                    'status' => $this->editorStatus,
                    'importance' => $this->editorImportance,
                    'pov_character_id' => $povId,
                    'setting_id' => $settingId,
                    'target_words' => $this->editorTargetWords ?: null,
                    'word_count' => $wordCount,
                ]);

                $scene->storylines()->sync($validStorylineIds);
            });
        } elseif ($this->selectedChapterId) {
            $chapter = Chapter::where('novel_id', $this->novel->id)->find($this->selectedChapterId);

            if (!$chapter) {
                $this->saveStatus = 'error';

                return;
            }

            $this->validate([
                'editorTitle' => 'required|string|max:255',
                'editorStatus' => 'required|in:idea,outline,draft,revised,finished',
            ]);

            $chapter->update([
                'title' => $this->editorTitle,
                'content' => $this->editorContent,
                'summary' => $this->editorSummary,
                'notes' => $this->editorNotes,
                'status' => $this->editorStatus,
            ]);
        }

        $this->saveStatus = 'saved';
        $this->saveNotification = 'Saved at ' . now()->format('H:i:s');
        if (!$quiet) {
            $this->dispatch('content-saved');
        }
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

    public function createChapter(): void
    {
        $this->authorize('update', $this->novel);

        $this->validate([
            'newChapterTitle' => 'required|string|max:255',
        ]);

        $chapter = DB::transaction(function () {
            $maxOrder = (int) ($this->novel->chapters()->whereNull('parent_id')->max('sort_order') ?? 0);
            $slug = Str::slug($this->newChapterTitle) . '-' . uniqid();

            $created = Chapter::create([
                'novel_id' => $this->novel->id,
                'title' => $this->newChapterTitle,
                'slug' => $slug,
                'sort_order' => $maxOrder + 1,
                'status' => 'draft',
            ]);

            // Auto-create initial scene for immediate writing
            $scene = Scene::create([
                'chapter_id' => $created->id,
                'title' => 'Scene 1',
                'sort_order' => 1,
                'status' => 'idea',
                'word_count' => 0,
            ]);

            return ['chapter' => $created, 'scene' => $scene];
        });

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

        $chapter = Chapter::where('novel_id', $this->novel->id)->find($this->editingChapterId);
        if ($chapter) {
            $chapter->update([
                'title' => $this->editingChapterTitle,
            ]);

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

        $chapters = $this->novel->chapters()->whereNull('parent_id')->orderBy('sort_order')->get();
        $index = $chapters->search(fn ($c) => $c->id === $chapterId);

        if ($index === false) {
            return;
        }

        $chapter = $chapters[$index];

        if ($direction === 'up' && $index > 0) {
            $prevChapter = $chapters[$index - 1];
            $currentOrder = $chapter->sort_order;
            $prevOrder = $prevChapter->sort_order;

            DB::transaction(function () use ($chapter, $prevChapter, $currentOrder, $prevOrder) {
                $chapter->update(['sort_order' => $prevOrder]);
                $prevChapter->update(['sort_order' => $currentOrder]);
            });
        } elseif ($direction === 'down' && $index < $chapters->count() - 1) {
            $nextChapter = $chapters[$index + 1];
            $currentOrder = $chapter->sort_order;
            $nextOrder = $nextChapter->sort_order;

            DB::transaction(function () use ($chapter, $nextChapter, $currentOrder, $nextOrder) {
                $chapter->update(['sort_order' => $nextOrder]);
                $nextChapter->update(['sort_order' => $currentOrder]);
            });
        }
    }

    public function reorderChapters(array $orderedIds): void
    {
        $this->authorize('update', $this->novel);

        $chapters = $this->novel->chapters()->whereNull('parent_id')->get()->keyBy('id');

        DB::transaction(function () use ($orderedIds, $chapters) {
            foreach ($orderedIds as $index => $id) {
                if (isset($chapters[$id])) {
                    $chapters[$id]->update(['sort_order' => $index + 1]);
                }
            }
        });
    }

    public function createScene(?int $chapterId = null): void
    {
        $this->authorize('update', $this->novel);

        $targetChapterId = $chapterId ?: $this->newSceneChapterId ?: $this->selectedChapterId;
        $chapter = Chapter::where('novel_id', $this->novel->id)->find($targetChapterId);

        if (!$chapter) {
            return;
        }

        $scene = DB::transaction(function () use ($chapter) {
            $maxOrder = (int) ($chapter->scenes()->max('sort_order') ?? 0);
            $title = trim($this->newSceneTitle) ?: 'Scene ' . ($maxOrder + 1);

            return Scene::create([
                'chapter_id' => $chapter->id,
                'title' => $title,
                'sort_order' => $maxOrder + 1,
                'status' => 'idea',
                'word_count' => 0,
            ]);
        });

        $this->newSceneTitle = '';
        $this->showNewSceneModal = false;
        $this->populateSceneState($scene);
    }

    public function moveScene(int $sceneId, string $direction): void
    {
        $this->authorize('update', $this->novel);

        $scene = Scene::whereHas('chapter', fn ($q) => $q->where('novel_id', $this->novel->id))
            ->find($sceneId);

        if (!$scene) {
            return;
        }

        $chapter = $scene->chapter;
        $scenes = $chapter->scenes()->orderBy('sort_order')->get();
        $index = $scenes->search(fn ($s) => $s->id === $scene->id);

        if ($index === false) {
            return;
        }

        if ($direction === 'up' && $index > 0) {
            $prevScene = $scenes[$index - 1];
            $currentOrder = $scene->sort_order;
            $prevOrder = $prevScene->sort_order;

            DB::transaction(function () use ($scene, $prevScene, $currentOrder, $prevOrder) {
                $scene->update(['sort_order' => $prevOrder]);
                $prevScene->update(['sort_order' => $currentOrder]);
            });
        } elseif ($direction === 'down' && $index < $scenes->count() - 1) {
            $nextScene = $scenes[$index + 1];
            $currentOrder = $scene->sort_order;
            $nextOrder = $nextScene->sort_order;

            DB::transaction(function () use ($scene, $nextScene, $currentOrder, $nextOrder) {
                $scene->update(['sort_order' => $nextOrder]);
                $nextScene->update(['sort_order' => $currentOrder]);
            });
        }
    }

    public function reorderScenes(int $chapterId, array $orderedIds): void
    {
        $this->authorize('update', $this->novel);

        $chapter = Chapter::where('novel_id', $this->novel->id)->find($chapterId);
        if (!$chapter) {
            return;
        }

        $scenes = $chapter->scenes()->get()->keyBy('id');

        DB::transaction(function () use ($orderedIds, $scenes) {
            foreach ($orderedIds as $index => $id) {
                if (isset($scenes[$id])) {
                    $scenes[$id]->update(['sort_order' => $index + 1]);
                }
            }
        });
    }

    public function moveSceneToChapter(int $sceneId, int $newChapterId, ?int $targetOrder = null): void
    {
        $this->authorize('update', $this->novel);

        $scene = Scene::whereHas('chapter', fn ($q) => $q->where('novel_id', $this->novel->id))
            ->find($sceneId);

        $targetChapter = Chapter::where('novel_id', $this->novel->id)->find($newChapterId);

        if (!$scene || !$targetChapter) {
            return;
        }

        DB::transaction(function () use ($scene, $targetChapter, $targetOrder) {
            $maxOrder = (int) ($targetChapter->scenes()->max('sort_order') ?? 0);
            $newSortOrder = $targetOrder !== null ? $targetOrder : $maxOrder + 1;

            $scene->update([
                'chapter_id' => $targetChapter->id,
                'sort_order' => $newSortOrder,
            ]);

            // Normalize old chapter scene orders
            $oldScenes = Scene::where('chapter_id', $scene->getOriginal('chapter_id'))
                ->orderBy('sort_order')
                ->get();
            foreach ($oldScenes as $idx => $s) {
                $s->update(['sort_order' => $idx + 1]);
            }
        });

        // If the moved scene was currently selected, ensure chapter_id updates in component
        if ($this->selectedSceneId === $scene->id) {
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

        $scene = Scene::whereHas('chapter', fn ($q) => $q->where('novel_id', $this->novel->id))
            ->find($this->quickEditSceneId);

        $destinationChapter = Chapter::where('novel_id', $this->novel->id)
            ->find($this->quickEditChapterId);

        if (!$scene || !$destinationChapter) {
            return;
        }

        DB::transaction(function () use ($scene, $destinationChapter) {
            $scene->update([
                'title' => $this->quickEditTitle,
                'summary' => $this->quickEditSummary,
                'status' => $this->quickEditStatus,
                'importance' => $this->quickEditImportance,
                'chapter_id' => $destinationChapter->id,
            ]);
        });

        // Sync with active editor properties if this scene is currently active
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

        $scene = Scene::whereHas('chapter', fn ($q) => $q->where('novel_id', $this->novel->id))
            ->find($sceneId);

        if (!$scene) {
            return;
        }

        DB::transaction(function () use ($scene) {
            $scene->storylines()->detach();
            $scene->delete();
        });

        $this->initializeDefaultSelection();
    }

    public function deleteSelectedChapter(int $chapterId): void
    {
        $this->authorize('update', $this->novel);

        $chapter = Chapter::where('novel_id', $this->novel->id)->find($chapterId);
        if (!$chapter) {
            return;
        }

        DB::transaction(function () use ($chapter) {
            foreach ($chapter->scenes as $scene) {
                $scene->storylines()->detach();
                $scene->delete();
            }
            $chapter->delete();
        });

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

    public function createCharacter(): void
    {
        $this->authorize('update', $this->novel);

        $this->validate([
            'newCharacterName' => 'required|string|max:255',
            'newCharacterRole' => 'required|string|max:100',
        ]);

        $character = Character::create([
            'franchise_id' => $this->novel->franchise_id,
            'name' => $this->newCharacterName,
            'summary' => $this->newCharacterSummary,
            'status' => 'active',
        ]);

        $this->novel->characters()->syncWithoutDetaching([
            $character->id => [
                'role' => $this->newCharacterRole,
                'description' => $this->newCharacterSummary,
            ],
        ]);

        $this->newCharacterName = '';
        $this->newCharacterSummary = '';
        $this->showNewCharacterModal = false;
    }

    public function handleImport(): void
    {
        $this->authorize('update', $this->novel);

        $this->validate([
            'importFile' => 'required|file|max:10240', // 10MB
        ]);

        $content = file_get_contents($this->importFile->getRealPath());
        $service = app(ImportService::class);
        $result = $service->importContent($this->novel, $content);

        $this->saveNotification = "Imported {$result['chapters_created']} chapters and {$result['scenes_created']} scenes.";
        $this->importFile = null;
        $this->initializeDefaultSelection();
        $this->activeTab = 'editor';
    }

    public function handleExport(): StreamedResponse
    {
        $this->authorize('view', $this->novel);

        $service = app(ExportService::class);
        $options = [
            'include_scene_titles' => $this->exportIncludeTitles,
            'include_summary' => $this->exportIncludeSummary,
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

    public function render()
    {
        // Chapters query with hierarchical ordering
        $chaptersQuery = $this->novel->chapters()
            ->whereNull('parent_id')
            ->orderBy('sort_order');

        // Apply chapter filter if set
        if ($this->filterChapterId) {
            $chaptersQuery->where('id', $this->filterChapterId);
        }

        $chapters = $chaptersQuery->with([
            'scenes' => function ($q) {
                // Apply status filter
                if ($this->filterStatus && $this->filterStatus !== 'all') {
                    $q->where('status', $this->filterStatus);
                }

                // Apply storyline filter
                if ($this->filterStorylineId) {
                    $q->whereHas('storylines', fn ($sq) => $sq->where('storylines.id', $this->filterStorylineId));
                }

                // Apply search query
                if (!empty($this->outlineSearch)) {
                    $term = '%' . trim($this->outlineSearch) . '%';
                    $q->where(function ($sub) use ($term) {
                        $sub->where('title', 'like', $term)
                            ->orWhere('summary', 'like', $term);
                    });
                }

                $q->with(['povCharacter', 'setting', 'storylines'])->orderBy('sort_order');
            },
            'children' => fn ($q) => $q->orderBy('sort_order'),
        ])->get();

        // Also fetch all chapters for filtering dropdowns and word counts
        $allChapters = $this->novel->chapters()
            ->whereNull('parent_id')
            ->with(['scenes'])
            ->orderBy('sort_order')
            ->get();

        $characters = $this->novel->characters()->orderBy('name')->get();
        $settings = $this->novel->settings()->orderBy('name')->get();
        $storylines = $this->novel->storylines()->withCount('scenes')->get();

        // Calculate comprehensive project word count
        $totalWords = $allChapters->sum(function ($chapter) {
            $chapterDirectWords = $this->calculateWordCount($chapter->content ?? '');
            $scenesWords = $chapter->scenes->sum(fn ($s) => $s->word_count ?: $this->calculateWordCount($s->content ?? ''));

            return $chapterDirectWords + $scenesWords;
        });

        $progressPercent = $this->novel->target_words > 0
            ? min(100, round(($totalWords / $this->novel->target_words) * 100))
            : 0;

        $currentSceneWordCount = $this->calculateWordCount($this->editorContent);
        $currentSceneCharCount = $this->calculateCharacterCount($this->editorContent);

        // Word counts for premise stages
        $premiseWords = [
            'sentence' => $this->calculateWordCount($this->premiseOneSentence),
            'paragraph' => $this->calculateWordCount($this->premiseOneParagraph),
            'page' => $this->calculateWordCount($this->premiseOnePage),
            'synopsis' => $this->calculateWordCount($this->fullSynopsis),
        ];

        return view('livewire.pages.novels.workspace', [
            'chapters' => $chapters,
            'allChapters' => $allChapters,
            'characters' => $characters,
            'settings' => $settings,
            'storylines' => $storylines,
            'totalWords' => $totalWords,
            'progressPercent' => $progressPercent,
            'currentSceneWordCount' => $currentSceneWordCount,
            'currentSceneCharCount' => $currentSceneCharCount,
            'premiseWords' => $premiseWords,
        ]);
    }
}
