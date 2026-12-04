<?php

declare(strict_types=1);

namespace App\Features\Novels\Workspace\Actions;

use App\Models\Character;
use App\Models\Novel;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CharacterMutationAction
{
    public function create(Novel $novel, array $attributes): Character
    {
        if ($novel->franchise_id === null) {
            throw new InvalidArgumentException('Standalone novels cannot create franchise characters.');
        }

        return DB::transaction(static function () use ($novel, $attributes) {
            $character = Character::query()->create([
                'franchise_id' => $novel->franchise_id,
                'name' => $attributes['name'],
                'summary' => $attributes['summary'],
                'status' => 'active',
            ]);

            $novel
                ->characters()
                ->syncWithoutDetaching([
                    $character->id => [
                        'role' => $attributes['role'],
                        'significance' => $attributes['significance'],
                        'description' => $attributes['summary'],
                    ],
                ]);

            return $character;
        });
    }

    public function attach(Novel $novel, int $characterId, string $role, string $significance): Character
    {
        $character = $novel->franchise_id === null
            ? Character::query()
                ->whereNull('franchise_id')
                ->whereHas('novels', static fn ($query) => $query
                    ->whereNull('franchise_id')
                    ->where('user_id', $novel->user_id))
                ->findOrFail($characterId)
            : Character::query()->where('franchise_id', $novel->franchise_id)->findOrFail($characterId);

        $novel
            ->characters()
            ->syncWithoutDetaching([
                $character->id => [
                    'role' => $role,
                    'significance' => $significance,
                ],
            ]);

        return $character;
    }

    public function saveIdentity(Novel $novel, int $characterId, array $attributes): Character
    {
        return DB::transaction(static function () use ($novel, $characterId, $attributes) {
            $character = $novel->characters()->findOrFail($characterId);
            $character->update([
                'name' => $attributes['name'],
                'full_name' => $attributes['full_name'],
                'alias' => $attributes['alias'],
                'status' => $attributes['status'],
                'summary' => $attributes['summary'],
            ]);
            $novel->characters()->updateExistingPivot($character->id, [
                'role' => $attributes['role'],
                'significance' => $attributes['significance'],
                'description' => $attributes['summary'],
            ]);
            $character->profile()->updateOrCreate(
                ['character_id' => $character->id],
                [
                    'bio' => $attributes['bio'],
                    'age' => $attributes['age'],
                    'gender' => $attributes['gender'],
                ],
            );

            return $character;
        });
    }

    public function savePersonality(Novel $novel, int $characterId, array $attributes): Character
    {
        $character = $novel->characters()->findOrFail($characterId);
        $character->personality()->updateOrCreate(
            ['character_id' => $character->id],
            $attributes,
        );

        return $character;
    }

    public function addMotivation(
        Novel $novel,
        int $characterId,
        string $type,
        string $title,
        string $description,
    ): void {
        $character = $novel->characters()->findOrFail($characterId);
        match ($type) {
            'goal' => $character->goals()->create(compact('title', 'description')),
            'desire' => $character->desires()->create(compact('title', 'description')),
            'fear' => $character->fears()->create(compact('title', 'description')),
            'value' => $character->values()->create(compact('title', 'description')),
            'strength' => $character->strengths()->create(compact('title', 'description')),
            'flaw' => $character->flaws()->create(compact('title', 'description')),
            default => throw new InvalidArgumentException("Unsupported character motivation type: {$type}"),
        };
    }

    public function deleteMotivation(Novel $novel, int $characterId, string $type, int $id): void
    {
        $character = $novel->characters()->findOrFail($characterId);
        match ($type) {
            'goal' => $character->goals()->whereKey($id)->delete(),
            'desire' => $character->desires()->whereKey($id)->delete(),
            'fear' => $character->fears()->whereKey($id)->delete(),
            'value' => $character->values()->whereKey($id)->delete(),
            'strength' => $character->strengths()->whereKey($id)->delete(),
            'flaw' => $character->flaws()->whereKey($id)->delete(),
            default => throw new InvalidArgumentException("Unsupported character motivation type: {$type}"),
        };
    }

    public function addArc(Novel $novel, int $characterId, array $attributes): void
    {
        $character = $novel->characters()->findOrFail($characterId);
        $character->arcs()->create($attributes);
    }

    public function deleteArc(Novel $novel, int $characterId, int $arcId): void
    {
        $novel->characters()->findOrFail($characterId)->arcs()->whereKey($arcId)->delete();
    }

    public function addRelationship(
        Novel $novel,
        int $characterId,
        int $relatedId,
        string $type,
        string $description,
    ): void {
        $character = $novel->characters()->findOrFail($characterId);
        Character::query()->where('franchise_id', $novel->franchise_id)->findOrFail($relatedId);
        $character
            ->relationships()
            ->create([
                'related_character_id' => $relatedId,
                'type' => $type,
                'description' => $description,
            ]);
    }

    public function deleteRelationship(Novel $novel, int $characterId, int $relationshipId): void
    {
        $novel->characters()->findOrFail($characterId)->relationships()->whereKey($relationshipId)->delete();
    }

    public function detach(Novel $novel, int $characterId): void
    {
        $novel->characters()->detach($characterId);
    }
}
