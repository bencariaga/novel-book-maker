<?php

declare(strict_types=1);

namespace App\Features\Characters\Actions;

use App\Models\Character;
use Illuminate\Support\Facades\DB;

class UpdateCharacterIdentityAction
{
    /**
     * @param array{
     *     name: string,
     *     full_name: ?string,
     *     alias: ?string,
     *     status: string,
     *     summary: ?string,
     *     bio: ?string,
     *     age: ?string,
     *     gender: ?string
     * } $attributes
     */
    public function execute(Character $character, array $attributes): Character
    {
        return DB::transaction(static function () use ($character, $attributes): Character {
            $character->update([
                'name' => $attributes['name'],
                'full_name' => $attributes['full_name'],
                'alias' => $attributes['alias'],
                'status' => $attributes['status'],
                'summary' => $attributes['summary'],
            ]);

            $character->profile()->updateOrCreate(
                ['character_id' => $character->getKey()],
                [
                    'bio' => $attributes['bio'],
                    'age' => $attributes['age'],
                    'gender' => $attributes['gender'],
                ],
            );

            return $character->load('profile');
        });
    }
}
