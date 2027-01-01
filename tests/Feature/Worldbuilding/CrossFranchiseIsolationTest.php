<?php

declare(strict_types=1);

namespace Tests\Feature\Worldbuilding;

use App\Features\Novels\Workspace\Actions\TimelineMutationAction;
use App\Features\Novels\Workspace\Actions\WorldbuildingMutationAction;
use App\Livewire\Pages\Novels\Workspace;
use App\Models\Chapter;
use App\Models\Character;
use App\Models\Franchise;
use App\Models\Novel;
use App\Models\Scene;
use App\Models\Setting;
use App\Models\Storyline;
use App\Models\Timeline;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class CrossFranchiseIsolationTest extends TestCase
{
    use RefreshDatabase;


    public function test_setting_hierarchy_cannot_reference_another_franchises_setting(): void
    {
        $owner = User::factory()->create();
        $otherOwner = User::factory()->create();

        $franchise = Franchise::create([
            'user_id' => $owner->id,
            'name' => 'Owned Franchise',
            'slug' => 'owned-franchise',
        ]);
        $novel = Novel::create([
            'franchise_id' => $franchise->id,
            'title' => 'Owned Novel',
            'slug' => 'owned-novel',
            'author_name' => $owner->name,
        ]);
        $otherFranchise = Franchise::create([
            'user_id' => $otherOwner->id,
            'name' => 'Other Franchise',
            'slug' => 'other-franchise',
        ]);
        $foreignParent = Setting::create([
            'franchise_id' => $otherFranchise->id,
            'name' => 'Private Parent',
            'slug' => 'private-parent',
            'setting_type' => 'Region',
        ]);
        $setting = Setting::create([
            'franchise_id' => $franchise->id,
            'name' => 'Owned Setting',
            'slug' => 'owned-setting',
            'setting_type' => 'City',
        ]);

        $action = app(WorldbuildingMutationAction::class);
        $createRejected = false;

        try {
            $action->createSetting($novel, [
                'parent_id' => $foreignParent->id,
                'name' => 'New Setting',
                'type' => 'City',
                'summary' => null,
                'description' => null,
            ]);
        } catch (ModelNotFoundException) {
            $createRejected = true;
        }

        static::assertTrue($createRejected);
        $this->assertDatabaseMissing('settings', [
            'franchise_id' => $franchise->id,
            'name' => 'New Setting',
        ]);

        $updateRejected = false;

        try {
            $action->updateSetting($novel, $setting->id, [
                'parent_id' => $foreignParent->id,
                'name' => $setting->name,
                'type' => 'City',
                'summary' => null,
                'description' => null,
            ]);
        } catch (ModelNotFoundException) {
            $updateRejected = true;
        }

        static::assertTrue($updateRejected);
        static::assertNull($setting->fresh()->parent_id);
    }


    public function test_timeline_event_cannot_reference_another_franchises_scene_or_storyline(): void
    {
        $owner = User::factory()->create();
        $otherOwner = User::factory()->create();

        $franchise = Franchise::create([
            'user_id' => $owner->id,
            'name' => 'Owned Franchise',
            'slug' => 'owned-franchise',
        ]);
        $novel = Novel::create([
            'franchise_id' => $franchise->id,
            'title' => 'Owned Novel',
            'slug' => 'owned-novel',
            'author_name' => $owner->name,
        ]);
        $timeline = Timeline::create([
            'franchise_id' => $franchise->id,
            'novel_id' => $novel->id,
            'name' => 'Owned Timeline',
            'slug' => 'owned-timeline',
            'scope' => 'novel',
        ]);
        $otherFranchise = Franchise::create([
            'user_id' => $otherOwner->id,
            'name' => 'Other Franchise',
            'slug' => 'other-franchise',
        ]);
        $otherNovel = Novel::create([
            'franchise_id' => $otherFranchise->id,
            'title' => 'Other Novel',
            'slug' => 'other-novel',
            'author_name' => $otherOwner->name,
        ]);
        $chapter = Chapter::create([
            'novel_id' => $otherNovel->id,
            'title' => 'Private Chapter',
            'slug' => 'private-chapter',
        ]);
        $foreignScene = Scene::create([
            'chapter_id' => $chapter->id,
            'title' => 'Private Scene',
        ]);
        $foreignStoryline = Storyline::create([
            'novel_id' => $otherNovel->id,
            'title' => 'Private Storyline',
        ]);
        $action = app(TimelineMutationAction::class);

        foreach ([
            ['scene_id' => $foreignScene->id, 'storyline_id' => null],
            ['scene_id' => null, 'storyline_id' => $foreignStoryline->id],
        ] as $index => $foreignReferences) {
            $rejected = false;

            try {
                $action->createEvent($novel, $timeline->id, array_merge([
                    'title' => "Unauthorized Event {$index}",
                    'description' => null,
                    'date_label' => null,
                    'importance' => 'normal',
                    'setting_id' => null,
                    'character_ids' => [],
                ], $foreignReferences));
            } catch (ModelNotFoundException) {
                $rejected = true;
            }

            static::assertTrue($rejected);
        }

        $this->assertDatabaseMissing('events', [
            'franchise_id' => $franchise->id,
            'name' => 'Unauthorized Event 0',
        ]);
        $this->assertDatabaseMissing('events', [
            'franchise_id' => $franchise->id,
            'name' => 'Unauthorized Event 1',
        ]);
    }

}
