<?php

namespace Database\Seeders;

use App\Models\Chapter;
use App\Models\Character;
use App\Models\Franchise;
use App\Models\Inspiration;
use App\Models\Novel;
use App\Models\NovelMetadata;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $seedPassword = config('app.demo_user_password');
        $user = User::query()->firstOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => $seedPassword ?: Str::random(40),
            ],
        );
        $user->name = 'Test User';

        if (\is_string($seedPassword) && $seedPassword !== '') {
            $user->password = $seedPassword;
        }

        $user->save();

        $franchise = Franchise::query()->updateOrCreate(
            ['user_id' => $user->id, 'slug' => 'the-lantern-archives'],
            [
                'name' => 'The Lantern Archives',
                'description' => 'A quiet fantasy series about memory, maps, and the cost of being remembered.',
            ],
        );

        $novel = Novel::query()->updateOrCreate(
            ['slug' => 'the-city-beneath-glass'],
            [
                'user_id' => $user->id,
                'franchise_id' => $franchise->id,
                'title' => 'The City Beneath Glass',
                'subtitle' => 'Book One of The Lantern Archives',
                'author_name' => 'Mara Vale',
                'blurb' => 'When an apprentice cartographer finds a city erased from every map, '
                    . 'she must decide what deserves to be restored.',
            ],
        );

        Chapter::query()->updateOrCreate(
            ['novel_id' => $novel->id, 'slug' => 'prologue'],
            [
                'title' => 'Prologue',
                'content' => 'The first lantern went dark at noon.',
                'sort_order' => 1,
            ],
        );
        $part = Chapter::query()->updateOrCreate(
            ['novel_id' => $novel->id, 'slug' => 'part-one-the-unmapped'],
            ['title' => 'Part One: The Unmapped', 'sort_order' => 2],
        );
        $chapter = Chapter::query()->updateOrCreate(
            ['novel_id' => $novel->id, 'slug' => 'the-river-door'],
            [
                'parent_id' => $part->id,
                'title' => 'The River Door',
                'content' => 'Nera followed the ink-black river to the edge of the known world.',
                'sort_order' => 1,
            ],
        );
        Chapter::query()->updateOrCreate(
            ['novel_id' => $novel->id, 'slug' => 'under-the-bridge'],
            [
                'parent_id' => $chapter->id,
                'title' => 'Under the Bridge',
                'content' => 'Beneath the bridge, the stones hummed with a language older than roads.',
                'sort_order' => 1,
            ],
        );
        Chapter::query()->updateOrCreate(
            ['novel_id' => $novel->id, 'slug' => 'the-cartographers-room'],
            [
                'parent_id' => $chapter->id,
                'title' => "The Cartographer's Room",
                'content' => 'Every blank space on the map had been carefully, deliberately made.',
                'sort_order' => 2,
            ],
        );
        Chapter::query()->updateOrCreate(
            ['novel_id' => $novel->id, 'slug' => 'epilogue'],
            [
                'title' => 'Epilogue',
                'content' => 'By spring, the city had a name again.',
                'sort_order' => 3,
            ],
        );

        foreach (
            [
                [
                    'name' => 'Nera Quill',
                    'role' => 'Protagonist',
                    'description' => 'An apprentice cartographer with a talent for finding what has been hidden.',
                    'arc' => 'Learns that preserving a story can also change it.',
                ],
                [
                    'name' => 'Iven Rook',
                    'role' => 'Guide',
                    'description' => 'A ferryman who remembers the old city differently each day.',
                    'arc' => 'Chooses truth over the comfort of a perfect memory.',
                ],
                [
                    'name' => 'The Glassmaker',
                    'role' => 'Antagonist',
                    'description' => 'The keeper of the city’s last surviving window.',
                    'arc' => 'Protects a secret until protection becomes possession.',
                ],
            ] as $character
        ) {
            $created = Character::query()->updateOrCreate(
                ['franchise_id' => $franchise->id, 'name' => $character['name']],
                [
                    'summary' => $character['description'],
                    'status' => 'active',
                ],
            );

            $novel->characters()->syncWithoutDetaching([
                $created->id => [
                    'role' => $character['role'],
                    'description' => $character['description'],
                    'significance' => $character['arc'],
                ],
            ]);
        }

        foreach (
            [
                [
                    'category' => 'real_life',
                    'title' => 'Riverside walking maps',
                    'reference_details' => 'Field notes from old canal districts.',
                    'notes' => 'Use physical landmarks to ground magical geography.',
                ],
                [
                    'category' => 'works',
                    'title' => 'Annotated city atlases',
                    'reference_details' => 'Historical atlases with layered marginalia.',
                    'notes' => 'The maps should feel like character documents, not exposition.',
                ],
            ] as $inspiration
        ) {
            Inspiration::query()->updateOrCreate(
                ['franchise_id' => $franchise->id, 'title' => $inspiration['title']],
                [
                    'category' => $inspiration['category'],
                    'reference_details' => $inspiration['reference_details'],
                    'notes' => $inspiration['notes'],
                ],
            );
        }

        foreach (
            [
                [
                    'name' => 'Veyra',
                    'category' => 'City',
                    'description' => 'A river city built beneath a roof of enchanted glass.',
                ],
                [
                    'name' => 'The Blackwater',
                    'category' => 'Natural Location',
                    'description' => 'A river that reflects places rather than faces.',
                ],
                [
                    'name' => 'The Archive of Unfinished Roads',
                    'category' => 'Building',
                    'description' => 'A sealed library where abandoned routes are catalogued.',
                ],
            ] as $setting
        ) {
            Setting::query()->updateOrCreate(
                ['franchise_id' => $franchise->id, 'name' => $setting['name']],
                [
                    'setting_type' => $setting['category'],
                    'description' => $setting['description'],
                ],
            );
        }

        foreach (
            [
                'genre' => 'Literary fantasy',
                'status' => 'Drafting',
                'target_words' => '85000',
                'theme' => 'What we owe to the stories we inherit',
            ] as $metaKey => $metaValue
        ) {
            NovelMetadata::query()->updateOrCreate(
                ['novel_id' => $novel->id, 'meta_key' => $metaKey],
                ['meta_value' => $metaValue],
            );
        }
    }
}
