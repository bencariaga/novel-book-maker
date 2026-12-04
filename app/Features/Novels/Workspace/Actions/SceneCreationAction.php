<?php

declare(strict_types=1);

namespace App\Features\Novels\Workspace\Actions;

use App\Models\Chapter;
use App\Models\Scene;
use Illuminate\Support\Facades\DB;

class SceneCreationAction
{
    public function create(Chapter $chapter, string $title): Scene
    {
        return DB::transaction(static function () use ($chapter, $title) {
            $maxOrder = (int) ($chapter->scenes()->max('sort_order') ?? 0);
            $resolvedTitle = trim($title) ?: 'Scene ' . ($maxOrder + 1);

            return Scene::create([
                'chapter_id' => $chapter->id,
                'title' => $resolvedTitle,
                'sort_order' => $maxOrder + 1,
                'status' => 'idea',
                'word_count' => 0,
            ]);
        });
    }
}
