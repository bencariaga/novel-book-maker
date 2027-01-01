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

class WorkspacePremiseTest extends TestCase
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



    public function test_workspace_livewire_can_save_all_premise_stages(): void
    {
        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('setTab', 'premise')
            ->assertSet('activeTab', 'premise')
            ->assertSee('Premise', false)
            ->assertSee('Stage 1: Logline & One-Sentence Premise', false)
            ->assertSee('wire:model.live.debounce.1000ms="premiseOneSentence"', false)
            ->assertSee('wire:blur="autoSavePremise"', false)
            ->assertSee('wire:click="savePremise"', false)
            ->set(
                'premiseOneSentence',
                'When an apprentice cartographer discovers a forged coastline, '
                . 'she must navigate uncharted reefs or let her civilization fall.',
            )
            ->set(
                'premiseOneParagraph',
                'A dedicated cartographer discovers anomalies in royal maps. '
                . 'She embarks on a dangerous ocean voyage with a rogue crew. '
                . 'At the outer barrier, they encounter ancient ruins. '
                . 'After surviving betrayal, she returns with proof, forcing the empire into a new maritime age.',
            )
            ->set(
                'premiseOnePage',
                'The complete one-page synopsis detailing the 3-act narrative arc, '
                . 'character motives, turning points, and thematic resonance.',
            )
            ->set(
                'fullSynopsis',
                'Exhaustive master plot breakdown detailing character emotional journeys, '
                . 'lore rules, magic system constraints, and subplots.',
            )
            ->call('savePremise')
            ->assertHasNoErrors();

        $this->novel->refresh();
        $premiseOneSentence = $this->novel->premise_one_sentence;
        $premiseOneParagraph = $this->novel->premise_one_paragraph;
        $premiseOnePage = $this->novel->premise_one_page;
        $fullSynopsis = $this->novel->full_synopsis;
        static::assertNotNull($premiseOneSentence);
        static::assertNotNull($premiseOneParagraph);
        static::assertNotNull($premiseOnePage);
        static::assertNotNull($fullSynopsis);
        static::assertStringContainsString('apprentice cartographer', $premiseOneSentence);
        static::assertStringContainsString('dangerous ocean voyage', $premiseOneParagraph);
        static::assertStringContainsString('one-page synopsis', $premiseOnePage);
        static::assertStringContainsString('Exhaustive master plot', $fullSynopsis);

        $component
            ->set('premiseOneSentence', str_repeat('x', 10_001))
            ->call('savePremise')
            ->assertHasErrors(['premiseOneSentence'])
            ->assertSee('10000 characters');

        $this->novel->refresh();
        $premiseOneSentence = $this->novel->premise_one_sentence;
        static::assertNotNull($premiseOneSentence);
        static::assertStringContainsString('apprentice cartographer', $premiseOneSentence);
    }



    public function test_workspace_livewire_auto_saves_premise_on_stage_switching(): void
    {
        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('setTab', 'premise')
            ->assertSet('activeTab', 'premise')
            ->set('premiseOneSentence', 'Original logline before switching')
            ->call('setPremiseStage', '2')
            ->assertSet('premiseStage', '2')
            ->assertSee('Stage 2: One-Paragraph Story Summary')
            ->assertHasNoErrors();

        $this->novel->refresh();
        static::assertSame('Original logline before switching', $this->novel->premise_one_sentence);
    }



    public function test_editing_earlier_premise_stage_does_not_overwrite_downstream_stages(): void
    {
        $this->novel->update([
            'premise_one_sentence' => 'Initial sentence',
            'premise_one_paragraph' => 'Initial paragraph',
            'premise_one_page' => 'Initial one-page synopsis',
            'full_synopsis' => 'Initial full breakdown',
        ]);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('premiseOneSentence', 'Updated only the sentence hook')
            ->call('autoSavePremise')
            ->assertHasNoErrors();

        $this->novel->refresh();
        static::assertSame('Updated only the sentence hook', $this->novel->premise_one_sentence);
        static::assertSame('Initial paragraph', $this->novel->premise_one_paragraph);
        static::assertSame('Initial one-page synopsis', $this->novel->premise_one_page);
        static::assertSame('Initial full breakdown', $this->novel->full_synopsis);
    }



    public function test_premise_updates_do_not_modify_existing_chapters_or_scenes(): void
    {
        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Prologue',
            'slug' => 'prologue',
            'sort_order' => 1,
        ]);

        $scene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Opening Scene',
            'content' => 'Untouched scene manuscript text.',
            'sort_order' => 1,
        ]);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('premiseOneSentence', 'A brand new premise')
            ->call('savePremise');

        $scene->refresh();
        $chapter->refresh();

        static::assertSame('Untouched scene manuscript text.', $scene->content);
        static::assertSame('Prologue', $chapter->title);
    }



    public function test_unauthorized_user_cannot_access_or_update_novel_premise(): void
    {
        $this
            ->actingAs($this->otherUser)
            ->get(route('novels.write', $this->novel))
            ->assertForbidden();
    }
}
