<?php

declare(strict_types=1);

namespace App\Features\Novels\Workspace\Actions;

use App\Models\Novel;
use App\Models\PersonalityTrait;
use InvalidArgumentException;

class PersonalityTraitMutationAction
{
    public function add(Novel $novel, int $characterId, int $traitId): PersonalityTrait
    {
        $character = $novel->characters()->findOrFail($characterId);
        $trait = PersonalityTrait::query()
            ->availableToNovel($novel)
            ->findOrFail($traitId);

        $character->traits()->firstOrCreate(
            ['personality_trait_id' => $trait->id],
            ['polarity' => 'Neutral'],
        );

        return $trait;
    }

    public function createAndAdd(
        Novel $novel,
        int $characterId,
        string $name,
        string $category,
    ): PersonalityTrait {
        if ($novel->franchise_id === null && $novel->user_id === null) {
            throw new InvalidArgumentException('Custom personality vocabulary requires an owned novel.');
        }

        $character = $novel->characters()->findOrFail($characterId);
        $trait = PersonalityTrait::query()
            ->availableToNovel($novel)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->first();

        if ($trait === null) {
            $trait = PersonalityTrait::query()->create([
                'franchise_id' => $novel->franchise_id,
                'user_id' => $novel->franchise_id === null ? $novel->user_id : null,
                'name' => $name,
                'category' => $category,
                'is_custom' => true,
            ]);
        }

        $character->traits()->firstOrCreate(
            ['personality_trait_id' => $trait->id],
            ['polarity' => 'Neutral'],
        );

        return $trait;
    }

    public function remove(Novel $novel, int $characterId, int $characterTraitId): void
    {
        $novel->characters()
            ->findOrFail($characterId)
            ->traits()
            ->whereKey($characterTraitId)
            ->delete();
    }

    public function update(
        Novel $novel,
        int $characterId,
        int $characterTraitId,
        string $polarity,
        ?string $notes,
    ): void {
        $assignment = $novel->characters()
            ->findOrFail($characterId)
            ->traits()
            ->whereKey($characterTraitId)
            ->firstOrFail();
        $assignment->update([
            'polarity' => $polarity,
            'notes' => $notes,
        ]);
    }
}
