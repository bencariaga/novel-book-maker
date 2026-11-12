<?php

namespace App\Services;

use App\Models\Chapter;
use App\Models\Novel;
use App\Models\Scene;
use Illuminate\Support\Str;

class ImportService
{
    /**
     * Import a text/markdown file into a novel, automatically splitting chapters on headers or scene breaks.
     */
    public function importContent(Novel $novel, string $rawText): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $rawText);
        $chaptersCreated = 0;
        $scenesCreated = 0;

        $currentChapter = null;
        $currentScene = null;
        $chapterSortOrder = (int) ($novel->chapters()->max('sort_order') ?? 0);
        $sceneSortOrder = 0;
        $buffer = [];

        $flushBuffer = function () use (&$currentScene, &$currentChapter, &$buffer) {
            $text = trim(implode("\n", $buffer));
            if ($text === '') {
                $buffer = [];

                return;
            }

            if ($currentScene) {
                $currentScene->content = ($currentScene->content ? $currentScene->content . "\n\n" : '') . $text;
                $currentScene->word_count = str_word_count(strip_tags($currentScene->content));
                $currentScene->save();
            } elseif ($currentChapter) {
                $currentChapter->content = ($currentChapter->content ? $currentChapter->content . "\n\n" : '') . $text;
                $currentChapter->save();
            }
            $buffer = [];
        };

        foreach ($lines as $line) {
            $trimmed = trim($line);

            // Level 1 or 2 markdown heading or "Chapter X" detected -> New Chapter
            if (preg_match('/^#{1,2}\s+(.+)$/', $trimmed, $matches) || preg_match('/^(Chapter\s+[0-9IVXLCDM]+[:\s\-]*.*)$/i', $trimmed, $matches)) {
                $flushBuffer();
                $chapterSortOrder++;
                $chapterTitle = trim($matches[1]);
                $slug = Str::slug($chapterTitle) . '-' . uniqid();

                $currentChapter = Chapter::create([
                    'novel_id' => $novel->id,
                    'title' => $chapterTitle,
                    'slug' => $slug,
                    'sort_order' => $chapterSortOrder,
                    'status' => 'draft',
                ]);
                $chaptersCreated++;
                $currentScene = null;
                $sceneSortOrder = 0;

                continue;
            }

            // Level 3 heading or scene break (* * * or ---) -> New Scene
            if (preg_match('/^#{3}\s+(.+)$/', $trimmed, $matches) || preg_match('/^(\*\s*\*\s*\*|---|\*\*\*)$/', $trimmed)) {
                $flushBuffer();

                if (!$currentChapter) {
                    $chapterSortOrder++;
                    $currentChapter = Chapter::create([
                        'novel_id' => $novel->id,
                        'title' => 'Chapter ' . $chapterSortOrder,
                        'slug' => 'chapter-' . $chapterSortOrder . '-' . uniqid(),
                        'sort_order' => $chapterSortOrder,
                        'status' => 'draft',
                    ]);
                    $chaptersCreated++;
                }

                $sceneSortOrder++;
                $sceneTitle = !empty($matches[1]) ? trim($matches[1]) : 'Scene ' . $sceneSortOrder;

                $currentScene = Scene::create([
                    'chapter_id' => $currentChapter->id,
                    'title' => $sceneTitle,
                    'sort_order' => $sceneSortOrder,
                    'status' => 'draft',
                ]);
                $scenesCreated++;

                continue;
            }

            $buffer[] = $line;
        }

        $flushBuffer();

        return [
            'chapters_created' => $chaptersCreated,
            'scenes_created' => $scenesCreated,
        ];
    }
}
