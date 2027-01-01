<?php

declare(strict_types=1);

namespace Tests\Feature\ImportExport;

use App\Features\Novels\Workspace\Actions\WorkspaceImportExportAction;
use App\Features\Novels\Workspace\Services\ExportService;
use App\Features\Novels\Workspace\Services\ImportService;
use App\Livewire\Pages\Novels\Workspace;
use App\Models\Chapter;
use App\Models\Character;
use App\Models\CharacterPersonality;
use App\Models\CharacterProfile;
use App\Models\CharacterRelationship;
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

class ProjectArchiveImportExportTest extends TestCase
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

    public function test_project_export_throws_for_invalid_json_encoding_data(): void
    {
        $this->novel->title = "\xB1";

        $this->expectException(\JsonException::class);

        app(ExportService::class)->exportProjectJson($this->novel);
    }

    public function test_project_export_does_not_read_nonexistent_novel_status(): void
    {
        $projectJson = app(ExportService::class)->exportProjectJson($this->novel);
        $data = json_decode($projectJson, true, flags: JSON_THROW_ON_ERROR);

        static::assertSame('Starlight Odyssey', $data['novel']['title']);
        static::assertArrayNotHasKey('status', $data['novel']);
    }

    public function test_uploaded_file_read_failures_are_reported(): void
    {
        $file = UploadedFile::fake()->createWithContent('novel.md', 'A chapter.');
        $path = $file->getRealPath();

        if (!is_string($path)) {
            static::fail('The uploaded test file should have a readable path.');
        }

        if (!unlink($path)) {
            static::fail('The uploaded test file should be removable.');
        }

        $this->expectException(\RuntimeException::class);

        app(WorkspaceImportExportAction::class)->previewManuscriptFile($file);
    }

    public function test_invalid_project_import_mode_is_rejected_before_restoring(): void
    {
        $archive = [
            'format_version' => '1.0',
            'novel' => ['title' => 'Imported novel'],
            'chapters' => [['title' => 'Must not be restored']],
        ];
        $file = UploadedFile::fake()->createWithContent(
            'project.json',
            json_encode($archive, JSON_THROW_ON_ERROR),
        );
        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('projectImportFile', $file)
            ->call('analyzeProjectFile')
            ->assertHasNoErrors();

        $component
            ->set('projectImportMode', 'invalid')
            ->call('commitProjectImport')
            ->assertHasErrors(['projectImportMode']);

        $this->assertDatabaseMissing('chapters', [
            'novel_id' => $this->novel->id,
            'title' => 'Must not be restored',
        ]);
    }

    public function test_import_services_reject_unsupported_modes_without_mutating_data(): void
    {
        $existingChapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Keep this chapter',
            'slug' => 'keep-this-chapter',
            'sort_order' => 1,
        ]);
        $importService = app(ImportService::class);

        try {
            $importService->importContent($this->novel, '# Replacement', ['mode' => 'unsupported']);
            static::fail('Unsupported manuscript import modes should be rejected.');
        } catch (\InvalidArgumentException $exception) {
            static::assertSame('Unsupported manuscript import mode.', $exception->getMessage());
        }

        try {
            $importService->importProject($this->novel, ['chapters' => []], ['mode' => 'unsupported']);
            static::fail('Unsupported project import modes should be rejected.');
        } catch (\InvalidArgumentException $exception) {
            static::assertSame('Unsupported project import mode.', $exception->getMessage());
        }

        static::assertModelExists($existingChapter);
    }

    public function test_complete_project_export_and_restoration(): void
    {
        // Set up rich novel data
        NarrativeSetting::create([
            'novel_id' => $this->novel->id,
            'point_of_view' => 'First person',
            'narrative_person' => 'First',
            'tense' => 'Past',
            'narrative_style' => 'Lyrical',
            'description' => 'An intimate narration.',
        ]);
        NovelMetadata::create([
            'novel_id' => $this->novel->id,
            'meta_key' => 'editor',
            'meta_value' => 'A. Editor',
        ]);

        $ch = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Prologue',
            'slug' => 'prologue',
            'sort_order' => 1,
        ]);

        $char = Character::create([
            'franchise_id' => $this->franchise->id,
            'name' => 'Ray Vance',
        ]);
        $this->novel->characters()->attach($char->id, [
            'role' => 'Protagonist',
            'significance' => 'primary',
            'first_chapter_id' => $ch->id,
            'last_chapter_id' => $ch->id,
            'description' => 'The central witness in the opening chapter.',
        ]);
        $appearingCharacter = Character::create([
            'franchise_id' => $this->franchise->id,
            'name' => 'Nia Voss',
        ]);
        $this->novel->characters()->attach($appearingCharacter->id, [
            'role' => 'Supporting',
            'significance' => 'Supporting',
        ]);

        $storyArc = StoryArc::create([
            'novel_id' => $this->novel->id,
            'name' => "Ray's Search for the Truth",
            'arc_type' => 'character',
            'description' => 'Ray learns to trust the people closest to him.',
            'start_chapter_id' => $ch->id,
            'end_chapter_id' => $ch->id,
        ]);
        $storyArc->characters()->attach($char->id, ['role' => 'protagonist']);

        $theme = Theme::create([
            'franchise_id' => $this->franchise->id,
            'name' => 'Trust and Evidence',
            'slug' => 'trust-and-evidence',
            'description' => 'The danger of relying on incomplete testimony.',
        ]);
        $this->novel->themes()->attach($theme->id, [
            'description' => 'Trust is tested as each witness changes their account.',
        ]);

        $genre = Genre::create([
            'franchise_id' => $this->franchise->id,
            'name' => 'Mystery Drama',
            'slug' => 'mystery-drama',
            'description' => 'An investigation shaped by family conflict.',
        ]);
        $this->novel->genres()->attach($genre->id);

        $setting = Setting::create([
            'franchise_id' => $this->franchise->id,
            'name' => 'Astra Station',
            'setting_type' => 'Building',
            'slug' => 'astra-station',
        ]);
        $this->novel->settings()->attach($setting->id);

        $storyline = Storyline::create([
            'novel_id' => $this->novel->id,
            'title' => 'Main Quest',
            'color' => '#f59e0b',
            'sort_order' => 1,
        ]);

        $event = Event::create([
            'franchise_id' => $this->franchise->id,
            'name' => 'Station Evacuation',
            'slug' => 'station-evacuation',
        ]);

        $timeline = Timeline::create([
            'franchise_id' => $this->franchise->id,
            'novel_id' => $this->novel->id,
            'name' => 'Mission Timeline',
        ]);
        TimelineEvent::create([
            'timeline_id' => $timeline->id,
            'event_id' => $event->id,
            'date_label' => 'Standard Year 3042',
            'sort_order' => 1,
            'importance' => 'major',
        ]);

        $scene = Scene::create([
            'chapter_id' => $ch->id,
            'title' => 'Red Alert',
            'content' => 'Sirens wailed across Sector 4.',
            'sort_order' => 1,
            'pov_character_id' => $char->id,
            'setting_id' => $setting->id,
            'event_id' => $event->id,
        ]);
        $scene->storylines()->attach($storyline->id);
        $scene->characters()->attach($appearingCharacter->id);

        PlotPoint::create([
            'novel_id' => $this->novel->id,
            'title' => 'Inciting Incident',
            'plot_point_type' => 'Major Plot Point',
            'sort_order' => 1,
        ]);

        // 1. Export project JSON
        $exportService = app(ExportService::class);
        $projectJson = $exportService->exportProjectJson($this->novel);
        static::assertJson($projectJson);

        $data = json_decode($projectJson, true);
        static::assertSame('1.0', $data['format_version']);
        static::assertSame('Starlight Odyssey', $data['novel']['title']);
        static::assertCount(1, $data['chapters']);
        static::assertCount(2, $data['characters']);
        static::assertCount(1, $data['storylines']);
        static::assertCount(1, $data['timelines']);
        static::assertSame(['Nia Voss'], $data['chapters'][0]['scenes'][0]['appearing_character_names']);
        static::assertSame(0, $data['characters'][0]['first_chapter_index']);
        static::assertSame(0, $data['characters'][0]['last_chapter_index']);
        static::assertSame('The central witness in the opening chapter.', $data['characters'][0]['description']);
        static::assertSame([[
            'name' => 'Trust and Evidence',
            'description' => 'The danger of relying on incomplete testimony.',
            'novel_description' => 'Trust is tested as each witness changes their account.',
        ]], $data['themes']);
        static::assertSame([[
            'name' => 'Mystery Drama',
            'description' => 'An investigation shaped by family conflict.',
        ]], $data['genres']);
        static::assertSame([[
            'name' => "Ray's Search for the Truth",
            'arc_type' => 'character',
            'description' => 'Ray learns to trust the people closest to him.',
            'start_chapter_index' => 0,
            'end_chapter_index' => 0,
            'characters' => [[
                'name' => 'Ray Vance',
                'role' => 'protagonist',
            ]],
        ]], $data['story_arcs']);

        // 2. Validate and Restore into a fresh novel
        $targetNovel = Novel::create([
            'franchise_id' => $this->franchise->id,
            'title' => 'Restored Novel Copy',
            'slug' => 'restored-novel-copy',
            'author_name' => 'Restorer',
        ]);

        $importService = app(ImportService::class);
        $validation = $importService->validateProjectJson($projectJson);
        static::assertTrue($validation['valid']);
        static::assertSame(1, $validation['chapter_count']);
        static::assertSame(1, $validation['scene_count']);

        $result = $importService->importProject($targetNovel, $validation['data'], ['mode' => 'merge']);
        static::assertSame(1, $result['chapters_imported']);
        static::assertSame(1, $result['scenes_imported']);

        // Verify restored novel has chapters and scenes
        $this->assertDatabaseHas('chapters', [
            'novel_id' => $targetNovel->id,
            'title' => 'Prologue',
        ]);
        $this->assertDatabaseHas('narrative_settings', [
            'novel_id' => $targetNovel->id,
            'point_of_view' => 'First person',
            'narrative_person' => 'First',
            'tense' => 'Past',
            'narrative_style' => 'Lyrical',
            'description' => 'An intimate narration.',
        ]);
        $this->assertDatabaseHas('novel_metadata', [
            'novel_id' => $targetNovel->id,
            'meta_key' => 'editor',
            'meta_value' => 'A. Editor',
        ]);
        $restoredChapter = $targetNovel->chapters()->where('title', 'Prologue')->firstOrFail();
        $restoredCharacter = $targetNovel->characters()->where('name', 'Ray Vance')->firstOrFail();
        static::assertSame($restoredChapter->id, $restoredCharacter->pivot->first_chapter_id);
        static::assertSame($restoredChapter->id, $restoredCharacter->pivot->last_chapter_id);
        static::assertSame('The central witness in the opening chapter.', $restoredCharacter->pivot->description);
        $this->assertDatabaseHas('novel_themes', [
            'novel_id' => $targetNovel->id,
            'theme_id' => $theme->id,
            'description' => 'Trust is tested as each witness changes their account.',
        ]);
        $this->assertDatabaseHas('novel_genres', [
            'novel_id' => $targetNovel->id,
            'genre_id' => $genre->id,
        ]);
        $restoredArc = $targetNovel->storyArcs()->with('characters')->firstOrFail();
        static::assertSame("Ray's Search for the Truth", $restoredArc->name);
        static::assertSame('character', $restoredArc->arc_type);
        static::assertSame($restoredChapter->id, $restoredArc->start_chapter_id);
        static::assertSame($restoredChapter->id, $restoredArc->end_chapter_id);
        static::assertSame('protagonist', $restoredArc->characters->sole()->pivot->role);

        $restoredScene = Scene::query()
            ->whereHas('chapter', static fn ($q) => $q->where('novel_id', $targetNovel->id))
            ->first();
        static::assertNotNull($restoredScene);
        static::assertSame('Red Alert', $restoredScene->title);
        static::assertEquals($char->id, $restoredScene->pov_character_id);
        static::assertEquals($setting->id, $restoredScene->setting_id);
        static::assertEquals($event->id, $restoredScene->event_id);
        static::assertSame(
            ['Nia Voss'],
            $restoredScene->characters()->pluck('name')->all(),
        );
    }

    public function test_project_archive_round_trips_character_details_without_exporting_out_of_cast_relationships(): void
    {
        $character = Character::create([
            'franchise_id' => $this->franchise->id,
            'name' => 'Eleanor Whitmore',
            'full_name' => 'Eleanor Grace Whitmore',
            'alias' => 'Ellie',
            'status' => 'deceased',
            'summary' => 'A meticulous investigator.',
        ]);
        $relatedCharacter = Character::create([
            'franchise_id' => $this->franchise->id,
            'name' => 'Daniel Reeves',
        ]);
        $outsideCastCharacter = Character::create([
            'franchise_id' => $this->franchise->id,
            'name' => 'Franchise Character Not In This Novel',
        ]);

        $this->novel->characters()->attach($character->id, [
            'role' => 'Investigator',
            'significance' => 'Main',
            'description' => 'Leads the investigation.',
        ]);
        $this->novel->characters()->attach($relatedCharacter->id, [
            'role' => 'Witness',
            'significance' => 'Supporting',
        ]);

        $setting = Setting::create([
            'franchise_id' => $this->franchise->id,
            'name' => 'Whitmore House',
            'setting_type' => 'Building',
            'description' => 'The family home.',
            'slug' => 'whitmore-house',
        ]);
        $this->novel->settings()->attach($setting->id);

        CharacterProfile::create([
            'character_id' => $character->id,
            'setting_id' => $setting->id,
            'age' => '42',
            'birth_place' => 'Portland',
            'gender' => 'Woman',
            'orientation' => 'Straight',
            'bio' => 'A former detective.',
            'appearance' => 'Dark hair and a silver ring.',
        ]);
        CharacterPersonality::create([
            'character_id' => $character->id,
            'overview' => 'Patient and analytical.',
            'temperament' => 'Calm under pressure.',
            'mannerisms' => 'Taps a pencil when thinking.',
            'mbti_energy' => 'I',
            'mbti_information' => 'N',
            'mbti_decision' => 'T',
            'mbti_lifestyle' => 'J',
            'mbti_notes' => 'Values evidence over instinct.',
            'enneagram_type' => 5,
            'enneagram_wing' => 4,
            'big_five_openness' => 82,
            'big_five_openness_notes' => 'Enjoys unusual theories.',
            'tki_collaborating' => 68,
            'tki_examples' => 'Shares evidence with trusted allies.',
            'expected_development' => 'Learns to trust her team.',
        ]);
        CharacterRelationship::create([
            'character_id' => $character->id,
            'related_character_id' => $relatedCharacter->id,
            'type' => 'Trusted ally',
            'description' => 'They investigate together.',
        ]);
        CharacterRelationship::create([
            'character_id' => $character->id,
            'related_character_id' => $outsideCastCharacter->id,
            'type' => 'Franchise-only connection',
            'description' => 'Not part of this novel.',
        ]);

        $archive = app(ExportService::class)->exportProjectData($this->novel);
        $archiveCharacter = collect($archive['characters'])->firstWhere('name', 'Eleanor Whitmore');

        static::assertSame('Eleanor Grace Whitmore', $archiveCharacter['full_name']);
        static::assertSame('Ellie', $archiveCharacter['alias']);
        static::assertSame('deceased', $archiveCharacter['status']);
        static::assertSame('A meticulous investigator.', $archiveCharacter['summary']);
        static::assertSame([
            'age' => '42',
            'birth_place' => 'Portland',
            'gender' => 'Woman',
            'orientation' => 'Straight',
            'bio' => 'A former detective.',
            'appearance' => 'Dark hair and a silver ring.',
            'setting' => [
                'name' => 'Whitmore House',
                'setting_type' => 'Building',
                'description' => 'The family home.',
            ],
        ], $archiveCharacter['profile']);
        static::assertSame('I', $archiveCharacter['personality']['mbti_energy']);
        static::assertSame(5, $archiveCharacter['personality']['enneagram_type']);
        static::assertSame(82, $archiveCharacter['personality']['big_five_openness']);
        static::assertSame(68, $archiveCharacter['personality']['tki_collaborating']);
        static::assertSame([
            [
                'related_character_name' => 'Daniel Reeves',
                'type' => 'Trusted ally',
                'description' => 'They investigate together.',
            ],
        ], $archiveCharacter['relationships']);

        $targetFranchise = Franchise::create([
            'user_id' => $this->user->id,
            'name' => 'Restored Collection',
            'slug' => 'restored-collection',
        ]);
        $targetNovel = Novel::create([
            'franchise_id' => $targetFranchise->id,
            'title' => 'Restored Mystery',
            'slug' => 'restored-mystery',
            'author_name' => 'Restorer',
        ]);

        app(ImportService::class)->importProject($targetNovel, $archive);

        $restoredCharacter = $targetNovel->characters()
            ->with(['profile.setting', 'personality', 'relationships.relatedCharacter'])
            ->where('name', 'Eleanor Whitmore')
            ->firstOrFail();
        static::assertSame('Eleanor Grace Whitmore', $restoredCharacter->full_name);
        static::assertSame('Ellie', $restoredCharacter->alias);
        static::assertSame('deceased', $restoredCharacter->status->value);
        static::assertSame('42', $restoredCharacter->profile->age);
        static::assertSame('Dark hair and a silver ring.', $restoredCharacter->profile->appearance);
        static::assertSame($targetFranchise->id, (int) $restoredCharacter->profile->setting->franchise_id);
        static::assertSame('I', $restoredCharacter->personality->mbti_energy);
        static::assertSame('Learns to trust her team.', $restoredCharacter->personality->expected_development);
        static::assertSame('Daniel Reeves', $restoredCharacter->relationships->sole()->relatedCharacter->name);

        $roundTripCharacter = collect(app(ExportService::class)->exportProjectData($targetNovel)['characters'])
            ->firstWhere('name', 'Eleanor Whitmore');
        static::assertSame($archiveCharacter['profile'], $roundTripCharacter['profile']);
        static::assertSame($archiveCharacter['personality'], $roundTripCharacter['personality']);
        static::assertSame($archiveCharacter['relationships'], $roundTripCharacter['relationships']);
    }

    public function test_project_import_creates_franchise_scoped_themes_and_genres_by_name(): void
    {
        $theme = Theme::create([
            'franchise_id' => $this->franchise->id,
            'name' => 'Justice and Doubt',
            'slug' => 'justice-and-doubt',
            'description' => 'Truth remains uncertain until evidence is tested.',
        ]);
        $this->novel->themes()->attach($theme->id, ['description' => 'A witness questions a family verdict.']);
        $genre = Genre::create([
            'franchise_id' => $this->franchise->id,
            'name' => 'Mystery Drama',
            'slug' => 'mystery-drama',
        ]);
        $this->novel->genres()->attach($genre->id);

        $targetFranchise = Franchise::create([
            'user_id' => $this->user->id,
            'name' => 'A Separate Collection',
            'slug' => 'a-separate-collection',
        ]);
        $targetNovel = Novel::create([
            'franchise_id' => $targetFranchise->id,
            'title' => 'A Separate Mystery',
            'slug' => 'a-separate-mystery',
            'author_name' => 'Restorer',
        ]);
        $archive = app(ExportService::class)->exportProjectData($this->novel);

        app(ImportService::class)->importProject($targetNovel, $archive);

        $restoredTheme = Theme::query()
            ->where('franchise_id', $targetFranchise->id)
            ->where('name', 'Justice and Doubt')
            ->firstOrFail();
        $restoredGenre = Genre::query()
            ->where('franchise_id', $targetFranchise->id)
            ->where('name', 'Mystery Drama')
            ->firstOrFail();

        static::assertNotSame($theme->id, $restoredTheme->id);
        static::assertNotSame($genre->id, $restoredGenre->id);
        $this->assertDatabaseHas('novel_themes', [
            'novel_id' => $targetNovel->id,
            'theme_id' => $restoredTheme->id,
            'description' => 'A witness questions a family verdict.',
        ]);
        $this->assertDatabaseHas('novel_genres', [
            'novel_id' => $targetNovel->id,
            'genre_id' => $restoredGenre->id,
        ]);
    }

    public function test_project_merge_preserves_existing_theme_notes_and_story_arc_roles(): void
    {
        $character = Character::create([
            'franchise_id' => $this->franchise->id,
            'name' => 'Existing Arc Character',
        ]);
        $this->novel->characters()->attach($character->id, ['role' => 'Lead']);

        $theme = Theme::create([
            'franchise_id' => $this->franchise->id,
            'name' => 'Conflicting Accounts',
            'slug' => 'conflicting-accounts',
        ]);
        $this->novel->themes()->attach($theme->id, ['description' => 'Source archive note.']);

        $storyArc = StoryArc::create([
            'novel_id' => $this->novel->id,
            'name' => 'The Investigator Changes',
            'arc_type' => 'character',
        ]);
        $storyArc->characters()->attach($character->id, ['role' => 'investigator']);

        $targetNovel = Novel::create([
            'franchise_id' => $this->franchise->id,
            'title' => 'Existing Destination',
            'slug' => 'existing-destination',
            'author_name' => 'Restorer',
        ]);
        $targetNovel->themes()->attach($theme->id, ['description' => 'Keep this destination note.']);
        $targetArc = StoryArc::create([
            'novel_id' => $targetNovel->id,
            'name' => 'The Investigator Changes',
            'arc_type' => 'character',
        ]);
        $targetArc->characters()->attach($character->id, ['role' => 'witness']);

        app(ImportService::class)->importProject(
            $targetNovel,
            app(ExportService::class)->exportProjectData($this->novel),
        );

        $this->assertDatabaseHas('novel_themes', [
            'novel_id' => $targetNovel->id,
            'theme_id' => $theme->id,
            'description' => 'Keep this destination note.',
        ]);
        $this->assertDatabaseHas('arc_characters', [
            'story_arc_id' => $targetArc->id,
            'character_id' => $character->id,
            'role' => 'witness',
        ]);
    }

    public function test_project_import_does_not_link_scene_characters_outside_the_archive_cast(): void
    {
        $unattachedCharacter = Character::create([
            'franchise_id' => $this->franchise->id,
            'name' => 'Unattached Cast Member',
        ]);

        app(ImportService::class)->importProject($this->novel, [
            'chapters' => [[
                'title' => 'Imported Chapter',
                'scenes' => [[
                    'title' => 'Imported Scene',
                    'pov_character_name' => $unattachedCharacter->name,
                    'appearing_character_names' => [$unattachedCharacter->name],
                ]],
            ]],
        ], ['mode' => 'merge']);

        $novelId = $this->novel->id;
        $scene = Scene::query()
            ->whereHas('chapter', static fn ($query) => $query->where('novel_id', $novelId))
            ->firstOrFail();

        static::assertNull($scene->pov_character_id);
        $this->assertDatabaseMissing('scene_characters', [
            'scene_id' => $scene->id,
            'character_id' => $unattachedCharacter->id,
        ]);
        $this->assertDatabaseMissing('novel_characters', [
            'novel_id' => $this->novel->id,
            'character_id' => $unattachedCharacter->id,
        ]);
    }

    public function test_unauthorized_user_cannot_export_or_import_another_users_novel(): void
    {
        $otherFranchise = $this->otherUser
            ->franchises()
            ->create([
                'name' => 'Alien Worlds',
                'slug' => 'alien-worlds',
            ]);

        $otherNovel = Novel::query()->create([
            'franchise_id' => $otherFranchise->id,
            'title' => 'Secret Book',
            'slug' => 'secret-book',
            'author_name' => 'Other Author',
        ]);

        // Attempting to access other user's novel workspace gives 403
        $this
            ->actingAs($this->user)
            ->get(route('novels.write', $otherNovel))
            ->assertForbidden();

        $narrativeSetting = $this->novel
            ->narrativeSettings()
            ->create([
                'point_of_view' => 'First person',
            ]);
        $projectData = [
            'novel' => ['title' => 'Imported Novel'],
            'narrative_settings' => [
                'point_of_view' => 'Third person',
                'novel_id' => $otherNovel->id,
            ],
        ];
        $importService = app(ImportService::class);
        $archive = json_encode([
            'format_version' => '1.0',
            ...$projectData,
        ], JSON_THROW_ON_ERROR);
        $validation = $importService->validateProjectJson($archive);

        static::assertFalse($validation['valid']);
        static::assertStringContainsString(
            'Malformed project data:',
            (string) ($validation['error'] ?? ''),
        );

        try {
            $importService->importProject($this->novel, $projectData);
            static::fail('Expected import with an unauthorized narrative-settings relationship to fail.');
        } catch (\InvalidArgumentException $exception) {
            static::assertStringContainsString('Malformed project data:', $exception->getMessage());
        }

        $this->assertDatabaseHas('narrative_settings', [
            'id' => $narrativeSetting->id,
            'novel_id' => $this->novel->id,
            'point_of_view' => 'First person',
        ]);
        $this->assertDatabaseMissing('narrative_settings', [
            'novel_id' => $otherNovel->id,
        ]);
        $this->assertDatabaseHas('novels', [
            'id' => $this->novel->id,
            'title' => 'Starlight Odyssey',
        ]);
    }

    public function test_project_import_rejects_franchise_data_without_a_franchise(): void
    {
        $standaloneNovel = Novel::create([
            'user_id' => $this->user->id,
            'title' => 'Standalone Novel',
            'slug' => 'standalone-novel',
            'author_name' => 'Independent Author',
        ]);
        $importService = app(ImportService::class);

        foreach ([
            ['characters' => [['name' => 'Unassigned Character']]],
            ['settings' => [['name' => 'Unassigned Setting']]],
            [
                'timelines' => [[
                    'name' => 'Unassigned Timeline',
                    'events' => [['event_name' => 'Unassigned Event']],
                ]],
            ],
            ['themes' => [['name' => 'Unassigned Theme']]],
        ] as $projectData) {
            try {
                $importService->importProject($standaloneNovel, $projectData);
                static::fail('Expected importing franchise worldbuilding without a franchise to fail.');
            } catch (\InvalidArgumentException $exception) {
                static::assertStringContainsString('without an associated franchise', $exception->getMessage());
            }
        }

        $this->assertDatabaseMissing('characters', ['name' => 'Unassigned Character']);
        $this->assertDatabaseMissing('settings', ['name' => 'Unassigned Setting']);
        $this->assertDatabaseMissing('timelines', ['name' => 'Unassigned Timeline']);
        $this->assertDatabaseMissing('events', ['name' => 'Unassigned Event']);
        $this->assertDatabaseMissing('themes', ['name' => 'Unassigned Theme']);
    }

    public function test_standalone_project_import_reuses_global_genres_without_creating_shared_records(): void
    {
        $standaloneNovel = Novel::create([
            'user_id' => $this->user->id,
            'title' => 'Standalone Novel',
            'slug' => 'standalone-novel',
            'author_name' => 'Independent Author',
        ]);
        $globalGenre = Genre::create([
            'franchise_id' => null,
            'name' => 'Mystery',
            'slug' => 'mystery',
        ]);
        $importService = app(ImportService::class);

        $importService->importProject($standaloneNovel, [
            'genres' => [['name' => 'Mystery']],
        ]);

        $this->assertDatabaseHas('novel_genres', [
            'novel_id' => $standaloneNovel->id,
            'genre_id' => $globalGenre->id,
        ]);

        try {
            $importService->importProject($standaloneNovel, [
                'genres' => [['name' => 'Unlisted Shared Genre']],
            ]);
            static::fail('Expected importing a missing global genre into a standalone novel to fail.');
        } catch (\InvalidArgumentException $exception) {
            static::assertSame(
                'Cannot import a genre into a standalone novel unless it already exists globally.',
                $exception->getMessage(),
            );
        }

        $this->assertDatabaseMissing('genres', ['name' => 'Unlisted Shared Genre']);
    }

    public function test_project_archive_validation_rejects_malformed_record_collections(): void
    {
        $importService = app(ImportService::class);
        $malformedCollections = [
            ['chapters' => 'not-a-list'],
            ['chapters' => [['title' => 'Chapter', 'scenes' => 'not-a-list']]],
            ['chapters' => ['not-an-object']],
            ['timelines' => [['name' => 'Timeline', 'events' => 'not-a-list']]],
            ['characters' => [['name' => ['not-a-string']]]],
            [
                'characters' => [[
                    'name' => 'Character',
                    'relationships' => [[
                        'related_character_name' => 'Missing Character',
                        'type' => 'ally',
                    ]],
                ]],
            ],
            [
                'characters' => [[
                    'name' => 'Character',
                    'profile' => ['setting' => ['setting_type' => 'Building']],
                ]],
            ],
            ['themes' => 'not-a-list'],
            ['genres' => [['name' => ['not-a-string']]]],
            ['story_arcs' => [['name' => 'Arc', 'characters' => 'not-a-list']]],
            ['novel' => ['title' => 'Valid Novel', 'subtitle' => ['not-a-string']]],
            ['storylines' => [['title' => 'Storyline', 'sort_order' => ['not-an-integer']]]],
            [
                'timelines' => [
                    ['name' => 'Timeline', 'events' => [['event_name' => 'Event', 'sort_order' => ['not-an-integer']]]],
                ],
            ],
            ['plot_points' => [['title' => 'Plot point', 'sort_order' => ['not-an-integer']]]],
            [
                'chapters' => [['title' => 'Only Chapter']],
                'characters' => [['name' => 'Character', 'first_chapter_index' => 1]],
            ],
        ];

        foreach ($malformedCollections as $malformedCollection) {
            $archive = array_merge([
                'format_version' => '1.0',
                'novel' => ['title' => 'Valid Novel'],
            ], $malformedCollection);

            $validation = $importService->validateProjectJson(json_encode($archive, JSON_THROW_ON_ERROR));

            static::assertFalse($validation['valid']);
            static::assertStringContainsString('Malformed project data:', $validation['error']);
        }
    }

    public function test_malformed_project_data_is_rejected_before_replace_import_changes_data(): void
    {
        $existingChapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Keep This Chapter',
            'slug' => 'keep-this-chapter',
            'sort_order' => 1,
        ]);

        try {
            app(ImportService::class)->importProject(
                $this->novel,
                ['chapters' => 'not-a-list'],
                ['mode' => 'replace'],
            );
            static::fail('Expected malformed project data to be rejected.');
        } catch (\InvalidArgumentException $exception) {
            static::assertStringContainsString('Malformed project data:', $exception->getMessage());
        }

        $this->assertDatabaseHas('chapters', [
            'id' => $existingChapter->id,
            'deleted_at' => null,
        ]);

        $projectData = [
            'novel' => ['title' => 'Imported Novel'],
            'storylines' => [[
                'title' => 'Unsafe Color',
                'color' => 'red;background:url(//a.co)',
            ]],
        ];
        $archive = json_encode([
            'format_version' => '1.0',
            ...$projectData,
        ], JSON_THROW_ON_ERROR);
        $validation = app(ImportService::class)->validateProjectJson($archive);

        static::assertFalse($validation['valid']);
        static::assertStringContainsString(
            'Malformed project data:',
            (string) ($validation['error'] ?? ''),
        );

        try {
            app(ImportService::class)->importProject(
                $this->novel,
                $projectData,
                ['mode' => 'replace'],
            );
            static::fail('Expected import with an unsafe storyline color to fail.');
        } catch (\InvalidArgumentException $exception) {
            static::assertStringContainsString('Malformed project data:', $exception->getMessage());
        }

        $this->assertDatabaseHas('chapters', [
            'id' => $existingChapter->id,
            'deleted_at' => null,
        ]);
        $this->assertDatabaseHas('novels', [
            'id' => $this->novel->id,
            'title' => 'Starlight Odyssey',
        ]);
        $this->assertDatabaseMissing('storylines', [
            'novel_id' => $this->novel->id,
            'title' => 'Unsafe Color',
        ]);
    }

    public function test_replace_import_removes_stale_novel_associations(): void
    {
        $character = Character::create([
            'franchise_id' => $this->franchise->id,
            'name' => 'Stale Character',
            'status' => 'active',
        ]);
        $setting = Setting::create([
            'franchise_id' => $this->franchise->id,
            'name' => 'Stale Setting',
            'slug' => 'stale-setting',
            'setting_type' => 'Planet',
        ]);
        $storyline = Storyline::create([
            'novel_id' => $this->novel->id,
            'title' => 'Stale Storyline',
            'sort_order' => 1,
        ]);

        $this->novel->characters()->attach($character);
        $this->novel->settings()->attach($setting);

        app(ImportService::class)->importProject($this->novel, [], ['mode' => 'replace']);

        $this->assertDatabaseMissing('novel_characters', [
            'novel_id' => $this->novel->id,
            'character_id' => $character->id,
        ]);
        $this->assertDatabaseMissing('novel_settings', [
            'novel_id' => $this->novel->id,
            'setting_id' => $setting->id,
        ]);
        $this->assertDatabaseMissing('storylines', [
            'id' => $storyline->id,
        ]);
    }

    public function test_replace_import_deletes_chapters_across_query_chunks(): void
    {
        $now = now();
        $chapters = [];

        for ($chapter = 1; $chapter <= 1001; $chapter++) {
            $chapters[] = [
                'novel_id' => $this->novel->id,
                'title' => "Chapter {$chapter}",
                'slug' => "chapter-{$chapter}",
                'sort_order' => $chapter,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($chapters, 100) as $chunk) {
            DB::table('chapters')->insert($chunk);
        }

        app(ImportService::class)->importProject($this->novel, [], ['mode' => 'replace']);

        $remainingChapters = Chapter::query()
            ->withTrashed()
            ->where('novel_id', $this->novel->id)
            ->whereNull('deleted_at')
            ->count();

        static::assertSame(0, $remainingChapters);
    }
}
