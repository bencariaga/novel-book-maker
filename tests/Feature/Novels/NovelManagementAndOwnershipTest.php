<?php

declare(strict_types=1);

namespace Tests\Feature\Novels;

use App\Livewire\Pages\Characters\Index as CharacterIndex;
use App\Livewire\Pages\Search\Index as SearchIndex;
use App\Models\Character;
use App\Models\Franchise;
use App\Models\Novel;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Auth\SessionGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class NovelManagementAndOwnershipTest extends TestCase
{
    use RefreshDatabase;


    public function test_novels_index_renders_standalone_and_authorized_franchise_novels(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $userFranchise = Franchise::create([
            'user_id' => $user->id,
            'name' => 'User Franchise',
            'slug' => 'user-franchise',
        ]);

        $otherFranchise = Franchise::create([
            'user_id' => $otherUser->id,
            'name' => 'Other Franchise',
            'slug' => 'other-franchise',
        ]);

        $userNovel = Novel::create([
            'franchise_id' => $userFranchise->id,
            'title' => 'My Personal Opus',
            'slug' => 'my-personal-opus',
            'author_name' => 'User Author',
        ]);

        Novel::create([
            'user_id' => $user->id,
            'franchise_id' => null,
            'title' => 'Standalone Masterpiece',
            'slug' => 'standalone-masterpiece',
            'author_name' => 'Anon Author',
        ]);

        Novel::create([
            'user_id' => $otherUser->id,
            'franchise_id' => null,
            'title' => 'Other Standalone Novel',
            'slug' => 'other-standalone-novel',
            'author_name' => 'Other Author',
        ]);

        $forbiddenNovel = Novel::create([
            'franchise_id' => $otherFranchise->id,
            'title' => 'Forbidden Realm',
            'slug' => 'forbidden-realm',
            'author_name' => 'Other Author',
        ]);

        $response = $this->actingAs($user)->get(route('novels.index'));

        $response
            ->assertOk()
            ->assertSee('My Personal Opus')
            ->assertSee('Standalone Masterpiece')
            ->assertDontSee('Other Standalone Novel')
            ->assertDontSee('Forbidden Realm');
    }


    public function test_an_unowned_standalone_novel_is_not_accessible_to_other_users(): void
    {
        $otherUser = User::factory()->create();
        $novel = Novel::create([
            'franchise_id' => null,
            'title' => 'Private Standalone Novel',
            'slug' => 'private-standalone-novel',
            'author_name' => 'Private Author',
        ]);

        $this
            ->actingAs($otherUser)
            ->get(route('novels.show', $novel))
            ->assertForbidden();

        $this
            ->actingAs($otherUser)
            ->get(route('novels.write', $novel))
            ->assertForbidden();

        $this
            ->actingAs($otherUser)
            ->delete(route('novels.destroy', $novel))
            ->assertForbidden();
    }


    public function test_accessible_novel_scope_matches_franchise_and_standalone_ownership_exactly(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $ownedFranchise = Franchise::create([
            'user_id' => $owner->id,
            'name' => 'Owned Franchise',
            'slug' => 'owned-franchise',
        ]);
        $foreignFranchise = Franchise::create([
            'user_id' => $otherUser->id,
            'name' => 'Foreign Franchise',
            'slug' => 'foreign-franchise',
        ]);

        $ownedFranchiseNovel = Novel::create([
            'franchise_id' => $ownedFranchise->id,
            'user_id' => $otherUser->id,
            'title' => 'Owned by Franchise',
            'slug' => 'owned-by-franchise',
            'author_name' => 'Owner',
        ]);
        $foreignFranchiseNovel = Novel::create([
            'franchise_id' => $foreignFranchise->id,
            'user_id' => $owner->id,
            'title' => 'Foreign by Franchise',
            'slug' => 'foreign-by-franchise',
            'author_name' => 'Other',
        ]);
        $ownedStandalone = Novel::create([
            'franchise_id' => null,
            'user_id' => $owner->id,
            'title' => 'Owned Standalone',
            'slug' => 'owned-standalone',
            'author_name' => 'Owner',
        ]);
        $foreignStandalone = Novel::create([
            'franchise_id' => null,
            'user_id' => $otherUser->id,
            'title' => 'Foreign Standalone',
            'slug' => 'foreign-standalone',
            'author_name' => 'Other',
        ]);

        $visibleIds = Novel::query()
            ->accessibleTo($owner)
            ->pluck('id');

        static::assertEqualsCanonicalizing(
            [$ownedFranchiseNovel->id, $ownedStandalone->id],
            $visibleIds->all(),
        );

        $this
            ->actingAs($owner)
            ->get(route('novels.show', $ownedFranchiseNovel))
            ->assertOk();
        $this
            ->actingAs($owner)
            ->get(route('novels.show', $foreignFranchiseNovel))
            ->assertForbidden();
        $this
            ->actingAs($owner)
            ->get(route('novels.show', $ownedStandalone))
            ->assertOk();
        $this
            ->actingAs($owner)
            ->get(route('novels.show', $foreignStandalone))
            ->assertForbidden();

        $ownedStandalone->delete();

        static::assertFalse(
            Novel::query()->accessibleTo($owner)->whereKey($ownedStandalone->id)->exists(),
        );
        static::assertTrue(
            Novel::withTrashed()->accessibleTo($owner)->whereKey($ownedStandalone->id)->exists(),
        );
    }


    public function test_accessible_novel_scope_includes_soft_deleted_owned_franchises(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $ownedFranchise = Franchise::create([
            'user_id' => $owner->id,
            'name' => 'Archived Owned Franchise',
            'slug' => 'archived-owned-franchise',
        ]);
        $ownedNovel = Novel::create([
            'franchise_id' => $ownedFranchise->id,
            'user_id' => $owner->id,
            'title' => 'Archived Owned Novel',
            'slug' => 'archived-owned-novel',
            'author_name' => 'Owner',
        ]);
        $foreignFranchise = Franchise::create([
            'user_id' => $otherUser->id,
            'name' => 'Archived Foreign Franchise',
            'slug' => 'archived-foreign-franchise',
        ]);
        $foreignNovel = Novel::create([
            'franchise_id' => $foreignFranchise->id,
            'user_id' => $owner->id,
            'title' => 'Archived Foreign Novel',
            'slug' => 'archived-foreign-novel',
            'author_name' => 'Owner',
        ]);

        $ownedFranchise->delete();
        $foreignFranchise->delete();

        $visibleIds = Novel::query()
            ->accessibleTo($owner)
            ->pluck('id');

        static::assertEquals([$ownedNovel->id], $visibleIds->all());
        static::assertFalse($visibleIds->contains($foreignNovel->id));
    }


    public function test_novel_ownership_migration_backfills_franchise_owners_only(): void
    {
        $owner = User::factory()->create();
        $franchise = Franchise::create([
            'user_id' => $owner->id,
            'name' => 'Legacy Franchise',
            'slug' => 'legacy-franchise',
        ]);
        $franchisedNovel = Novel::create([
            'franchise_id' => $franchise->id,
            'title' => 'Legacy Franchise Novel',
            'slug' => 'legacy-franchise-novel',
            'author_name' => 'Owner',
        ]);
        $standaloneNovel = Novel::create([
            'title' => 'Legacy Standalone Novel',
            'slug' => 'legacy-standalone-novel',
            'author_name' => 'Unknown',
        ]);

        $migration = require database_path('migrations/2026_12_02_120000_add_user_id_to_novels_table.php');
        $migration->down();
        $migration->up();

        static::assertTrue(Schema::hasColumn('novels', 'user_id'));
        $this->assertDatabaseHas('novels', ['id' => $franchisedNovel->id, 'user_id' => $owner->id]);
        $this->assertDatabaseHas('novels', ['id' => $standaloneNovel->id, 'user_id' => null]);
    }


    public function test_standalone_novels_from_soft_deleted_franchises_remain_private(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $franchise = Franchise::create([
            'user_id' => $owner->id,
            'name' => 'Archived Franchise',
            'slug' => 'archived-franchise',
        ]);
        $novel = Novel::create([
            'user_id' => $owner->id,
            'franchise_id' => $franchise->id,
            'title' => 'Archived Franchise Novel',
            'slug' => 'archived-franchise-novel',
            'author_name' => 'Owner',
        ]);
        $franchise->delete();

        $this
            ->actingAs($owner)
            ->get(route('novels.show', $novel))
            ->assertOk();

        $this
            ->actingAs($otherUser)
            ->get(route('novels.show', $novel))
            ->assertForbidden();
    }


    public function test_standalone_novel_search_and_sidebar_are_owner_scoped(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        Novel::create([
            'user_id' => $owner->id,
            'title' => 'Owner Standalone Novel',
            'slug' => 'owner-standalone-novel',
            'author_name' => $owner->name,
        ]);
        Novel::create([
            'user_id' => $otherUser->id,
            'title' => 'Private Standalone Novel',
            'slug' => 'private-standalone-novel',
            'author_name' => $otherUser->name,
        ]);

        $this
            ->actingAs($owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Owner Standalone Novel')
            ->assertDontSee('Private Standalone Novel');

        Livewire::actingAs($owner)
            ->test(SearchIndex::class)
            ->set('query', 'Standalone Novel')
            ->set('entity', 'novels')
            ->assertSee('Owner Standalone Novel')
            ->assertDontSee('Private Standalone Novel');
    }


    public function test_search_finds_owned_novels_and_franchises_with_partial_case_and_whitespace_variants(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $ownedFranchise = Franchise::create([
            'user_id' => $owner->id,
            'name' => 'The Billionaire Son Archive',
            'slug' => 'the-billionaire-son-archive',
        ]);
        $ownedNovel = Novel::create([
            'franchise_id' => $ownedFranchise->id,
            'title' => 'The Billionaire Son Is in Love With Me',
            'slug' => 'the-billionaire-son-is-in-love-with-me',
            'author_name' => $owner->name,
        ]);
        Novel::create([
            'franchise_id' => Franchise::create([
                'user_id' => $other->id,
                'name' => 'Private Billionaire Franchise',
                'slug' => 'private-billionaire-franchise',
            ])->id,
            'title' => 'Private Billionaire Novel',
            'slug' => 'private-billionaire-novel',
            'author_name' => $other->name,
        ]);

        Livewire::actingAs($owner)
            ->test(SearchIndex::class)
            ->set('query', '  BILLIONaire   son  ')
            ->set('entity', 'novels')
            ->assertSee($ownedNovel->title)
            ->assertDontSee('Private Billionaire Novel');

        Livewire::actingAs($owner)
            ->test(SearchIndex::class)
            ->set('query', 'billionaire son archive')
            ->set('entity', 'franchises')
            ->assertSee($ownedFranchise->name)
            ->assertDontSee('Private Billionaire Franchise');
    }


    public function test_novel_show_resolves_via_slug_and_enforces_authorization(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $userFranchise = Franchise::create([
            'user_id' => $user->id,
            'name' => 'Epic Stories',
            'slug' => 'epic-stories',
        ]);

        $otherFranchise = Franchise::create([
            'user_id' => $otherUser->id,
            'name' => 'Private Vault',
            'slug' => 'private-vault',
        ]);

        $userNovel = Novel::create([
            'franchise_id' => $userFranchise->id,
            'title' => 'The Grand Odyssey',
            'slug' => 'the-grand-odyssey',
            'author_name' => 'Traveler',
        ]);

        $otherNovel = Novel::create([
            'franchise_id' => $otherFranchise->id,
            'title' => 'Private Diary',
            'slug' => 'private-diary',
            'author_name' => 'Secret',
        ]);

        // Authorized user can view their novel via slug
        $this
            ->actingAs($user)
            ->get(route('novels.show', $userNovel))
            ->assertOk()
            ->assertSee('The Grand Odyssey');

        // Unauthorized user cannot view other user's novel
        $this
            ->actingAs($user)
            ->get(route('novels.show', $otherNovel))
            ->assertForbidden();
    }


    public function test_authenticated_user_can_create_standalone_novel(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('novels.store'), [
            'title' => 'The Brass Horizon',
            'blurb' => 'A story of distant stars.',
        ]);

        $novel = Novel::query()->where('title', 'The Brass Horizon')->first();

        static::assertNotNull($novel);
        $response->assertRedirect(route('novels.write', $novel));
        static::assertNull($novel->franchise_id);
        static::assertSame($user->id, $novel->user_id);

        $this
            ->actingAs($user)
            ->get(route('novels.show', $novel))
            ->assertOk();

        $this
            ->actingAs(User::factory()->create())
            ->get(route('novels.show', $novel))
            ->assertForbidden();
    }


    public function test_authenticated_user_cannot_create_novel_in_another_users_franchise(): void
    {
        $owner = User::factory()->create();
        $attacker = User::factory()->create();
        $franchise = Franchise::create([
            'user_id' => $owner->id,
            'name' => 'Private Universe',
            'slug' => 'private-universe',
        ]);

        $this->actingAs($attacker)->post(route('novels.store'), [
            'title' => 'Stolen Manuscript',
            'franchise_id' => $franchise->id,
        ])->assertForbidden();

        $this->assertDatabaseMissing('novels', ['title' => 'Stolen Manuscript']);
    }


    public function test_authenticated_user_can_create_and_character_creation_is_owned_by_franchise(): void
    {
        $user = User::factory()->create();
        $franchise = Franchise::create([
            'user_id' => $user->id,
            'name' => 'The Lantern Archive',
            'slug' => 'the-lantern-archive',
        ]);

        Livewire::actingAs($user)
            ->test(CharacterIndex::class)
            ->set('name', 'Mara Vale')
            ->set('summary', 'Cartographer and reluctant heroine.')
            ->set('franchiseId', $franchise->id)
            ->call('createCharacter')
            ->assertHasNoErrors()
            ->assertDispatched('toast', message: 'Character created.', type: 'success');

        $this->assertDatabaseHas('characters', [
            'franchise_id' => $franchise->id,
            'name' => 'Mara Vale',
        ]);
    }


    public function testSearchAndCharacterPagesUseTheirPageTitlesAndSharedSearchInput(): void
    {
        $user = User::factory()->create();
        $mobileTopbarSearch = 'href="' . route('search.index') . '" wire:navigate class="flex h-9 w-9';

        $this
            ->actingAs($user)
            ->get(route('search.index'))
            ->assertOk()
            ->assertSee('<title>Search | ' . config('app.name') . '</title>', false)
            ->assertSee('wire:model.live.debounce.250ms="query"', false)
            ->assertSee('field-input pl-11 text-sm', false)
            ->assertDontSee('md:w-80 lg:w-96 xl:w-[28rem]', false)
            ->assertDontSee($mobileTopbarSearch, false)
            ->assertSee('Search novels, franchises, characters, and settings...');

        $this
            ->get(route('characters.index'))
            ->assertOk()
            ->assertSee('New character')
            ->assertSee('x-data="{ showCreateForm: false }"', false)
            ->assertSee('showCreateForm = true;', false)
            ->assertDontSee('wire:click="$set', false)
            ->assertSee('wire:navigate', false)
            ->assertSee('md:w-80 lg:w-96 xl:w-[28rem]', false)
            ->assertSee($mobileTopbarSearch, false)
            ->assertSee('<title>Characters | ' . config('app.name') . '</title>', false);
    }


    public function test_search_results_render_their_required_details_with_narrow_queries(): void
    {
        $user = User::factory()->create();
        $franchise = Franchise::create([
            'user_id' => $user->id,
            'name' => 'The Lantern Archive',
            'slug' => 'the-lantern-archive',
            'description' => 'A universe of lantern-lit stories.',
        ]);
        Novel::create([
            'franchise_id' => $franchise->id,
            'title' => 'Lantern Novel',
            'slug' => 'lantern-novel',
            'author_name' => 'Writer',
            'subtitle' => 'Lantern subtitle',
            'blurb' => 'Lantern blurb',
        ]);
        Character::create([
            'franchise_id' => $franchise->id,
            'name' => 'Lantern Character',
            'summary' => 'Lantern character summary',
        ]);
        Setting::create([
            'franchise_id' => $franchise->id,
            'name' => 'Lantern Setting',
            'summary' => 'Lantern setting summary',
            'description' => 'Lantern setting description',
        ]);

        Livewire::actingAs($user)
            ->test(SearchIndex::class)
            ->set('query', 'Lantern')
            ->assertSee('The Lantern Archive')
            ->assertSee('Lantern Novel')
            ->assertSee('Lantern Character')
            ->assertSee('Lantern Setting');
    }


    public function test_input_groups_associate_validation_errors_with_shared_fields(): void
    {
        $this->from(route('login'))
            ->followingRedirects()
            ->post(route('login.store'), [
                'email' => 'invalid-email',
                'password' => '',
            ])
            ->assertOk()
            ->assertSee('field-input pl-10', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('id="email-error"', false)
            ->assertSee('id="password-error"', false);
    }

}
