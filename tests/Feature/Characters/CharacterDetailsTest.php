<?php

declare(strict_types=1);

namespace Tests\Feature\Characters;

use App\Livewire\Pages\Characters\Show;
use App\Models\Chapter;
use App\Models\Character;
use App\Models\Franchise;
use App\Models\Novel;
use App\Models\Scene;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CharacterDetailsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dossier_edit_form_loads_saves_and_preserves_character_relationships(): void
    {
        $user = User::factory()->createOne();
        $franchise = Franchise::create([
            'user_id' => $user->getKey(),
            'name' => 'The Lantern Archives',
            'slug' => 'the-lantern-archives',
        ]);
        $novel = Novel::create([
            'franchise_id' => $franchise->id,
            'title' => 'The City Beneath Glass',
            'slug' => 'the-city-beneath-glass',
            'author_name' => 'Mara Vale',
        ]);
        $character = Character::create([
            'franchise_id' => $franchise->id,
            'name' => 'Nia Voss',
            'full_name' => 'Nia Elowen Voss',
            'alias' => 'The Cartographer',
            'summary' => 'Maps what others have forgotten.',
            'status' => 'active',
        ]);
        $character->profile()->create([
            'bio' => 'Raised among the city archives.',
            'age' => '27',
            'gender' => 'Woman',
        ]);
        $novel->characters()->attach($character->id, [
            'role' => 'Protagonist',
            'significance' => 'Main',
        ]);
        $chapter = Chapter::create([
            'novel_id' => $novel->id,
            'title' => 'The Observatory',
            'slug' => 'the-observatory',
            'sort_order' => 1,
        ]);
        $scene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'A Signal in the Sky',
            'pov_character_id' => $character->id,
            'sort_order' => 1,
        ]);
        $scene->characters()->attach($character->id);

        $this->actingAs($user)
            ->get(route('characters.show', $character))
            ->assertOk()
            ->assertSee('wire:id=', false)
            ->assertSee('aria-label="Edit character details"', false);

        Livewire::actingAs($user)
            ->test(Show::class, ['character' => $character])
            ->call('startEditing')
            ->assertSet('editing', true)
            ->assertSet('charEditName', 'Nia Voss')
            ->assertSet('charEditFullName', 'Nia Elowen Voss')
            ->assertSet('charEditAlias', 'The Cartographer')
            ->assertSet('charEditStatus', 'active')
            ->assertSet('charEditSummary', 'Maps what others have forgotten.')
            ->assertSet('charEditBio', 'Raised among the city archives.')
            ->assertSet('charEditAge', '27')
            ->assertSet('charEditGender', 'Woman')
            ->assertSee('id="character-edit-form"', false)
            ->assertSee('wire:submit="saveCharacterIdentity"', false)
            ->assertDontSee('character-edit-role', false)
            ->set('charEditName', '')
            ->call('saveCharacterIdentity')
            ->assertHasErrors(['charEditName'])
            ->assertSee('required')
            ->set('charEditName', 'Nia Voss Calder')
            ->set('charEditFullName', 'Nia Elowen Voss Calder')
            ->set('charEditAlias', 'The Star Mapper')
            ->set('charEditStatus', 'deceased')
            ->set('charEditSummary', 'Charts the vanished city.')
            ->set('charEditBio', 'Found the archive beneath the observatory.')
            ->set('charEditAge', '28')
            ->set('charEditGender', 'Woman')
            ->call('saveCharacterIdentity')
            ->assertHasNoErrors()
            ->assertSet('editing', false)
            ->assertDispatched('character-title-updated', title: 'Nia Voss Calder', appName: config('app.name'));

        $character->refresh();
        static::assertSame('Nia Voss Calder', $character->name);
        static::assertSame('Nia Elowen Voss Calder', $character->full_name);
        static::assertSame('The Star Mapper', $character->alias);
        static::assertSame('deceased', $character->status->value);
        static::assertSame('Charts the vanished city.', $character->summary);
        static::assertSame('Found the archive beneath the observatory.', $character->profile->bio);
        static::assertSame('28', $character->profile->age);
        static::assertSame('Woman', $character->profile->gender);

        $this->assertDatabaseHas('novel_characters', [
            'novel_id' => $novel->id,
            'character_id' => $character->id,
            'role' => 'Protagonist',
            'significance' => 'Main',
        ]);
        $this->assertDatabaseHas('scene_characters', [
            'scene_id' => $scene->id,
            'character_id' => $character->id,
        ]);
        static::assertSame($character->id, $scene->fresh()->pov_character_id);
    }

    public function test_dossier_edit_action_rechecks_franchise_ownership(): void
    {
        $owner = User::factory()->createOne();
        $otherUser = User::factory()->createOne();
        $franchise = Franchise::create([
            'user_id' => $owner->getKey(),
            'name' => 'The Lantern Archives',
            'slug' => 'the-lantern-archives',
        ]);
        $character = Character::create([
            'franchise_id' => $franchise->id,
            'name' => 'Nia Voss',
            'status' => 'active',
        ]);

        $component = Livewire::actingAs($owner)
            ->test(Show::class, ['character' => $character])
            ->call('startEditing')
            ->set('charEditName', 'Unauthorized Change');

        $franchise->update(['user_id' => $otherUser->getKey()]);

        $component->call('saveCharacterIdentity')->assertForbidden();

        static::assertSame('Nia Voss', $character->fresh()->name);
    }

    public function test_character_index_and_dossier_links_use_livewire_navigation(): void
    {
        $user = User::factory()->createOne();
        $franchise = Franchise::create([
            'user_id' => $user->getKey(),
            'name' => 'The Lantern Archives',
            'slug' => 'the-lantern-archives',
        ]);
        $character = Character::create([
            'franchise_id' => $franchise->id,
            'name' => 'Nia Voss',
            'status' => 'active',
        ]);

        $this->actingAs($user)
            ->get(route('characters.index'))
            ->assertOk()
            ->assertSee('href="' . route('characters.show', $character) . '" wire:navigate', false)
            ->assertSee('href="' . route('dashboard') . '" wire:navigate', false);

        $dossier = $this->get(route('characters.show', $character))
            ->assertOk()
            ->assertSee('href="' . route('characters.index') . '" wire:navigate', false)
            ->assertSee('<title>Nia Voss | ' . config('app.name') . '</title>', false);

        self::assertSame(1, substr_count($dossier->getContent(), '<main'));
    }
}
