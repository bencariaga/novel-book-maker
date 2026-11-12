<?php

namespace Tests\Feature;

use App\Livewire\Pages\Novels\Workspace;
use App\Models\Chapter;
use App\Models\Franchise;
use App\Models\Novel;
use App\Models\Scene;
use App\Models\User;
use App\Services\ExportService;
use App\Services\ImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class NovelWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Franchise $franchise;

    protected Novel $novel;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->franchise = Franchise::create([
            'user_id' => $this->user->id,
            'name' => 'The Lantern Archives',
            'slug' => 'the-lantern-archives',
        ]);

        $this->novel = Novel::create([
            'franchise_id' => $this->franchise->id,
            'title' => 'The City Beneath Glass',
            'slug' => 'the-city-beneath-glass',
            'author_name' => 'Mara Vale',
            'target_words' => 50000,
        ]);
    }

    public function test_authenticated_user_can_access_novel_workspace(): void
    {
        $this->actingAs($this->user)
            ->get(route('novels.write', $this->novel))
            ->assertStatus(200)
            ->assertSee('The City Beneath Glass');
    }

    public function test_workspace_livewire_can_create_chapter_and_scene(): void
    {
        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('newChapterTitle', 'Chapter 1: The Beginning')
            ->call('createChapter')
            ->assertSet('saveNotification', '');

        $this->assertDatabaseHas('chapters', [
            'novel_id' => $this->novel->id,
            'title' => 'Chapter 1: The Beginning',
        ]);

        $chapter = Chapter::where('novel_id', $this->novel->id)->first();
        $this->assertNotNull($chapter);

        // Verify scene was auto-created or can be created
        $this->assertDatabaseHas('scenes', [
            'chapter_id' => $chapter->id,
            'title' => 'Scene 1',
        ]);
    }

    public function test_workspace_livewire_can_save_editor_content(): void
    {
        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Chapter 1',
            'slug' => 'chapter-1',
            'sort_order' => 1,
        ]);

        $scene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Scene 1',
            'content' => 'Old draft text',
            'sort_order' => 1,
        ]);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('selectScene', $scene->id)
            ->set('editorContent', 'New rich draft text for the novel scene.')
            ->set('editorStatus', 'revised')
            ->call('saveEditor')
            ->assertDispatched('content-saved');

        $scene->refresh();
        $this->assertEquals('New rich draft text for the novel scene.', $scene->content);
        $this->assertEquals('revised', $scene->status);
        $this->assertEquals(8, $scene->word_count);
    }

    public function test_workspace_livewire_can_manage_storylines(): void
    {
        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('newStorylineTitle', 'Romance Subplot')
            ->set('newStorylineColor', '#e11d48')
            ->set('newStorylineDescription', 'Enemies to allies.')
            ->call('createStoryline');

        $this->assertDatabaseHas('storylines', [
            'novel_id' => $this->novel->id,
            'title' => 'Romance Subplot',
            'color' => '#e11d48',
        ]);
    }

    public function test_export_service_compiles_markdown_html_and_text(): void
    {
        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Chapter One',
            'slug' => 'chapter-one',
            'sort_order' => 1,
        ]);

        Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'The Meeting',
            'content' => 'They met at the edge of the river.',
            'sort_order' => 1,
        ]);

        $exportService = app(ExportService::class);

        $markdown = $exportService->exportMarkdown($this->novel);
        $this->assertStringContainsString('# The City Beneath Glass', $markdown);
        $this->assertStringContainsString('## Chapter One', $markdown);
        $this->assertStringContainsString('They met at the edge of the river.', $markdown);

        $html = $exportService->exportHtml($this->novel);
        $this->assertStringContainsString('The City Beneath Glass</h1>', $html);
        $this->assertStringContainsString('Chapter One', $html);

        $plain = $exportService->exportPlainText($this->novel);
        $this->assertStringContainsString('The City Beneath Glass', $plain);
        $this->assertStringContainsString('Chapter One', $plain);
    }

    public function test_import_service_splits_chapters_and_scenes(): void
    {
        $rawText = <<<'TEXT'
# Chapter 1: The Dark Gate
The night was cold and silent.

***
Inside the fortress, fires were burning.

## Chapter 2: The Return
They returned at dawn with the message.
TEXT;

        $importService = app(ImportService::class);
        $result = $importService->importContent($this->novel, $rawText);

        $this->assertEquals(2, $result['chapters_created']);
        $this->assertGreaterThanOrEqual(1, $result['scenes_created']);

        $this->assertDatabaseHas('chapters', [
            'novel_id' => $this->novel->id,
            'title' => 'Chapter 1: The Dark Gate',
        ]);

        $this->assertDatabaseHas('chapters', [
            'novel_id' => $this->novel->id,
            'title' => 'Chapter 2: The Return',
        ]);
    }
}
