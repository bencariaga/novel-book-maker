<?php

declare(strict_types=1);

namespace Tests\Feature\Workspace\Revisions;

use App\Features\Novels\Workspace\Actions\ChapterCreationAction;
use App\Features\Novels\Workspace\Actions\CharacterMutationAction;
use App\Features\Novels\Workspace\Actions\SceneCreationAction;
use App\Features\Novels\Workspace\Actions\SceneUpdateAction;
use App\Features\Novels\Workspace\Actions\TimelineMutationAction;
use App\Features\Novels\Workspace\Actions\WorldbuildingMutationAction;
use App\Features\Novels\Workspace\Queries\ChapterSceneQuery;
use App\Features\Novels\Workspace\Queries\CharacterWorkspaceQuery;
use App\Features\Novels\Workspace\Queries\TimelineQuery;
use App\Features\Novels\Workspace\Queries\WorldbuildingQuery;
use App\Features\Novels\Workspace\Services\ExportService;
use App\Features\Novels\Workspace\Services\ImportService;
use App\Features\Novels\Workspace\Services\ManuscriptAnalyticsService;
use App\Livewire\Pages\Novels\Workspace;
use App\Models\Chapter;
use App\Models\Character;
use App\Models\Culture;
use App\Models\Event;
use App\Models\Franchise;
use App\Models\MagicSystem;
use App\Models\Novel;
use App\Models\Scene;
use App\Models\Setting;
use App\Models\Storyline;
use App\Models\Timeline;
use App\Models\TimelineEvent;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class WorkspaceRevisionConflictTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected User $otherUser;

    protected Franchise $franchise;

    protected Novel $novel;



    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->createOne();
        $this->otherUser = User::factory()->createOne();

        $this->franchise = Franchise::create([
            'user_id' => $this->user->getKey(),
            'name' => 'The Lantern Archives',
            'slug' => 'the-lantern-archives',
        ]);

        $this->novel = Novel::create([
            'franchise_id' => $this->franchise->id,
            'title' => 'The City Beneath Glass',
            'slug' => 'the-city-beneath-glass',
            'author_name' => 'Mara Vale',
            'target_words' => 50_000,
        ]);
    }



    public function test_creating_scene_flushes_pending_chapter_content_without_changing_existing_scenes(): void
    {
        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Chapter One',
            'slug' => 'chapter-one',
            'content' => 'Original chapter text.',
            'sort_order' => 1,
        ]);
        $existingScene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Existing Scene',
            'content' => 'Existing scene text.',
            'sort_order' => 1,
        ]);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('selectChapter', $chapter->id)
            ->set('editorContent', 'Pending chapter text.')
            ->call('createScene', $chapter->id)
            ->assertSet('selectedChapterId', $chapter->id)
            ->assertSet('editorContent', '');

        $chapter->refresh();
        $existingScene->refresh();
        static::assertSame('Pending chapter text.', $chapter->content);
        static::assertSame('Existing scene text.', $existingScene->content);
        $this->assertDatabaseHas('scenes', [
            'chapter_id' => $chapter->id,
            'title' => 'Scene 2',
        ]);
    }



    public function test_creating_chapter_flushes_pending_scene_content_before_selection_changes(): void
    {
        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Current Chapter',
            'slug' => 'current-chapter',
            'sort_order' => 1,
        ]);
        $scene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Current Scene',
            'content' => 'Original scene text.',
            'sort_order' => 1,
        ]);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('selectScene', $scene->id)
            ->set('editorContent', 'Pending scene text.')
            ->set('newChapterTitle', 'Next Chapter')
            ->call('createChapter')
            ->assertSet('editorTitle', 'Scene 1')
            ->assertSet('editorContent', '');

        $scene->refresh();
        static::assertSame('Pending scene text.', $scene->content);
        $this->assertDatabaseHas('chapters', [
            'novel_id' => $this->novel->id,
            'title' => 'Next Chapter',
        ]);
    }



    public function test_stale_scene_selection_action_cannot_replace_the_newer_editor_selection(): void
    {
        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Chapter One',
            'slug' => 'chapter-one',
            'sort_order' => 1,
        ]);
        $sceneA = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Scene A',
            'content' => 'Original A',
            'sort_order' => 1,
        ]);
        $sceneB = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Scene B',
            'content' => 'Original B',
            'sort_order' => 2,
        ]);

        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('selectScene', $sceneA->id);
        $staleRevision = $component->get('editorRevision');

        $component
            ->set('editorContent', 'Saved before the newer selection')
            ->call('selectScene', $sceneB->id, $staleRevision)
            ->call('selectScene', $sceneA->id, $staleRevision)
            ->assertSet('selectedSceneId', $sceneB->id)
            ->assertSet('editorContent', 'Original B');

        $sceneA->refresh();
        $sceneB->refresh();
        static::assertSame('Saved before the newer selection', $sceneA->content);
        static::assertSame('Original B', $sceneB->content);
    }



    public function test_switching_scenes_saves_pending_dirty_content_automatically(): void
    {
        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Chapter 1',
            'slug' => 'chapter-1',
            'sort_order' => 1,
        ]);

        $sceneA = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Scene A',
            'content' => 'Initial text in A',
            'sort_order' => 1,
        ]);

        $sceneB = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Scene B',
            'content' => 'Initial text in B',
            'sort_order' => 2,
        ]);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('selectScene', $sceneA->id)
            ->set('editorContent', 'Updated text in Scene A before switching')
            ->call('selectScene', $sceneB->id)
            ->assertSet('selectedSceneId', $sceneB->id)
            ->assertSet('editorTitle', 'Scene B')
            ->assertSet('editorContent', 'Initial text in B');

        $sceneA->refresh();
        static::assertSame('Updated text in Scene A before switching', $sceneA->content);
        static::assertSame(7, $sceneA->word_count);
    }



    public function test_switching_chapters_saves_pending_scene_content_before_selection_changes(): void
    {
        $chapterA = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Chapter A',
            'slug' => 'chapter-a',
            'sort_order' => 1,
        ]);
        $chapterB = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Chapter B',
            'slug' => 'chapter-b',
            'sort_order' => 2,
        ]);

        $sceneA = Scene::create([
            'chapter_id' => $chapterA->id,
            'title' => 'Scene A',
            'content' => 'Initial scene A',
            'sort_order' => 1,
        ]);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('selectScene', $sceneA->id)
            ->set('editorContent', 'Saved before changing chapter')
            ->call('selectChapter', $chapterB->id)
            ->assertSet('selectedChapterId', $chapterB->id)
            ->assertSet('selectedSceneId', null)
            ->assertSet('editorTitle', 'Chapter B');

        $sceneA->refresh();
        static::assertSame('Saved before changing chapter', $sceneA->content);
    }



    public function test_stale_editor_revision_cannot_save_after_selection_changes(): void
    {
        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Chapter One',
            'slug' => 'chapter-one',
            'sort_order' => 1,
        ]);
        $sceneA = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Scene A',
            'content' => 'Original A',
            'sort_order' => 1,
        ]);
        $sceneB = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Scene B',
            'content' => 'Original B',
            'sort_order' => 2,
        ]);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('selectScene', $sceneA->id)
            ->set('editorContent', 'Do not save')
            ->call('selectScene', $sceneB->id)
            ->call('saveEditor', false, 1)
            ->assertSet('editorContent', 'Original B');

        $sceneA->refresh();
        $sceneB->refresh();
        static::assertSame('Do not save', $sceneA->content);
        static::assertSame('Original B', $sceneB->content);
    }



    public function test_editor_stale_revision_rejected_during_autosave(): void
    {
        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Stale Test Chapter',
            'slug' => 'stale-test-chapter',
            'sort_order' => 1,
        ]);
        $scene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Stale Test Scene',
            'content' => 'Base text',
            'sort_order' => 1,
        ]);

        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('selectScene', $scene->id);

        $currentRevision = $component->get('editorRevision');
        $staleRevision = $currentRevision - 1;

        $component->set('editorContent', 'Should not save with stale revision')
            ->call('autoSaveEditor', $staleRevision);

        $scene->refresh();
        static::assertSame('Base text', $scene->content);
    }


}
