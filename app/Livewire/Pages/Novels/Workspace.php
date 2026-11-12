<?php

namespace App\Livewire\Pages\Novels;

use App\Models\Chapter;
use App\Models\Character;
use App\Models\Novel;
use App\Models\Scene;
use App\Services\ExportService;
use App\Services\ImportService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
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

    // Modals & New Element State
    public bool $showNewChapterModal = false;

    public string $newChapterTitle = '';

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

    // Import file property
    public $importFile = null;

    // Export options
    public string $exportFormat = 'markdown';

    public bool $exportIncludeTitles = true;

    public bool $exportIncludeSummary = true;

    // Full screen distraction-free mode
    public bool $distractionFree = false;

    // Save notification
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
                $this->selectScene($firstScene->id);
            } else {
                $this->selectChapter($firstChapter->id);
            }
        }
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
    }

    public function toggleDistractionFree(): void
    {
        $this->distractionFree = !$this->distractionFree;
    }

    public function selectChapter(int $chapterId): void
    {
        $chapter = Chapter::find($chapterId);
        if (!$chapter || $chapter->novel_id !== $this->novel->id) {
            return;
        }

        $this->selectedChapterId = $chapterId;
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
    }

    public function selectScene(int $sceneId): void
    {
        $scene = Scene::with('storylines')->find($sceneId);
        if (!$scene || $scene->chapter->novel_id !== $this->novel->id) {
            return;
        }

        $this->selectedSceneId = $sceneId;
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
    }

    public function autoSaveEditor(): void
    {
        $this->saveEditor(quiet: true);
    }

    public function saveEditor(bool $quiet = false): void
    {
        $this->authorize('update', $this->novel);

        if ($this->selectedSceneId) {
            $scene = Scene::find($this->selectedSceneId);
            if ($scene && $scene->chapter->novel_id === $this->novel->id) {
                $wordCount = str_word_count(strip_tags($this->editorContent));
                $scene->update([
                    'title' => $this->editorTitle,
                    'content' => $this->editorContent,
                    'summary' => $this->editorSummary,
                    'notes' => $this->editorNotes,
                    'status' => $this->editorStatus,
                    'importance' => $this->editorImportance,
                    'pov_character_id' => $this->editorPovCharacterId ?: null,
                    'setting_id' => $this->editorSettingId ?: null,
                    'target_words' => $this->editorTargetWords ?: null,
                    'word_count' => $wordCount,
                ]);

                $scene->storylines()->sync($this->editorStorylineIds);
            }
        } elseif ($this->selectedChapterId) {
            $chapter = Chapter::find($this->selectedChapterId);
            if ($chapter && $chapter->novel_id === $this->novel->id) {
                $chapter->update([
                    'title' => $this->editorTitle,
                    'content' => $this->editorContent,
                    'summary' => $this->editorSummary,
                    'notes' => $this->editorNotes,
                    'status' => $this->editorStatus,
                ]);
            }
        }

        $this->saveNotification = 'Saved at ' . now()->format('H:i:s');
        if (!$quiet) {
            $this->dispatch('content-saved');
        }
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

    public function savePremise(): void
    {
        $this->authorize('update', $this->novel);

        $this->novel->update([
            'premise_one_sentence' => $this->premiseOneSentence,
            'premise_one_paragraph' => $this->premiseOneParagraph,
            'premise_one_page' => $this->premiseOnePage,
            'full_synopsis' => $this->fullSynopsis,
        ]);

        $this->saveNotification = 'Premise & synopsis updated';
    }

    public function createChapter(): void
    {
        $this->authorize('update', $this->novel);

        $this->validate([
            'newChapterTitle' => 'required|string|max:255',
        ]);

        $maxOrder = (int) ($this->novel->chapters()->whereNull('parent_id')->max('sort_order') ?? 0);
        $slug = Str::slug($this->newChapterTitle) . '-' . uniqid();

        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => $this->newChapterTitle,
            'slug' => $slug,
            'sort_order' => $maxOrder + 1,
            'status' => 'draft',
        ]);

        // Automatically create a first scene for the new chapter
        $scene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Scene 1',
            'sort_order' => 1,
            'status' => 'idea',
        ]);

        $this->newChapterTitle = '';
        $this->showNewChapterModal = false;
        $this->selectScene($scene->id);
    }

    public function createScene(?int $chapterId = null): void
    {
        $this->authorize('update', $this->novel);

        $targetChapterId = $chapterId ?: $this->newSceneChapterId ?: $this->selectedChapterId;
        $chapter = Chapter::where('novel_id', $this->novel->id)->find($targetChapterId);

        if (!$chapter) {
            return;
        }

        $maxOrder = (int) ($chapter->scenes()->max('sort_order') ?? 0);
        $title = trim($this->newSceneTitle) ?: 'Scene ' . ($maxOrder + 1);

        $scene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => $title,
            'sort_order' => $maxOrder + 1,
            'status' => 'idea',
        ]);

        $this->newSceneTitle = '';
        $this->showNewSceneModal = false;
        $this->selectScene($scene->id);
    }

    public function deleteSelectedScene(int $sceneId): void
    {
        $this->authorize('update', $this->novel);

        $scene = Scene::find($sceneId);
        if ($scene && $scene->chapter->novel_id === $this->novel->id) {
            $scene->delete();
            $this->initializeDefaultSelection();
        }
    }

    public function deleteSelectedChapter(int $chapterId): void
    {
        $this->authorize('update', $this->novel);

        $chapter = Chapter::find($chapterId);
        if ($chapter && $chapter->novel_id === $this->novel->id) {
            $chapter->scenes()->delete();
            $chapter->delete();
            $this->initializeDefaultSelection();
        }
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
        $chapters = $this->novel->chapters()
            ->whereNull('parent_id')
            ->with([
                'scenes' => fn ($q) => $q->with(['povCharacter', 'setting', 'storylines'])->orderBy('sort_order'),
                'children' => fn ($q) => $q->orderBy('sort_order'),
            ])
            ->orderBy('sort_order')
            ->get();

        $characters = $this->novel->characters()->orderBy('name')->get();
        $settings = $this->novel->settings()->orderBy('name')->get();
        $storylines = $this->novel->storylines()->withCount('scenes')->get();

        // Calculate comprehensive project word count
        $totalWords = $chapters->sum(function ($chapter) {
            $chapterDirectWords = str_word_count(strip_tags($chapter->content ?? ''));
            $scenesWords = $chapter->scenes->sum(fn ($s) => $s->word_count ?: str_word_count(strip_tags($s->content ?? '')));

            return $chapterDirectWords + $scenesWords;
        });

        $progressPercent = $this->novel->target_words > 0
            ? min(100, round(($totalWords / $this->novel->target_words) * 100))
            : 0;

        return view('livewire.pages.novels.workspace', [
            'chapters' => $chapters,
            'characters' => $characters,
            'settings' => $settings,
            'storylines' => $storylines,
            'totalWords' => $totalWords,
            'progressPercent' => $progressPercent,
        ]);
    }
}
