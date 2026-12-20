<?php

declare(strict_types=1);

namespace App\Features\Novels\Workspace\Actions;

use App\Models\Novel;
use App\Models\Scene;
use App\Models\Storyline;
use Illuminate\Support\Facades\DB;

class StorylineMutationAction
{
    public function findForEdit(Novel $novel, int $storylineId): ?Storyline
    {
        return Storyline::query()
            ->where('novel_id', $novel->id)
            ->find($storylineId);
    }

    /**
     * @return array{
     *     editStorylineTitle: string,
     *     editStorylineColor: string,
     *     editStorylineDescription: string
     * }
     */
    public function toEditState(Storyline $storyline): array
    {
        return [
            'editStorylineTitle' => $storyline->title ?? '',
            'editStorylineColor' => $storyline->color ?: '#0d9488',
            'editStorylineDescription' => $storyline->description ?: '',
        ];
    }

    public function create(Novel $novel, string $title, string $color, string $description): Storyline
    {
        $maxOrder = (int) ($novel->storylines()->max('sort_order') ?? 0);

        return $novel
            ->storylines()
            ->create([
                'title' => $title,
                'color' => $color,
                'description' => $description,
                'sort_order' => $maxOrder + 1,
            ]);
    }

    public function update(Novel $novel, int $storylineId, string $title, string $color, string $description): Storyline
    {
        $storyline = $novel->storylines()->findOrFail($storylineId);
        $storyline->update([
            'title' => $title,
            'color' => $color,
            'description' => $description,
        ]);

        return $storyline;
    }

    public function delete(Novel $novel, int $storylineId): void
    {
        $novel->storylines()->findOrFail($storylineId)->delete();
    }

    public function associateScene(Novel $novel, int $characterId, int $storylineId, int $sceneId): void
    {
        DB::transaction(function () use ($novel, $characterId, $storylineId, $sceneId): void {
            $character = $novel->characters()->findOrFail($characterId);
            $storyline = $novel->storylines()->findOrFail($storylineId);
            $scene = Scene::query()
                ->whereHas('chapter', static fn ($query) => $query->where('novel_id', $novel->id))
                ->findOrFail($sceneId);

            $scene->characters()->syncWithoutDetaching([$character->id]);
            $scene->storylines()->syncWithoutDetaching([$storyline->id]);
        });
    }

    public function detachSceneAssociation(Novel $novel, int $characterId, int $storylineId, int $sceneId): void
    {
        DB::transaction(function () use ($novel, $characterId, $storylineId, $sceneId): void {
            $novel->characters()->findOrFail($characterId);
            $storyline = $novel->storylines()->findOrFail($storylineId);
            $scene = Scene::query()
                ->whereHas('chapter', static fn ($query) => $query->where('novel_id', $novel->id))
                ->findOrFail($sceneId);

            if (! $scene->storylines()->whereKey($storyline->id)->exists()) {
                return;
            }

            $scene->characters()->detach($characterId);
            if ($scene->pov_character_id === $characterId) {
                $scene->update(['pov_character_id' => null]);
            }
        });
    }
}
