<?php

declare(strict_types=1);

namespace App\Features\Novels\Workspace\Actions;

use App\Models\Chapter;
use App\Models\Novel;
use App\Models\Scene;
use Illuminate\Support\Facades\DB;

class ChapterSceneMutationAction
{
    public function findChapter(Novel $novel, int $chapterId): ?Chapter
    {
        return Chapter::query()->where('novel_id', $novel->id)->find($chapterId);
    }

    public function updateChapter(Novel $novel, int $chapterId, string $title): ?Chapter
    {
        $chapter = Chapter::query()->where('novel_id', $novel->id)->find($chapterId);

        if (! $chapter) {
            return null;
        }

        $chapter->update(['title' => $title]);

        return $chapter;
    }

    public function moveChapter(Novel $novel, int $chapterId, string $direction): void
    {
        $chapters = $novel->chapters()->whereNull('parent_id')->orderBy('sort_order')->get();
        $position = 0;
        $chapter = null;
        foreach ($chapters as $candidate) {
            if ($candidate->id === $chapterId) {
                $chapter = $candidate;
                break;
            }
            $position++;
        }

        if ($chapter === null) {
            return;
        }

        $target = $direction === 'up'
            ? $chapters[$position - 1] ?? null
            : $chapters[$position + 1] ?? null;

        if (! $target) {
            return;
        }

        DB::transaction(static function () use ($chapter, $target) {
            $chapterOrder = $chapter->sort_order;
            $targetOrder = $target->sort_order;
            $chapter->update(['sort_order' => $targetOrder]);
            $target->update(['sort_order' => $chapterOrder]);
        });
    }

    /**
     * @param list<int> $orderedIds
     */
    public function reorderChapters(Novel $novel, array $orderedIds): void
    {
        $chapters = $novel->chapters()->whereNull('parent_id')->get()->keyBy('id');

        DB::transaction(static function () use ($orderedIds, $chapters) {
            foreach ($orderedIds as $index => $id) {
                if (! isset($chapters[$id])) {
                    continue;
                }

                $chapters[$id]->update(['sort_order' => $index + 1]);
            }
        });
    }

    public function moveScene(Novel $novel, int $sceneId, string $direction): void
    {
        $scene = Scene::query()
            ->with('chapter')
            ->whereHas('chapter', static fn ($query) => $query->where('novel_id', $novel->id))
            ->find($sceneId);

        if (! $scene) {
            return;
        }

        $scenes = $scene->chapter->scenes()->orderBy('sort_order')->get();
        $position = 0;
        $sceneFound = false;
        foreach ($scenes as $candidate) {
            if ($candidate->id === $scene->id) {
                $sceneFound = true;
                break;
            }
            $position++;
        }

        if (! $sceneFound) {
            return;
        }

        $target = $direction === 'up'
            ? $scenes[$position - 1] ?? null
            : $scenes[$position + 1] ?? null;

        if (! $target) {
            return;
        }

        DB::transaction(static function () use ($scene, $target) {
            $sceneOrder = $scene->sort_order;
            $targetOrder = $target->sort_order;
            $scene->update(['sort_order' => $targetOrder]);
            $target->update(['sort_order' => $sceneOrder]);
        });
    }

    /**
     * @param list<int> $orderedIds
     */
    public function reorderScenes(Novel $novel, int $chapterId, array $orderedIds): void
    {
        $chapter = Chapter::query()->where('novel_id', $novel->id)->find($chapterId);

        if (! $chapter) {
            return;
        }

        $scenes = $chapter->scenes()->get()->keyBy('id');

        DB::transaction(static function () use ($orderedIds, $scenes) {
            foreach ($orderedIds as $index => $id) {
                if (! isset($scenes[$id])) {
                    continue;
                }

                $scenes[$id]->update(['sort_order' => $index + 1]);
            }
        });
    }

    public function moveSceneToChapter(
        Novel $novel,
        int $sceneId,
        int $newChapterId,
        ?int $targetOrder = null,
    ): ?Chapter {
        $scene = Scene::query()
            ->whereHas('chapter', static fn ($query) => $query->where('novel_id', $novel->id))
            ->find($sceneId);
        $targetChapter = Chapter::query()->where('novel_id', $novel->id)->find($newChapterId);

        if (! $scene || ! $targetChapter) {
            return null;
        }

        DB::transaction(static function () use ($scene, $targetChapter, $targetOrder) {
            $oldChapterId = $scene->chapter_id;
            $maxOrder = (int) ($targetChapter->scenes()->max('sort_order') ?? 0);
            $scene->update([
                'chapter_id' => $targetChapter->id,
                'sort_order' => $targetOrder ?? ($maxOrder + 1),
            ]);

            $oldScenes = Scene::query()->where('chapter_id', $oldChapterId)->orderBy('sort_order')->get();
            foreach ($oldScenes as $index => $oldScene) {
                $oldScene->update(['sort_order' => $index + 1]);
            }
        });

        return $targetChapter;
    }

    public function findQuickEditScene(Novel $novel, int $sceneId): ?Scene
    {
        return Scene::query()
            ->whereHas('chapter', static fn ($q) => $q->where('novel_id', $novel->id))
            ->find($sceneId);
    }

    /**
     * @return array{
     *     quickEditTitle: string,
     *     quickEditSummary: string,
     *     quickEditStatus: string,
     *     quickEditImportance: int,
     *     quickEditChapterId: int
     * }
     */
    public function toQuickEditState(Scene $scene): array
    {
        return [
            'quickEditTitle' => $scene->title ?? '',
            'quickEditSummary' => $scene->summary ?? '',
            'quickEditStatus' => $scene->status ?? 'draft',
            'quickEditImportance' => $scene->importance ?? 1,
            'quickEditChapterId' => (int) $scene->chapter_id,
        ];
    }

    public function saveQuickEdit(Novel $novel, int $sceneId, int $chapterId, array $attributes): ?array
    {
        $scene = Scene::query()
            ->whereHas('chapter', static fn ($query) => $query->where('novel_id', $novel->id))
            ->find($sceneId);
        $chapter = Chapter::query()->where('novel_id', $novel->id)->find($chapterId);

        if (! $scene || ! $chapter) {
            return null;
        }

        DB::transaction(static function () use ($scene, $chapter, $attributes) {
            $scene->update([...$attributes, 'chapter_id' => $chapter->id]);
        });

        return ['scene' => $scene->refresh(), 'chapter' => $chapter];
    }

    public function deleteScene(Novel $novel, int $sceneId): ?array
    {
        $scene = Scene::query()
            ->whereHas('chapter', static fn ($query) => $query->where('novel_id', $novel->id))
            ->find($sceneId);

        if (! $scene) {
            return null;
        }

        $chapterId = $scene->chapter_id;
        $title = $scene->title ?: 'Untitled Scene';

        DB::transaction(static function () use ($scene) {
            $scene->storylines()->detach();
            $scene->themes()->detach();
            $scene->delete();
        });

        return ['chapterId' => $chapterId, 'title' => $title];
    }

    public function deleteChapter(Novel $novel, int $chapterId): bool
    {
        $chapter = Chapter::query()->where('novel_id', $novel->id)->with('scenes')->find($chapterId);

        if (! $chapter) {
            return false;
        }

        DB::transaction(static function () use ($chapter) {
            foreach ($chapter->scenes as $scene) {
                $scene->storylines()->detach();
                $scene->delete();
            }
            $chapter->delete();
        });

        return true;
    }
}
