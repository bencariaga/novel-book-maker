<?php

declare(strict_types=1);

namespace App\Features\Novels\Workspace\Actions;

use App\Models\Chapter;
use App\Models\Event;
use App\Models\Novel;
use App\Models\Scene;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManuscriptEditorPersistenceAction
{
    public function __construct(
        private readonly SceneUpdateAction $sceneUpdateAction,
    ) {}

    public function findOwnedChapter(Novel $novel, int $chapterId): ?Chapter
    {
        return Chapter::query()->where('novel_id', $novel->id)->find($chapterId);
    }

    public function findOwnedScene(Novel $novel, int $sceneId, bool $forSelection = false): ?Scene
    {
        $query = Scene::query()
            ->whereHas('chapter', static fn ($query) => $query->where('novel_id', $novel->id));

        if ($forSelection) {
            $query->with(['storylines', 'characters']);
        }

        return $query->find($sceneId);
    }

    public function resolvePovCharacter(Novel $novel, ?int $characterId): ?int
    {
        if (! $characterId) {
            return null;
        }

        $exists = $novel->characters()->whereKey($characterId)->exists();

        if (! $exists) {
            throw ValidationException::withMessages([
                'editorPovCharacterId' => 'The selected POV character is not attached to this novel.',
            ]);
        }

        return $characterId;
    }

    public function resolveSetting(Novel $novel, ?int $settingId): ?int
    {
        if (! $settingId) {
            return null;
        }

        $exists = $novel->settings()->whereKey($settingId)->exists();

        if (! $exists) {
            throw ValidationException::withMessages([
                'editorSettingId' => 'The selected setting is not attached to this novel.',
            ]);
        }

        return $settingId;
    }

    public function resolveTimelineEvent(Novel $novel, ?int $eventId): ?int
    {
        if (! $eventId) {
            return null;
        }

        $exists = Event::where('franchise_id', $novel->franchise_id)
            ->whereKey($eventId)
            ->exists();

        if (! $exists) {
            throw ValidationException::withMessages([
                'editorEventId' => 'The selected timeline event is not in this novel franchise.',
            ]);
        }

        return $eventId;
    }

    /**
     * @param  array<int, int>  $storylineIds
     * @return array<int, int>
     */
    public function resolveStorylines(Novel $novel, array $storylineIds): array
    {
        if (empty($storylineIds)) {
            return [];
        }

        $validIds = $novel
            ->storylines()
            ->whereIn('id', $storylineIds)
            ->pluck('id')
            ->all();

        if (\count(\array_unique($storylineIds)) !== \count($validIds)) {
            throw ValidationException::withMessages([
                'editorStorylineIds' => 'One or more selected storylines are not in this novel.',
            ]);
        }

        return $validIds;
    }

    /**
     * @param  array<int, int>  $characterIds
     * @return array<int, int>
     */
    public function resolveCharacters(Novel $novel, array $characterIds): array
    {
        if ($characterIds === []) {
            return [];
        }

        $validIds = $novel
            ->characters()
            ->whereIn('characters.id', $characterIds)
            ->pluck('characters.id')
            ->all();

        if (\count(\array_unique($characterIds)) !== \count($validIds)) {
            throw ValidationException::withMessages([
                'editorCharacterIds' => 'One or more selected characters are not attached to this novel.',
            ]);
        }

        return $validIds;
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<int, int>  $storylineIds
     * @param  array<int, int>  $characterIds
     */
    public function saveScene(
        Novel $novel,
        int $sceneId,
        array $attributes,
        array $storylineIds,
        array $characterIds = [],
    ): Scene {
        return $this->sceneUpdateAction->update($novel, $sceneId, $attributes, $storylineIds, $characterIds);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function saveChapter(Novel $novel, int $chapterId, array $attributes): Chapter
    {
        return DB::transaction(static function () use ($novel, $chapterId, $attributes) {
            $chapter = Chapter::whereKey($chapterId)
                ->where('novel_id', $novel->id)
                ->lockForUpdate()
                ->first();

            if (! $chapter) {
                throw ValidationException::withMessages([
                    'editorTitle' => 'The chapter was deleted before it could be saved.',
                ]);
            }

            $chapter->update($attributes);

            return $chapter;
        });
    }
}
