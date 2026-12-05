<?php

declare(strict_types=1);

namespace App\Features\Novels\Workspace\Actions;

use App\Models\Novel;
use App\Models\Scene;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SceneUpdateAction
{
    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<int, int>  $storylineIds
     * @param  array<int, int>  $characterIds
     */
    public function update(
        Novel $novel,
        int $sceneId,
        array $attributes,
        array $storylineIds,
        array $characterIds = [],
    ): Scene
    {
        return DB::transaction(static function () use ($novel, $sceneId, $attributes, $storylineIds, $characterIds) {
            $scene = Scene::query()
                ->whereHas('chapter', static fn ($query) => $query->where('novel_id', $novel->id))
                ->whereKey($sceneId)
                ->lockForUpdate()
                ->first();

            if (! $scene) {
                throw ValidationException::withMessages([
                    'editorTitle' => 'The scene was deleted before it could be saved.',
                ]);
            }

            $scene->update($attributes);
            $scene->storylines()->sync($storylineIds);
            $scene->characters()->sync($characterIds);

            return $scene;
        });
    }
}
