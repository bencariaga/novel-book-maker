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

class WorkspaceWorldbuildingTest extends TestCase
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


    public function test_workspace_livewire_can_create_and_manage_settings(): void
    {
        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('settingName', 'Solas Archipelago')
            ->set('settingType', 'Region')
            ->set('settingSummary', 'A chain of volcanic reef islands shrouded in sea fog.')
            ->set('settingDescription', 'Home to independent pirate conclaves and forgotten sunken shrines.')
            ->call('createSetting')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('settings', [
            'franchise_id' => $this->novel->franchise_id,
            'name' => 'Solas Archipelago',
            'setting_type' => 'Region',
        ]);

        $setting = Setting::query()->where('name', 'Solas Archipelago')->first();
        static::assertNotNull($setting);

        // Verify linked to novel
        $this->assertDatabaseHas('novel_settings', [
            'novel_id' => $this->novel->id,
            'setting_id' => $setting->id,
        ]);

        // Add setting attribute
        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('selectSetting', $setting->id)
            ->set('activeTab', 'world')
            ->call('setWorldCategory', 'settings')
            ->assertSee('Location Attributes')
            ->assertSee('No custom attributes recorded for this location yet.')
            ->assertSee('wire:model.defer="newAttributeName"', false)
            ->assertSee('wire:model.defer="newAttributeValue"', false)
            ->assertSee('wire:click="addSettingAttribute"', false)
            ->set('newAttributeName', '')
            ->call('addSettingAttribute')
            ->assertHasErrors(['newAttributeName'])
            ->set('newAttributeName', 'Climate')
            ->set('newAttributeValue', 'Tropical Monsoon')
            ->call('addSettingAttribute')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('setting_attributes', [
            'setting_id' => $setting->id,
            'attribute_name' => 'Climate',
            'attribute_value' => 'Tropical Monsoon',
        ]);

        $attribute = $setting
            ->attributes()
            ->where('attribute_name', 'Climate')
            ->firstOrFail();

        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'world')
            ->call('setWorldCategory', 'settings')
            ->call('selectSetting', $setting->id)
            ->assertSee('Climate')
            ->assertSee('Tropical Monsoon')
            ->assertSee('wire:click="deleteSettingAttribute(' . $attribute->id . ')"', false)
            ->call('deleteSettingAttribute', $attribute->id)
            ->assertDontSee('Tropical Monsoon');

        $this->assertDatabaseMissing('setting_attributes', ['id' => $attribute->id]);

        // Edit setting
        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('selectSetting', $setting->id)
            ->set('settingName', 'The Solas Archipelago Realm')
            ->call('updateSetting')
            ->assertHasNoErrors();

        $setting->refresh();
        static::assertSame('The Solas Archipelago Realm', $setting->name);

        $chapter = Chapter::create([
            'novel_id' => $this->novel->id,
            'title' => 'Scene at Solas',
            'slug' => 'scene-at-solas',
            'sort_order' => 1,
        ]);
        $scene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Harbor at Dawn',
            'setting_id' => $setting->id,
            'status' => 'draft',
            'word_count' => 240,
            'sort_order' => 1,
        ]);

        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'world')
            ->call('setWorldCategory', 'settings')
            ->call('selectSetting', $setting->id)
            ->assertSee('Manuscript Scenes Set')
            ->assertSee('Scene at Solas')
            ->assertSee('Harbor at Dawn')
            ->assertSee('Status: Draft')
            ->assertSee('240 words')
            ->assertSee('wire:click="selectScene(' . $scene->id . ', ', false)
            ->assertDontSee('No scenes currently set in');

        $component
            ->call('selectScene', $scene->id)
            ->assertSet('selectedSceneId', $scene->id)
            ->assertSet('selectedChapterId', $chapter->id);
    }


    public function test_workspace_livewire_can_link_and_unlink_franchise_settings(): void
    {
        $franchiseSetting = Setting::create([
            'franchise_id' => $this->novel->franchise_id,
            'name' => 'Old Capital of Vael',
            'slug' => 'old-capital-of-vael',
            'setting_type' => 'City',
        ]);

        // Link existing
        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('attachSettingId', $franchiseSetting->id)
            ->call('attachExistingSetting')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('novel_settings', [
            'novel_id' => $this->novel->id,
            'setting_id' => $franchiseSetting->id,
        ]);

        // Unlink setting from novel (does not delete canonical setting)
        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('detachSetting', $franchiseSetting->id)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('novel_settings', [
            'novel_id' => $this->novel->id,
            'setting_id' => $franchiseSetting->id,
        ]);

        $this->assertDatabaseHas('settings', [
            'id' => $franchiseSetting->id,
            'name' => 'Old Capital of Vael',
        ]);
    }


    public function test_workspace_livewire_can_create_and_delete_worldbuilding_encyclopedia_entities(): void
    {
        $component = Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('activeTab', 'world')
            ->call('setWorldCategory', 'magic_systems')
            ->assertSee('No records found')
            ->set('newWorldEntityType', 'magic_system')
            ->set('newWorldEntityName', 'Tide Weaving')
            ->set('newWorldEntityDescription', 'Manipulation of lunar currents and hydrokinetic resonance.')
            ->call('createWorldEntity')
            ->assertHasNoErrors()
            ->assertSee('Magic Systems & Powers')
            ->assertSee('Tide Weaving')
            ->assertSee('Manipulation of lunar currents')
            ->assertSee('wire:confirm="Delete Tide Weaving from franchise lore?"', false);

        $this->assertDatabaseHas('magic_systems', [
            'franchise_id' => $this->novel->franchise_id,
            'name' => 'Tide Weaving',
        ]);

        $magic = MagicSystem::query()->where('name', 'Tide Weaving')->first();

        // Create an Item
        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->set('newWorldEntityType', 'item')
            ->set('newWorldEntityName', 'Astrolabe of the Sunken King')
            ->set('newWorldEntityDescription', 'Brass navigation artifact.')
            ->call('createWorldEntity')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('items', [
            'franchise_id' => $this->novel->franchise_id,
            'name' => 'Astrolabe of the Sunken King',
        ]);

        // Delete world entity
        Livewire::actingAs($this->user)
            ->test(Workspace::class, ['novel' => $this->novel])
            ->call('deleteWorldEntity', 'magic_system', $magic?->id)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('magic_systems', [
            'id' => $magic?->id,
        ]);
    }


    public function test_unauthorized_user_cannot_modify_worldbuilding(): void
    {
        $setting = Setting::create([
            'franchise_id' => $this->novel->franchise_id,
            'name' => 'Forbidden Citadel',
            'slug' => 'forbidden-citadel',
            'setting_type' => 'Building',
        ]);

        $this
            ->actingAs($this->otherUser)
            ->get(route('novels.write', $this->novel))
            ->assertForbidden();
    }


    public function test_standalone_novel_cannot_create_franchise_timeline(): void
    {
        $standaloneNovel = Novel::create([
            'user_id' => $this->user->id,
            'title' => 'Standalone Timeline',
            'slug' => 'standalone-timeline',
            'author_name' => 'Owner',
        ]);

        $this->expectException(\InvalidArgumentException::class);

        app(TimelineMutationAction::class)->create($standaloneNovel, [
            'scope' => 'novel',
            'name' => 'Unauthorized Timeline',
            'description' => null,
        ]);
    }


    public function test_standalone_novel_cannot_create_franchise_character(): void
    {
        $standaloneNovel = Novel::create([
            'user_id' => $this->user->id,
            'title' => 'Standalone Character',
            'slug' => 'standalone-character',
            'author_name' => 'Owner',
        ]);

        $this->expectException(\InvalidArgumentException::class);

        app(CharacterMutationAction::class)->create($standaloneNovel, [
            'name' => 'Unauthorized Character',
            'role' => 'Supporting',
            'significance' => 'Major',
            'summary' => null,
        ]);
    }


    public function test_standalone_novel_cannot_create_franchise_setting(): void
    {
        $standaloneNovel = Novel::create([
            'user_id' => $this->user->id,
            'title' => 'Standalone Setting',
            'slug' => 'standalone-setting',
            'author_name' => 'Owner',
        ]);

        $this->expectException(\InvalidArgumentException::class);

        app(WorldbuildingMutationAction::class)->createSetting($standaloneNovel, [
            'parent_id' => null,
            'name' => 'Unauthorized Setting',
            'type' => 'Planet',
            'summary' => null,
            'description' => null,
        ]);
    }


    public function test_standalone_novel_cannot_create_franchise_worldbuilding_entity(): void
    {
        $standaloneNovel = Novel::create([
            'user_id' => $this->user->id,
            'title' => 'Standalone World',
            'slug' => 'standalone-world',
            'author_name' => 'Owner',
        ]);

        $this->expectException(\InvalidArgumentException::class);

        app(WorldbuildingMutationAction::class)->createWorldEntity(
            $standaloneNovel,
            'culture',
            'Unauthorized Culture',
            'Standalone cultures are franchise-owned.',
        );
    }

}
