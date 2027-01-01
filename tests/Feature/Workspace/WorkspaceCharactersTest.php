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

class WorkspaceCharactersTest extends TestCase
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


    public function test_workspace_livewire_can_create_and_select_character(): void
    {
        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('newCharacterName', 'Kaelen Drake')
            ->set('newCharacterRole', 'Rogue Navigator')
            ->set('newCharacterSignificance', 'Main')
            ->set('newCharacterSummary', 'A skilled navigator who knows forbidden channels.')
            ->call('createCharacter')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('characters', [
            'franchise_id' => $this->novel->franchise_id,
            'name' => 'Kaelen Drake',
        ]);

        $character = Character::query()->where('name', 'Kaelen Drake')->first();
        static::assertNotNull($character);

        $this->assertDatabaseHas('novel_characters', [
            'novel_id' => $this->novel->id,
            'character_id' => $character->id,
            'role' => 'Rogue Navigator',
        ]);
    }


    public function test_character_tab_lists_pov_and_non_pov_appearances_without_lazy_loading(): void
    {
        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'POV Chapter',
            'slug' => 'pov-chapter',
            'sort_order' => 1,
        ]);
        $character = Character::create([
            'franchise_id' => $this->franchise->id,
            'name' => 'POV Character',
            'status' => 'active',
        ]);
        $this->novel->characters()->attach($character->id, [
            'role' => 'Lead',
            'significance' => 'Main',
        ]);
        $scene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'POV Scene',
            'pov_character_id' => $character->id,
            'sort_order' => 1,
        ]);
        $scene->characters()->attach($character->id);
        $nonPovScene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Ensemble Scene',
            'sort_order' => 2,
        ]);
        $nonPovScene->characters()->attach($character->id);

        $inactiveData = app(CharacterWorkspaceQuery::class)->forWorkspace(
            $this->novel,
            'premise',
            'all',
            '',
            null,
            false,
        );
        static::assertCount(0, $inactiveData['characters']);
        static::assertCount(0, $inactiveData['characterAppearanceScenes']);
        static::assertCount(0, $inactiveData['franchiseCharacters']);

        $characterData = app(CharacterWorkspaceQuery::class)->forWorkspace(
            $this->novel,
            'characters',
            'all',
            'POV',
            $character->id,
            false,
        );
        static::assertCount(1, $characterData['characters']);
        static::assertSame($character->id, $characterData['selectedCharacter']?->id);
        static::assertSame(2, (int) $characterData['characterAppearanceCounts']->get($character->id));
        static::assertSame(
            [$scene->id, $nonPovScene->id],
            $characterData['characterAppearanceScenes']->pluck('id')->all(),
        );

        $fallbackData = app(CharacterWorkspaceQuery::class)->forWorkspace(
            $this->novel,
            'characters',
            'all',
            'No matching cast member',
            $character->id,
            false,
        );
        static::assertCount(0, $fallbackData['characters']);
        static::assertSame($character->id, $fallbackData['selectedCharacter']?->id);
        static::assertSame(
            [$scene->id, $nonPovScene->id],
            $fallbackData['characterAppearanceScenes']->pluck('id')->all(),
        );

        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'characters')
            ->call('selectCharacter', $character->id)
            ->call('setCharacterSubTab', 'appearances')
            ->assertSee('2 scene appearances')
            ->assertSee('POV Chapter')
            ->assertSee('POV Scene')
            ->assertSee('Scenes where POV Character appears')
            ->assertSee('Ensemble Scene')
            ->assertSee('Appears')
            ->assertSee('Status:')
            ->assertSee('Open in Editor')
            ->assertSee('wire:click="selectScene(' . $scene->id . ', ', false)
            ->assertDontSee('No scene appearances recorded');

        $component
            ->call('selectScene', $scene->id)
            ->assertSet('selectedSceneId', $scene->id)
            ->assertSet('selectedChapterId', $chapter->id);

        $emptyCharacter = Character::create([
            'franchise_id' => $this->franchise->id,
            'name' => 'No POV Character',
            'status' => 'active',
        ]);
        $this->novel->characters()->attach($emptyCharacter->id, [
            'role' => 'Supporting',
            'significance' => 'Supporting',
        ]);

        $component
            ->call('selectCharacter', $emptyCharacter->id)
            ->call('setCharacterSubTab', 'appearances')
            ->assertSee('No scene appearances recorded for No POV Character yet.')
            ->assertSee('Add character appearances from the Manuscript Editor scene inspector.');
    }


    public function test_workspace_livewire_can_save_character_identity_and_profile(): void
    {
        $character = Character::create([
            'franchise_id' => $this->novel->franchise_id,
            'name' => 'Vesper Quinn',
            'status' => 'active',
        ]);

        $this->novel->characters()->attach($character->id, [
            'role' => 'Protagonist',
            'significance' => 'Main',
        ]);

        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'characters')
            ->call('selectCharacter', $character->id)
            ->call('setCharacterSubTab', 'identity')
            ->assertSee('Display Name')
            ->assertSee('Full Legal / Canon Name')
            ->assertSee('Alias / Moniker')
            ->assertSee('Role in this Novel')
            ->assertSee('Save Identity')
            ->assertSee('Bio')
            ->assertSee('wire:model.defer="charEditName"', false)
            ->assertSee('wire:model.defer="charEditFullName"', false)
            ->assertSee('wire:model.defer="charEditRole"', false)
            ->assertSee('wire:click="saveCharacterIdentity"', false)
            ->set('charEditName', '')
            ->set('charEditRole', '')
            ->call('saveCharacterIdentity')
            ->assertHasErrors(['charEditName', 'charEditRole'])
            ->set('charEditName', 'Vesper Quinn')
            ->set('charEditFullName', 'Vespera Cordelia Quinn')
            ->set('charEditAlias', 'The Ash Star')
            ->set('charEditRole', 'Chief Astrologer')
            ->set('charEditSignificance', 'Main')
            ->set('charEditAge', '31')
            ->set('charEditGender', 'Female')
            ->set('charEditBio', 'Born during the Great Alignment.')
            ->call('saveCharacterIdentity')
            ->assertHasNoErrors();

        $character->refresh();
        static::assertSame('Vespera Cordelia Quinn', $character->full_name);
        static::assertSame('The Ash Star', $character->alias);
        static::assertSame('Born during the Great Alignment.', $character->profile->bio);
        static::assertSame('31', $character->profile->age);

        $pivot = $this->novel->characters()->where('characters.id', $character->id)->first()?->pivot;
        static::assertSame('Chief Astrologer', $pivot?->role);
    }


    public function test_workspace_livewire_can_save_character_personality(): void
    {
        $character = Character::create([
            'franchise_id' => $this->novel->franchise_id,
            'name' => 'Thorne',
            'status' => 'active',
        ]);
        $this->novel->characters()->attach($character->id, ['role' => 'Antagonist']);

        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'characters')
            ->call('selectCharacter', $character->id)
            ->call('setCharacterSubTab', 'personality')
            ->assertSee('Capture how Thorne thinks')
            ->assertSee('Personality Overview')
            ->assertSee('Temperament')
            ->assertSee('Emotional Patterns')
            ->assertSee('Mannerisms')
            ->assertSee('Speech Habits')
            ->assertSee('wire:model.defer="charPersonalityOverview"', false)
            ->assertSee('wire:model.defer="charPersonalityTemperament"', false)
            ->assertSee('wire:model.defer="charPersonalityMannerisms"', false)
            ->assertSee('wire:click="saveCharacterPersonality"', false)
            ->set('charPersonalityOverview', 'Calculating, quiet, observant.')
            ->set('charPersonalityTemperament', 'Rarely raises voice; lashes out via proxies.')
            ->set('charPersonalityMannerisms', 'Taps brass coin against knuckles when impatient.')
            ->call('saveCharacterPersonality')
            ->assertHasNoErrors();

        $character->refresh();
        static::assertNotNull($character->personality);
        static::assertSame('Calculating, quiet, observant.', $character->personality->overview);
        static::assertSame('Taps brass coin against knuckles when impatient.', $character->personality->mannerisms);
    }


    public function test_workspace_livewire_can_manage_character_motivations(): void
    {
        $character = Character::create([
            'franchise_id' => $this->novel->franchise_id,
            'name' => 'Lyra',
            'status' => 'active',
        ]);
        $this->novel->characters()->attach($character->id, ['role' => 'Protagonist']);

        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'characters')
            ->call('selectCharacter', $character->id)
            ->call('setCharacterSubTab', 'motivations')
            ->assertSee('Add Motivational')
            ->assertSee('No concrete goals recorded.')
            ->assertSee('No desires recorded.')
            ->assertSee('No fears recorded.')
            ->assertSee('No strengths or flaws recorded.')
            ->assertSee('wire:model="newMotivationType"', false)
            ->assertSee('wire:model.defer="newMotivationTitle"', false)
            ->assertSee('wire:model.defer="newMotivationDescription"', false)
            ->assertSee('wire:click="addCharacterMotivation"', false)
            ->set('newMotivationTitle', '')
            ->call('addCharacterMotivation')
            ->assertHasErrors(['newMotivationTitle'])
            ->set('newMotivationType', 'goal')
            ->set('newMotivationTitle', 'Reach the Sunken Citadel')
            ->set('newMotivationDescription', 'Before the solstice eclipse.')
            ->call('addCharacterMotivation')
            ->set('newMotivationType', 'fear')
            ->set('newMotivationTitle', 'Drowning in enclosed waters')
            ->call('addCharacterMotivation')
            ->assertHasNoErrors()
            ->assertSee('Reach the Sunken Citadel')
            ->assertSee('Before the solstice eclipse.')
            ->assertSee('Drowning in enclosed waters');

        $this->assertDatabaseHas('character_goals', [
            'character_id' => $character->id,
            'title' => 'Reach the Sunken Citadel',
        ]);

        $this->assertDatabaseHas('character_fears', [
            'character_id' => $character->id,
            'title' => 'Drowning in enclosed waters',
        ]);

        $goal = $character->goals()->first();

        // Test deletion of motivation factor
        $component->call('deleteCharacterMotivation', 'goal', $goal->id)->assertDontSee('Reach the Sunken Citadel');

        $this->assertDatabaseMissing('character_goals', ['id' => $goal->id]);
    }


    public function test_workspace_livewire_can_manage_character_arcs(): void
    {
        $character = Character::create([
            'franchise_id' => $this->novel->franchise_id,
            'name' => 'Garrick',
            'status' => 'active',
        ]);
        $this->novel->characters()->attach($character->id, ['role' => 'Knight']);

        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'characters')
            ->call('selectCharacter', $character->id)
            ->call('setCharacterSubTab', 'arcs')
            ->assertSet('characterSubTab', 'arcs')
            ->assertSet('newArcStage', 'Introduction')
            ->assertSee('Add Character Arc')
            ->assertSee('Milestone Title')
            ->assertSee('Narrative Description')
            ->assertSee('Character Arc Timeline')
            ->assertSee('No character arc stages planned yet.')
            ->assertSee('wire:model="newArcStage"', false)
            ->assertSee('wire:model.defer="newArcTitle"', false)
            ->assertSee('wire:model.defer="newArcDescription"', false)
            ->assertSee('wire:click="addCharacterArc"', false)
            ->set('newArcTitle', '')
            ->call('addCharacterArc')
            ->assertHasErrors(['newArcTitle'])
            ->assertSee('text-rose-500', false)
            ->set('newArcStage', 'Introduction')
            ->set('newArcTitle', 'Blind Loyalty to the High Council')
            ->set('newArcDescription', 'Accepts orders without moral interrogation.')
            ->call('addCharacterArc')
            ->assertSee('Blind Loyalty to the High Council')
            ->assertSee('Accepts orders without moral interrogation.')
            ->set('newArcStage', 'Crisis')
            ->set('newArcTitle', 'Discovery of Council Treason')
            ->set('newArcDescription', 'Forced to choose between oath and innocent lives.')
            ->call('addCharacterArc')
            ->assertHasNoErrors()
            ->assertSee('Discovery of Council Treason')
            ->assertSee('wire:confirm="Delete this arc milestone?"', false);

        $this->assertDatabaseHas('character_arcs', [
            'character_id' => $character->id,
            'stage' => 'Introduction',
            'title' => 'Blind Loyalty to the High Council',
        ]);

        $this->assertDatabaseHas('character_arcs', [
            'character_id' => $character->id,
            'stage' => 'Crisis',
            'title' => 'Discovery of Council Treason',
        ]);

        $introductionArc = $character
            ->arcs()
            ->where('title', 'Blind Loyalty to the High Council')
            ->firstOrFail();
        $crisisArc = $character
            ->arcs()
            ->where('title', 'Discovery of Council Treason')
            ->firstOrFail();

        $component
            ->call('deleteCharacterArc', $introductionArc->id)
            ->assertDontSee('Blind Loyalty to the High Council')
            ->assertSee('Discovery of Council Treason');

        $component->call('deleteCharacterArc', $crisisArc->id)->assertSee('No character arc stages planned yet.');

        $this->assertDatabaseMissing('character_arcs', ['id' => $introductionArc->id]);
        $this->assertDatabaseMissing('character_arcs', ['id' => $crisisArc->id]);

        $unrelatedCharacter = Character::create([
            'franchise_id' => $this->novel->franchise_id,
            'name' => 'Unrelated Character',
            'status' => 'active',
        ]);
        $this->novel->characters()->attach($unrelatedCharacter->id, ['role' => 'Supporting']);
        $unrelatedArc = $unrelatedCharacter
            ->arcs()
            ->create([
                'title' => 'Unrelated arc',
                'stage' => 'Introduction',
            ]);

        $component->call('deleteCharacterArc', $unrelatedArc->id)->assertHasNoErrors();

        $this->assertDatabaseHas('character_arcs', ['id' => $unrelatedArc->id]);
    }


    public function test_workspace_links_existing_franchise_character_with_clear_feedback(): void
    {
        $character = Character::create([
            'franchise_id' => $this->franchise->id,
            'name' => 'Basilio',
            'status' => 'active',
        ]);

        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'characters')
            ->set('showAttachCharacterModal', true)
            ->assertSee('wire:loading.attr="disabled"', false)
            ->assertSee('wire:target="attachExistingCharacter"', false)
            ->assertSee('wire:loading.remove', false)
            ->assertSee('Linking character...', false)
            ->set('attachCharacterId', $character->id)
            ->call('attachExistingCharacter')
            ->assertHasNoErrors()
            ->assertSet('showAttachCharacterModal', false)
            ->assertSet('attachCharacterId', null)
            ->assertSet('selectedCharacterId', $character->id)
            ->assertSet('charEditName', 'Basilio')
            ->assertSet('saveNotification', "Character 'Basilio' linked to novel.")
            ->assertDispatched(
                'toast',
                message: "Character 'Basilio' linked to novel successfully.",
                type: 'success',
            )
            ->assertSee('Basilio');

        $this->assertDatabaseHas('novel_characters', [
            'novel_id' => $this->novel->id,
            'character_id' => $character->id,
            'role' => 'Supporting',
            'significance' => 'Supporting',
        ]);

        $component
            ->set('attachCharacterId', $character->id)
            ->call('attachExistingCharacter')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('novel_characters', 1);
    }


    public function test_workspace_livewire_can_link_character_relationships(): void
    {
        $char1 = Character::create([
            'franchise_id' => $this->novel->franchise_id,
            'name' => 'Rowan',
            'status' => 'active',
        ]);
        $char2 = Character::create([
            'franchise_id' => $this->novel->franchise_id,
            'name' => 'Silas',
            'status' => 'active',
        ]);

        $this->novel->characters()->attach([$char1->id, $char2->id]);

        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'characters')
            ->call('selectCharacter', $char1->id)
            ->call('setCharacterSubTab', 'relationships')
            ->assertSet('characterSubTab', 'relationships')
            ->assertSee('Link Cast')
            ->assertSee('Relationship')
            ->assertSee('No character-to-character relationships linked yet.')
            ->assertSee('wire:model="newRelRelatedCharacterId"', false)
            ->assertSee('wire:model.defer="newRelType"', false)
            ->assertSee('wire:model.defer="newRelDescription"', false)
            ->assertSee('wire:click="addCharacterRelationship"', false)
            ->assertSee('Silas')
            ->set('newRelRelatedCharacterId', $char2->id)
            ->set('newRelType', '')
            ->call('addCharacterRelationship')
            ->assertHasErrors(['newRelType'])
            ->assertSee('text-rose-500', false)
            ->set('newRelType', 'Estranged Mentor')
            ->set('newRelDescription', 'Parted ways during the Siege of Oakhaven.')
            ->call('addCharacterRelationship')
            ->assertHasNoErrors()
            ->assertSee('Estranged Mentor')
            ->assertSee('Parted ways during the Siege of Oakhaven.');

        $this->assertDatabaseHas('character_relationships', [
            'character_id' => $char1->id,
            'related_character_id' => $char2->id,
            'type' => 'Estranged Mentor',
        ]);

        $relationship = $char1
            ->relationships()
            ->where('related_character_id', $char2->id)
            ->firstOrFail();
        $component
            ->assertSee(
                'wire:click="deleteCharacterRelationship(' . $relationship->id . ')"',
                false,
            )
            ->call('deleteCharacterRelationship', $relationship->id)
            ->assertHasNoErrors()
            ->assertSee('No character-to-character relationships linked yet.');

        $this->assertDatabaseMissing('character_relationships', [
            'id' => $relationship->id,
        ]);
    }

}
