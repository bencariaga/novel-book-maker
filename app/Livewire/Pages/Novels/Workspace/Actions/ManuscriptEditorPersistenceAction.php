<?php

namespace App\Livewire\Pages\Novels\Workspace\Actions;

use App\Models\Chapter;
use App\Models\Novel;
use App\Models\Scene;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManuscriptEditorPersistenceAction
{
    public function __construct(
        private readonly SceneUpdateAction $sceneUpdateAction,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<int, int>  $storylineIds
     */
    public function saveScene(Novel $novel, int $sceneId, array $attributes, array $storylineIds): Scene
    {
        return $this->sceneUpdateAction->update($novel, $sceneId, $attributes, $storylineIds);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function saveChapter(Novel $novel, int $chapterId, array $attributes): Chapter
    {
        return DB::transaction(function () use ($novel, $chapterId, $attributes) {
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
