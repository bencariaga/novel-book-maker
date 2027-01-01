<?php

declare(strict_types=1);

namespace Tests\Feature\Worldbuilding;

use App\Livewire\Pages\Novels\Workspace;
use App\Models\Character;
use App\Models\Franchise;
use App\Models\Novel;
use App\Models\PersonalityTrait;
use App\Models\User;
use App\Models\WorldbuildingCategory;
use App\Models\WorldbuildingElement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class WorldbuildingChartAndPersonalityTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private User $otherUser;

    private Novel $novel;

    private Character $character;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->createOne();
        $this->otherUser = User::factory()->createOne();
        $franchise = Franchise::query()->create([
            'user_id' => $this->user->id,
            'name' => 'The Cinder Atlas',
            'slug' => 'the-cinder-atlas',
        ]);
        $this->novel = Novel::query()->create([
            'franchise_id' => $franchise->id,
            'title' => 'A Map of Quiet Fires',
            'slug' => 'a-map-of-quiet-fires',
            'author_name' => 'Test Author',
        ]);
        $this->character = Character::query()->create([
            'franchise_id' => $franchise->id,
            'name' => 'Mira',
            'status' => 'active',
        ]);
        $this->novel->characters()->attach($this->character->id, ['role' => 'Protagonist']);
    }

    public function test_worldbuilding_relationship_indexes_use_database_safe_names(): void
    {
        foreach ([
            'worldbuilding_relationships' => ['element_id', 'related_element_id'],
            'worldbuilding_category_links' => ['category_id', 'related_category_id'],
        ] as $table => $columns) {
            $index = collect(Schema::getIndexes($table))->first(
                static fn (array $candidate): bool => $candidate['unique'] && $candidate['columns'] === $columns,
            );

            $this->assertNotNull($index);
            $this->assertLessThanOrEqual(64, strlen($index['name']));
        }
    }

    public function test_worldbuilding_creation_dialogs_open_from_their_actions_and_reset_stale_state(): void
    {
        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'world')
            ->set('worldMode', 'roster')
            ->set('settingName', 'Stale Location')
            ->set('settingSummary', 'Stale summary')
            ->call('openNewSettingModal')
            ->assertSet('showNewSettingModal', true)
            ->assertSet('settingName', '')
            ->assertSet('settingSummary', '')
            ->assertSee('id="new-setting-dialog"', false)
            ->call('setWorldMode', 'chart')
            ->assertSee('id="new-setting-dialog"', false)
            ->set('showNewSettingModal', false)
            ->set('newWorldEntityType', 'item')
            ->set('newWorldEntityName', 'Stale Record')
            ->set('newWorldEntityDescription', 'Stale description')
            ->call('openNewWorldEntityModal')
            ->assertSet('showNewWorldEntityModal', true)
            ->assertSet('newWorldEntityType', 'culture')
            ->assertSet('newWorldEntityName', '')
            ->assertSet('newWorldEntityDescription', '')
            ->assertSee('id="new-world-entity-dialog"', false)
            ->call('setWorldMode', 'roster')
            ->assertSee('id="new-world-entity-dialog"', false)
            ->set('showNewWorldEntityModal', false)
            ->call('setWorldMode', 'chart')
            ->call('startCreatingWorldElement')
            ->assertSet('showWorldElementForm', true)
            ->assertSee('id="new-world-element-dialog"', false)
            ->assertSee('role="dialog"', false);
    }

    public function test_chart_elements_are_searchable_and_keep_real_styled_relationships(): void
    {
        $naturalLaws = WorldbuildingCategory::query()->where('slug', 'natural_laws')->firstOrFail();
        $continents = WorldbuildingCategory::query()->where('slug', 'continents')->firstOrFail();

        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'world')
            ->set('worldMode', 'chart')
            ->call('setWorldChartView', 'graph')
            ->assertSee('World Creation Chart')
            ->assertSee('Worldbuilding overview')
            ->assertSee('Existing Lore Roster')
            ->assertSee('Creation / Beginning')
            ->assertSee('Geography')
            ->assertSee('Gods?')
            ->set('worldElementCategoryId', $naturalLaws->id)
            ->set('worldElementName', 'The Quiet Law')
            ->set('worldElementDescription', 'Sound cannot cross the western divide.')
            ->call('saveWorldElement')
            ->assertHasNoErrors();

        $first = WorldbuildingElement::query()->where('name', 'The Quiet Law')->firstOrFail();

        $component
            ->call('startCreatingWorldElement')
            ->set('worldElementCategoryId', $continents->id)
            ->set('worldElementName', 'The Glassward')
            ->set('worldElementDescription', 'A continent broken by the old sea.')
            ->call('saveWorldElement')
            ->assertHasNoErrors();

        $second = WorldbuildingElement::query()->where('name', 'The Glassward')->firstOrFail();
        $component
            ->set('selectedWorldElementId', $first->id)
            ->set('worldRelatedElementId', $second->id)
            ->set('worldRelationshipStyle', 'dashed')
            ->call('connectWorldElements')
            ->assertHasNoErrors()
            ->set('selectedWorldElementId', $second->id)
            ->set('worldRelatedElementId', $first->id)
            ->set('worldRelationshipStyle', 'solid')
            ->call('connectWorldElements')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('worldbuilding_relationships', 1);
        $this->assertDatabaseHas('worldbuilding_relationships', [
            'element_id' => min($first->id, $second->id),
            'related_element_id' => max($first->id, $second->id),
            'style' => 'dashed',
        ]);

        $component
            ->call('setWorldChartView', 'grid')
            ->set('selectedWorldElementId', $first->id)
            ->set('worldRelatedElementId', $first->id)
            ->call('connectWorldElements')
            ->assertHasErrors(['worldRelatedElementId'])
            ->set('selectedWorldElementId', $first->id)
            ->set('worldRelatedElementId', $second->id)
            ->call('connectWorldElements')
            ->assertHasNoErrors()
            ->set('selectedWorldElementId', null)
            ->set('worldSearch', 'Quiet Law')
            ->set('worldChartPillar', 'geography')
            ->assertSee('The Quiet Law')
            ->assertDontSee('The Glassward')
            ->set('worldSearch', '')
            ->call('setWorldChartView', 'graph')
            ->assertSee('The Quiet Law')
            ->assertSee('The Glassward')
            ->assertSee('Secondary/cross-pillar')
            ->call('deleteWorldElement', $first->id)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('worldbuilding_elements', ['id' => $first->id]);
        $this->assertDatabaseCount('worldbuilding_relationships', 0);
    }

    public function test_chart_relationships_are_scoped_to_the_current_novel(): void
    {
        $category = WorldbuildingCategory::query()->where('slug', 'laws')->firstOrFail();
        $first = $this->novel->worldbuildingElements()->create([
            'category_id' => $category->id,
            'name' => 'Local law',
        ]);
        $otherNovel = Novel::query()->create([
            'franchise_id' => $this->novel->franchise_id,
            'title' => 'Another Atlas',
            'slug' => 'another-atlas',
            'author_name' => 'Test Author',
        ]);
        $other = $otherNovel->worldbuildingElements()->create([
            'category_id' => $category->id,
            'name' => 'Out-of-scope law',
        ]);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'world')
            ->set('worldMode', 'chart')
            ->set('selectedWorldElementId', $first->id)
            ->set('worldRelatedElementId', $other->id)
            ->set('worldRelationshipStyle', 'solid')
            ->call('connectWorldElements')
            ->assertHasErrors(['worldRelatedElementId']);

        $this->assertDatabaseCount('worldbuilding_relationships', 0);
    }

    public function test_character_frameworks_are_independent_and_mbti_type_is_derived(): void
    {
        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'characters')
            ->call('selectCharacter', $this->character->id)
            ->call('setCharacterSubTab', 'personality')
            ->assertSee('Personality Classification Method')
            ->assertSee('Mira’s personality workspace')
            ->assertSee('Expected Personality')
            ->assertSee('Personality Trait Palette')
            ->set('personalityFramework.mbti_energy', 'E')
            ->set('personalityFramework.mbti_information', 'N')
            ->set('personalityFramework.mbti_decision', 'T')
            ->set('personalityFramework.mbti_lifestyle', 'J')
            ->set('personalityFramework.enneagram_type', 4)
            ->set('personalityFramework.enneagram_wing', 5)
            ->set('personalityFramework.enneagram_motivations', 'To make meaning through original work.')
            ->set('personalityFramework.big_five_openness', 88)
            ->set('personalityFramework.big_five_openness_notes', 'Seeks unfamiliar forms of art.')
            ->set('personalityFramework.big_five_neuroticism', 30)
            ->set('personalityFramework.tki_collaborating', 73)
            ->set('personalityFramework.tki_assertiveness', 62)
            ->set('personalityFramework.tki_cooperativeness', 91)
            ->set('personalityFramework.tki_examples', 'Negotiates when the stakes are shared.')
            ->set('personalityFramework.expected_strengths', 'Brave, but considerate.')
            ->set('personalityFramework.expected_changes', 'Learns to accept help.')
            ->set('charPersonalityOverview', 'Quietly curious and determined.')
            ->call('saveCharacterPersonality')
            ->assertHasNoErrors()
            ->assertSee('ENTJ');

        $personality = $this->character->refresh()->personality;
        static::assertSame('E', $personality->mbti_energy);
        static::assertSame('J', $personality->mbti_lifestyle);
        static::assertSame(4, $personality->enneagram_type);
        static::assertSame(5, $personality->enneagram_wing);
        static::assertSame(88, $personality->big_five_openness);
        static::assertNull($personality->big_five_conscientiousness);
        static::assertSame(73, $personality->tki_collaborating);
        static::assertSame(62, $personality->tki_assertiveness);
        static::assertSame('Learns to accept help.', $personality->expected_changes);

        foreach (['E', 'I'] as $energy) {
            foreach (['S', 'N'] as $information) {
                foreach (['T', 'F'] as $decision) {
                    foreach (['J', 'P'] as $lifestyle) {
                        $type = $energy . $information . $decision . $lifestyle;
                        $component
                            ->set('personalityFramework.mbti_energy', $energy)
                            ->set('personalityFramework.mbti_information', $information)
                            ->set('personalityFramework.mbti_decision', $decision)
                            ->set('personalityFramework.mbti_lifestyle', $lifestyle)
                            ->call('saveCharacterPersonality')
                            ->assertHasNoErrors()
                            ->assertSee($type);
                    }
                }
            }
        }
    }

    public function test_trait_palette_supports_global_and_custom_vocabulary_without_duplicate_assignments(): void
    {
        $brave = PersonalityTrait::query()->whereNull('franchise_id')->where('name', 'brave')->firstOrFail();
        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'characters')
            ->call('selectCharacter', $this->character->id)
            ->call('setCharacterSubTab', 'personality')
            ->set('traitSearch', 'brave')
            ->assertSee('brave')
            ->call('addPersonalityTrait', $brave->id)
            ->call('addPersonalityTrait', $brave->id)
            ->set('newPersonalityTraitName', 'thoughtful')
            ->set('newPersonalityTraitCategory', 'intellectual')
            ->call('createPersonalityTrait')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('character_traits', 2);
        $this->assertDatabaseHas('personality_traits', [
            'franchise_id' => $this->novel->franchise_id,
            'name' => 'thoughtful',
            'category' => 'intellectual',
            'is_custom' => true,
        ]);

        $assignment = $this->character->traits()->where('personality_trait_id', $brave->id)->firstOrFail();
        $component
            ->set("traitAssignmentNotes.{$assignment->id}", 'Brave when protecting a friend.')
            ->set("traitAssignmentPolarity.{$assignment->id}", 'Positive')
            ->call('savePersonalityTraitDetails', $assignment->id)
            ->assertHasNoErrors()
            ->call('removePersonalityTrait', $assignment->id)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('character_traits', ['id' => $assignment->id]);
        $this->assertDatabaseHas('character_traits', [
            'character_id' => $this->character->id,
            'notes' => null,
        ]);
    }

    public function test_personality_and_world_chart_mutations_require_novel_ownership(): void
    {
        $this->actingAs($this->otherUser)
            ->get(route('novels.write', $this->novel))
            ->assertForbidden();

        $this->assertDatabaseCount('worldbuilding_elements', 0);
        $this->assertDatabaseMissing('character_personalities', ['character_id' => $this->character->id]);
    }

    public function test_standalone_novel_custom_vocabulary_is_owned_by_its_author(): void
    {
        $novel = Novel::query()->create([
            'user_id' => $this->user->id,
            'title' => 'A Borrowed Sky',
            'slug' => 'a-borrowed-sky',
            'author_name' => 'Test Author',
        ]);
        $character = Character::query()->create([
            'franchise_id' => $this->novel->franchise_id,
            'name' => 'Ilyan',
            'status' => 'active',
        ]);
        $novel->characters()->attach($character->id, ['role' => 'Protagonist']);

        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $novel])
            ->set('activeTab', 'characters')
            ->call('selectCharacter', $character->id)
            ->call('setCharacterSubTab', 'personality')
            ->set('newPersonalityTraitName', 'cloud-minded')
            ->set('newPersonalityTraitCategory', 'intellectual')
            ->call('createPersonalityTrait')
            ->assertHasNoErrors()
            ->assertSee('cloud-minded');

        $this->assertDatabaseHas('personality_traits', [
            'user_id' => $this->user->id,
            'franchise_id' => null,
            'name' => 'cloud-minded',
            'is_custom' => true,
        ]);

        $otherNovel = Novel::query()->create([
            'user_id' => $this->otherUser->id,
            'title' => 'The Distant Bell',
            'slug' => 'the-distant-bell',
            'author_name' => 'Another Author',
        ]);
        $otherFranchise = Franchise::query()->create([
            'user_id' => $this->otherUser->id,
            'name' => 'The Other Atlas',
            'slug' => 'the-other-atlas',
        ]);
        $otherCharacter = Character::query()->create([
            'franchise_id' => $otherFranchise->id,
            'name' => 'Sera',
            'status' => 'active',
        ]);
        $otherNovel->characters()->attach($otherCharacter->id, ['role' => 'Protagonist']);

        Livewire::actingAs($this->otherUser)
            ->test(Workspace::class, ['novel' => $otherNovel])
            ->set('activeTab', 'characters')
            ->call('selectCharacter', $otherCharacter->id)
            ->call('setCharacterSubTab', 'personality')
            ->assertDontSee('cloud-minded');
    }
}
