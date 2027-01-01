<?php

declare(strict_types=1);

namespace Tests\Feature\ImportExport;

use App\Features\Novels\Workspace\Actions\WorkspaceImportExportAction;
use App\Features\Novels\Workspace\Services\ExportService;
use App\Features\Novels\Workspace\Services\ImportService;
use App\Livewire\Pages\Novels\Workspace;
use App\Models\Chapter;
use App\Models\Character;
use App\Models\Event;
use App\Models\Franchise;
use App\Models\Genre;
use App\Models\NarrativeSetting;
use App\Models\Novel;
use App\Models\NovelMetadata;
use App\Models\PlotPoint;
use App\Models\Scene;
use App\Models\Setting;
use App\Models\StoryArc;
use App\Models\Storyline;
use App\Models\Theme;
use App\Models\Timeline;
use App\Models\TimelineEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class ManuscriptImportExportTest extends TestCase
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
            'user_id' => $this->user->id,
            'name' => 'The Starlight Saga',
            'slug' => 'the-starlight-saga',
        ]);

        $this->novel = Novel::create([
            'franchise_id' => $this->franchise->id,
            'title' => 'Starlight Odyssey',
            'subtitle' => 'Book 1 of the Saga',
            'slug' => 'starlight-odyssey',
            'author_name' => 'John Author',
            'blurb' => 'A grand adventure across the distant galaxy.',
            'target_words' => 50_000,
            'premise_one_sentence' => 'A lone captain discovers a forgotten hyperdrive.',
            'premise_one_paragraph' => 'When Captain Ray finds an ancient engine, bounty hunters give chase.',
            'premise_one_page' => 'Full one-page story outline here.',
            'full_synopsis' => 'Comprehensive story breakdown.',
        ]);
    }


    public function test_manuscript_export_with_custom_options(): void
    {
        $ch1 = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Departure',
            'slug' => 'departure',
            'sort_order' => 1,
        ]);
        Scene::create([
            'chapter_id' => $ch1->id,
            'title' => 'The Shipyard',
            'content' => 'Engines humming in the quiet bay.',
            'sort_order' => 1,
        ]);

        $ch2 = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Deep Void',
            'slug' => 'deep-void',
            'sort_order' => 2,
        ]);
        Scene::create([
            'chapter_id' => $ch2->id,
            'title' => 'Hyperspace',
            'content' => 'Stars streaking into azure ribbons.',
            'sort_order' => 1,
        ]);

        $exportService = app(ExportService::class);

        // 1. Markdown with numbering and summary
        $md = $exportService->exportMarkdown($this->novel, [
            'include_numbering' => true,
            'include_summary' => true,
            'include_scene_titles' => true,
        ]);

        static::assertStringContainsString('# Starlight Odyssey', $md);
        static::assertStringContainsString('## Chapter 1: Departure', $md);
        static::assertStringContainsString('### The Shipyard', $md);
        static::assertStringContainsString('Engines humming in the quiet bay.', $md);
        static::assertStringContainsString('## Chapter 2: Deep Void', $md);

        // 2. Filtered chapters (only ch2)
        $filteredMd = $exportService->exportMarkdown($this->novel, [
            'chapter_ids' => [$ch2->id],
        ]);
        static::assertStringNotContainsString('Departure', $filteredMd);
        static::assertStringContainsString('Deep Void', $filteredMd);

        // 3. Plain text
        $plain = $exportService->exportPlainText($this->novel, ['include_numbering' => true]);
        static::assertStringContainsString('Chapter 1: Departure', $plain);
        static::assertStringContainsString('Engines humming in the quiet bay.', $plain);

        // 4. HTML
        $html = $exportService->exportHtml($this->novel, ['include_numbering' => true]);
        static::assertStringContainsString('Chapter 1: Departure</h2>', $html);

        // 5. DOCX Word XML
        $docx = $exportService->exportDocx($this->novel, ['include_numbering' => true]);
        static::assertStringContainsString('Chapter 1: Departure', $docx);
    }


    public function test_manuscript_import_preview_and_commit(): void
    {
        $rawText = <<<'TEXT'
            # Chapter One: The Awakening
            The solar storm battered the station hulls.

            * * *
            Commander Vance wiped the condensation from his helmet.

            ## Chapter Two: Distress Signal
            An eerie beacon chimed in the darkness.
            TEXT;

        $importService = app(ImportService::class);

        // Preview without DB write
        $preview = $importService->previewContent($rawText, 'manuscript.txt');
        static::assertSame('manuscript.txt', $preview['filename']);
        static::assertSame(2, $preview['chapter_count']);
        static::assertSame(1, $preview['scene_count']);
        $this->assertDatabaseMissing('chapters', ['title' => 'Chapter One: The Awakening']);

        // Livewire UI action - Analyze and preview
        $file = UploadedFile::fake()->createWithContent('novel.md', $rawText);
        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('importFile', $file)
            ->call('analyzeManuscriptFile')
            ->assertHasNoErrors();

        static::assertNotNull($component->get('manuscriptPreview'));
        static::assertSame(2, $component->get('manuscriptPreview')['chapter_count']);

        $component
            ->set('importMode', 'invalid')
            ->call('commitManuscriptImport')
            ->assertHasErrors(['importMode']);
        $this->assertDatabaseMissing('chapters', [
            'novel_id' => $this->novel->id,
            'title' => 'Chapter One: The Awakening',
        ]);

        // Commit import
        $component->set('importMode', 'append')->call('commitManuscriptImport')->assertHasNoErrors();

        $this->assertDatabaseHas('chapters', [
            'novel_id' => $this->novel->id,
            'title' => 'Chapter One: The Awakening',
        ]);
        $this->assertDatabaseHas('chapters', [
            'novel_id' => $this->novel->id,
            'title' => 'Chapter Two: Distress Signal',
            'content' => 'An eerie beacon chimed in the darkness.',
        ]);
        $this->assertDatabaseCount('scenes', 1);
        $this->assertDatabaseHas('scenes', [
            'chapter_id' => Chapter::query()->where('title', 'Chapter One: The Awakening')->value('id'),
            'title' => 'Scene 1',
            'content' => 'Commander Vance wiped the condensation from his helmet.',
        ]);
    }


    public function test_unheaded_manuscript_text_is_preserved_as_chapter_content(): void
    {
        $rawText = 'A complete opening passage without a chapter heading.';
        $importService = app(ImportService::class);
        $preview = $importService->previewContent($rawText);

        static::assertSame(1, $preview['chapter_count']);
        static::assertSame(0, $preview['scene_count']);
        static::assertSame(8, $preview['total_words']);

        $result = $importService->importContent($this->novel, $rawText);

        static::assertSame(1, $result['chapters_created']);
        static::assertSame(0, $result['scenes_created']);
        $this->assertDatabaseHas('chapters', [
            'novel_id' => $this->novel->id,
            'title' => 'Chapter 1',
            'content' => $rawText,
        ]);
    }

}
