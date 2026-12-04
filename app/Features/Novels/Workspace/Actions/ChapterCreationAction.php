<?php

declare(strict_types=1);

namespace App\Features\Novels\Workspace\Actions;

use App\Models\Chapter;
use App\Models\Novel;
use App\Models\Scene;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ChapterCreationAction
{
    /**
     * @return array{chapter: Chapter, scene: Scene}
     */
    public function createWithInitialScene(Novel $novel, string $title): array
    {
        return DB::transaction(static function () use ($novel, $title) {
            $maxOrder = (int) ($novel->chapters()->whereNull('parent_id')->max('sort_order') ?? 0);
            $slug = Str::slug($title) . '-' . uniqid();

            $chapter = Chapter::create([
                'novel_id' => $novel->id,
                'title' => $title,
                'slug' => $slug,
                'sort_order' => $maxOrder + 1,
                'status' => 'draft',
            ]);

            $scene = Scene::create([
                'chapter_id' => $chapter->id,
                'title' => 'Scene 1',
                'sort_order' => 1,
                'status' => 'idea',
                'word_count' => 0,
            ]);

            return [
                'chapter' => $chapter,
                'scene' => $scene,
            ];
        });
    }
}
