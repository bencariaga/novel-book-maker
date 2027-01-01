<?php

declare(strict_types=1);

namespace Tests\Feature\Workspace;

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

class WorkspaceImportExportTest extends TestCase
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
        static::assertStringContainsString('# The City Beneath Glass', $markdown);
        static::assertStringContainsString('## Chapter One', $markdown);
        static::assertStringContainsString('They met at the edge of the river.', $markdown);

        $html = $exportService->exportHtml($this->novel);
        static::assertStringContainsString('The City Beneath Glass</h1>', $html);
        static::assertStringContainsString('Chapter One', $html);

        $plain = $exportService->exportPlainText($this->novel);
        static::assertStringContainsString('The City Beneath Glass', $plain);
        static::assertStringContainsString('Chapter One', $plain);
    }


    public function test_workspace_import_export_tab_renders_controls_and_previews(): void
    {
        Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Chapter One',
            'slug' => 'chapter-one',
            'sort_order' => 1,
        ]);

        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'import-export')
            ->assertSet('activeTab', 'import-export')
            ->assertSet('exportFormat', 'markdown')
            ->assertSet('exportScope', 'all')
            ->assertSee('Export Manuscript')
            ->assertSee('Import Manuscript')
            ->assertSee('Project Backup')
            ->assertSee('Restore Project Archive')
            ->assertSee('Markdown (.md)')
            ->assertSee('Plain Text (.txt)')
            ->assertSee('HTML Book (.html)')
            ->assertSee('MS Word (.doc)')
            ->assertSee('wire:model.live="exportFormat"', false)
            ->assertSee('wire:model="importFile"', false)
            ->assertSee('accept=".txt,.md"', false)
            ->assertSee('wire:model="projectImportFile"', false)
            ->assertSee('accept=".json"', false)
            ->assertSee('wire:click="handleExport"', false)
            ->assertSee('wire:click="handleProjectExport"', false)
            ->assertSee('wire:loading.attr="disabled"', false)
            ->assertDontSee('Extraction Preview')
            ->assertDontSee('Archive Inspection')
            ->set('exportScope', 'selected')
            ->assertSee('Chapter One')
            ->assertSee('wire:model.live="exportChapterIds"', false)
            ->set('manuscriptPreview', [
                'filename' => 'preview.md',
                'chapter_count' => 2,
                'scene_count' => 3,
                'total_words' => 1234,
            ])
            ->assertSee('Extraction Preview')
            ->assertSee('preview.md')
            ->assertSee('wire:click="commitManuscriptImport"', false)
            ->set('projectPreview', [
                'title' => 'Project Archive',
                'chapter_count' => 2,
                'scene_count' => 3,
                'character_count' => 4,
                'timeline_count' => 1,
            ])
            ->assertSee('Archive Inspection')
            ->assertSee('Project Archive')
            ->assertSee('wire:click="commitProjectImport"', false)
            ->assertHasNoErrors();

        $chapterCount = Chapter::query()->where('novel_id', $this->novel->id)->count();

        $component
            ->set('projectImportFile', UploadedFile::fake()->createWithContent('invalid.json', 'not json'))
            ->call('analyzeProjectFile')
            ->assertHasErrors(['projectImportFile'])
            ->assertSee('Invalid JSON archive:');

        static::assertSame($chapterCount, Chapter::query()->where('novel_id', $this->novel->id)->count());
    }


    public function test_workspace_export_actions_preserve_download_contracts(): void
    {
        $exportService = app(ExportService::class);
        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel->fresh()])
            ->set('activeTab', 'export');

        $options = [
            'include_scene_titles' => $component->get('exportIncludeTitles'),
            'include_summary' => $component->get('exportIncludeSummary'),
            'include_numbering' => $component->get('exportIncludeNumbering'),
            'include_title_page' => $component->get('exportIncludeTitlePage'),
            'chapter_ids' => null,
        ];

        $formats = [
            ['markdown', 'md', 'text/markdown', 'exportMarkdown'],
            ['txt', 'txt', 'text/plain', 'exportPlainText'],
            ['html', 'html', 'text/html', 'exportHtml'],
            ['docx', 'doc', 'application/msword', 'exportDocx'],
        ];

        foreach ($formats as [$format, $extension, $contentType, $method]) {
            $content = $exportService->{$method}($this->novel, $options);

            $component
                ->set('exportFormat', $format)
                ->call('handleExport')
                ->assertFileDownloaded(
                    "the-city-beneath-glass.{$extension}",
                    $content,
                    $contentType,
                );
        }

        $projectContent = '{"title":"Project archive payload"}';
        $projectExportService = \Mockery::mock(ExportService::class);
        $projectExportService
            ->shouldReceive('exportProjectJson')
            ->once()
            ->andReturn($projectContent);
        $this->app->instance(ExportService::class, $projectExportService);

        $component->call('handleProjectExport')
            ->assertFileDownloaded(
                'the-city-beneath-glass-project-backup.json',
                $projectContent,
                'application/json',
            );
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

        static::assertSame(2, $result['chapters_created']);
        static::assertGreaterThanOrEqual(1, $result['scenes_created']);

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
