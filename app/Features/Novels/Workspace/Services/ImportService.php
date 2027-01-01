<?php

declare(strict_types=1);

namespace App\Features\Novels\Workspace\Services;

use App\Models\Chapter;
use App\Models\Character;
use App\Models\Event;
use App\Models\Genre;
use App\Models\Novel;
use App\Models\PlotPoint;
use App\Models\Scene;
use App\Models\Setting;
use App\Models\StoryArc;
use App\Models\Storyline;
use App\Models\Theme;
use App\Models\Timeline;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use InvalidArgumentException;
use LogicException;

class ImportService
{
    /**
     * Preview extracted structure from raw manuscript text without writing to database.
     */
    public function previewContent(string $rawText, string $filename = ''): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $rawText) ?: [];
        /** @var list<array{number: int, title: string, scenes: list<array<string, mixed>>}> $chapters */
        $chapters = [];
        /** @var array{number: int, title: string, scenes: list<array<string, mixed>>}|null $currentChapter */
        $currentChapter = null;
        /** @var array<string,mixed>|null $currentScene */
        $currentScene = null;
        /** @var list<string> $chapterBuffer */
        $chapterBuffer = [];
        $chapterNumber = 0;
        $sceneNumber = 0;
        $totalWords = 0;

        $flushChapterBuffer = static function () use (&$chapterBuffer, &$totalWords): void {
            if ($chapterBuffer !== []) {
                $content = trim(implode("\n", $chapterBuffer));
                $totalWords += str_word_count(strip_tags($content));
                $chapterBuffer = [];
            }
        };

        $flushSceneBuffer = static function () use (&$currentScene, &$totalWords) {
            if ($currentScene && ! empty($currentScene['buffer'])) {
                $content = trim(implode("\n", $currentScene['buffer']));
                $wc = str_word_count(strip_tags($content));
                $currentScene['word_count'] = $wc;
                $currentScene['content_preview'] = Str::limit($content, 120);
                $totalWords += $wc;
                unset($currentScene['buffer']);
            }
        };

        foreach ($lines as $line) {
            $trimmed = trim($line);

            // Level 1 or 2 markdown heading or "Chapter X" detected -> New Chapter
            $matches = [];
            if (preg_match('/^#{1,2}\s+(.+)$/', $trimmed, $matches) === 1) {
                $chapterTitle = trim($matches[1]);
            } elseif (preg_match('/^(Chapter\s+[0-9IVXLCDM]+[:\s\-]*.*)$/i', $trimmed, $matches) === 1) {
                $chapterTitle = trim($matches[1]);
            } else {
                $chapterTitle = null;
            }

            if ($chapterTitle !== null) {
                $flushSceneBuffer();
                $flushChapterBuffer();
                if ($currentScene && $currentChapter) {
                    $currentChapter['scenes'][] = $currentScene;
                    $currentScene = null;
                }
                if ($currentChapter) {
                    $chapters[] = $currentChapter;
                }

                $chapterNumber++;
                $currentChapter = [
                    'number' => $chapterNumber,
                    'title' => $chapterTitle,
                    'scenes' => [],
                ];
                $sceneNumber = 0;

                continue;
            }

            // Level 3 heading or scene break (* * * or ---) -> New Scene
            $matches = [];
            if (preg_match('/^#{3}\s+(.+)$/', $trimmed, $matches) === 1) {
                $sceneTitle = trim($matches[1]);
            } elseif (preg_match('/^(\*\s*\*\s*\*|---|\*\*\*)$/', $trimmed)) {
                $sceneTitle = null;
            } else {
                $sceneTitle = null;
            }

            if ($sceneTitle !== null || preg_match('/^(\*\s*\*\s*\*|---|\*\*\*)$/', $trimmed)) {
                $flushSceneBuffer();
                $flushChapterBuffer();
                if ($currentScene && $currentChapter) {
                    $currentChapter['scenes'][] = $currentScene;
                }

                if (! $currentChapter) {
                    $chapterNumber++;
                    $currentChapter = [
                        'number' => $chapterNumber,
                        'title' => 'Chapter ' . $chapterNumber,
                        'scenes' => [],
                    ];
                }

                $sceneNumber++;
                $sceneTitle = $sceneTitle ?: 'Scene ' . $sceneNumber;
                $currentScene = [
                    'number' => $sceneNumber,
                    'title' => $sceneTitle,
                    'word_count' => 0,
                    'content_preview' => '',
                    'buffer' => [],
                ];

                continue;
            }

            if ($currentScene) {
                $currentScene['buffer'][] = $line;
            } elseif ($currentChapter) {
                if ($trimmed !== '') {
                    $chapterBuffer[] = $line;
                }
            } else {
                if ($trimmed !== '') {
                    $chapterNumber++;
                    $currentChapter = [
                        'number' => $chapterNumber,
                        'title' => 'Chapter ' . $chapterNumber,
                        'scenes' => [],
                    ];
                    $chapterBuffer[] = $line;
                }
            }
        }

        $flushSceneBuffer();
        $flushChapterBuffer();
        if ($currentScene && $currentChapter) {
            $currentChapter['scenes'][] = $currentScene;
        }
        if ($currentChapter) {
            $chapters[] = $currentChapter;
        }

        $totalScenes = array_sum(array_map(static fn ($c) => \count($c['scenes']), $chapters));

        return [
            'filename' => $filename,
            'file_size' => \strlen($rawText),
            'chapter_count' => \count($chapters),
            'scene_count' => $totalScenes,
            'total_words' => $totalWords,
            'chapters' => $chapters,
        ];
    }

    /**
     * Import a text/markdown file into a novel, automatically splitting chapters on headers or scene breaks.
     * Options:
     * - mode: 'append' (default) or 'replace' (replaces existing chapters/scenes)
     */
    public function importContent(Novel $novel, string $rawText, array $options = []): array
    {
        $mode = $options['mode'] ?? 'append';

        if (! \is_string($mode) || ! \in_array($mode, ['append', 'replace'], true)) {
            throw new InvalidArgumentException('Unsupported manuscript import mode.');
        }

        return DB::transaction(function () use ($novel, $rawText, $mode) {
            if ($mode === 'replace') {
                // Safely delete existing chapters and their scenes
                $this->deleteChapters($novel);
            }

            $lines = preg_split('/\r\n|\r|\n/', $rawText) ?: [];
            $chaptersCreated = 0;
            $scenesCreated = 0;

            /** @var Chapter|null $currentChapter */
            $currentChapter = null;
            /** @var Scene|null $currentScene */
            $currentScene = null;
            $chapterSortOrder = (int) ($novel->chapters()->max('sort_order') ?? 0);
            $sceneSortOrder = 0;
            $buffer = [];

            $createChapter = static function (string $title) use (
                $novel,
                &$chapterSortOrder,
                &$chaptersCreated,
            ): Chapter {
                $chapterSortOrder++;
                $chapter = Chapter::create([
                    'novel_id' => $novel->id,
                    'title' => $title,
                    'slug' => Str::slug($title) . '-' . uniqid(),
                    'sort_order' => $chapterSortOrder,
                    'status' => 'draft',
                ]);
                $chaptersCreated++;

                return $chapter;
            };

            $flushBuffer = static function () use (
                &$currentScene,
                &$currentChapter,
                &$buffer,
                $createChapter,
                &$chapterSortOrder,
            ) {
                $text = trim(implode("\n", $buffer));
                if ($text === '') {
                    $buffer = [];

                    return;
                }

                if ($currentScene) {
                    $currentScene->content = ($currentScene->content ? $currentScene->content . "\n\n" : '') . $text;
                    $currentScene->word_count = str_word_count(strip_tags($currentScene->content));
                    $currentScene->save();
                } else {
                    if (! $currentChapter) {
                        $currentChapter = $createChapter('Chapter ' . ($chapterSortOrder + 1));
                    }

                    $currentChapter->content =
                        ($currentChapter->content ? $currentChapter->content . "\n\n" : '') . $text;
                    $currentChapter->save();
                }
                $buffer = [];
            };

            foreach ($lines as $line) {
                $trimmed = trim($line);

                // Level 1 or 2 markdown heading or "Chapter X" detected -> New Chapter
                $matches = [];
                if (preg_match('/^#{1,2}\s+(.+)$/', $trimmed, $matches) === 1) {
                    $chapterTitle = trim($matches[1]);
                } elseif (preg_match('/^(Chapter\s+[0-9IVXLCDM]+[:\s\-]*.*)$/i', $trimmed, $matches) === 1) {
                    $chapterTitle = trim($matches[1]);
                } else {
                    $chapterTitle = null;
                }

                if ($chapterTitle !== null) {
                    $flushBuffer();
                    $currentChapter = $createChapter($chapterTitle);
                    $currentScene = null;
                    $sceneSortOrder = 0;

                    continue;
                }

                // Level 3 heading or scene break (* * * or ---) -> New Scene
                $matches = [];
                if (preg_match('/^#{3}\s+(.+)$/', $trimmed, $matches) === 1) {
                    $sceneTitle = trim($matches[1]);
                } elseif (preg_match('/^(\*\s*\*\s*\*|---|\*\*\*)$/', $trimmed)) {
                    $sceneTitle = null;
                } else {
                    $sceneTitle = null;
                }

                if ($sceneTitle !== null || preg_match('/^(\*\s*\*\s*\*|---|\*\*\*)$/', $trimmed)) {
                    $flushBuffer();

                    if (! $currentChapter) {
                        $currentChapter = $createChapter('Chapter ' . ($chapterSortOrder + 1));
                    }

                    $sceneSortOrder++;
                    $sceneTitle = $sceneTitle ?: 'Scene ' . $sceneSortOrder;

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
        });
    }

    /**
     * Validate project JSON structure and return parsed summary info or error.
     */
    public function validateProjectJson(string $jsonString): array
    {
        $data = json_decode($jsonString, true);

        if (json_last_error() !== JSON_ERROR_NONE || ! \is_array($data)) {
            return [
                'valid' => false,
                'error' => 'Invalid JSON archive: ' . json_last_error_msg(),
            ];
        }

        $version = $data['format_version'] ?? null;

        if ($version !== '1.0') {
            $version ??= 'unknown';

            return [
                'valid' => false,
                'error' =>
                    'Unsupported project format version: ' . (\is_scalar($version) ? (string) $version : 'unknown'),
            ];
        }

        $novel = $data['novel'] ?? null;
        if (! \is_array($novel) || ! \is_string($novel['title'] ?? null) || trim($novel['title']) === '') {
            return [
                'valid' => false,
                'error' => 'Malformed project archive: missing novel title.',
            ];
        }

        $error = $this->validateProjectData($data);

        if ($error !== null) {
            return [
                'valid' => false,
                'error' => $error,
            ];
        }

        $chapters = $this->projectRecords($data, 'chapters');
        $totalScenes = 0;
        foreach ($chapters as $ch) {
            $totalScenes += \count($this->projectRecords($ch, 'scenes'));
        }

        return [
            'valid' => true,
            'title' => $data['novel']['title'] ?? 'Untitled',
            'author' => $data['novel']['author_name'] ?? 'Unknown',
            'exported_at' => $data['exported_at'] ?? 'Unknown',
            'chapter_count' => \count($chapters),
            'scene_count' => $totalScenes,
            'storyline_count' => \count($data['storylines'] ?? []),
            'character_count' => \count($data['characters'] ?? []),
            'setting_count' => \count($data['settings'] ?? []),
            'timeline_count' => \count($data['timelines'] ?? []),
            'plot_point_count' => \count($data['plot_points'] ?? []),
            'data' => $data,
        ];
    }

    /**
     * Restore a complete novel project archive into a target novel or create as new novel.
     *
     * @param  array<array-key, mixed>  $projectData
     * @param  array<array-key, mixed>  $options
     * @return array<string, int>
     */
    public function importProject(Novel $targetNovel, array $projectData, array $options = []): array
    {
        $error = $this->validateProjectData($projectData);

        if ($error !== null) {
            throw new InvalidArgumentException($error);
        }

        $mode = $options['mode'] ?? 'merge';

        if (! \is_string($mode) || ! \in_array($mode, ['merge', 'replace'], true)) {
            throw new InvalidArgumentException('Unsupported project import mode.');
        }

        return DB::transaction(function () use ($targetNovel, $projectData, $mode) {
            $franchiseId = $targetNovel->franchise_id ?? $targetNovel->franchise?->id;

            if ($franchiseId === null) {
                $this->validateFranchiseOwnershipForProject($projectData);
            }

            if ($mode === 'replace') {
                $this->clearNovelForProjectReplace($targetNovel, $projectData);
            }

            $this->importProjectNovelMetadata($targetNovel, $projectData, $franchiseId);

            $characterData = $this->projectRecords($projectData, 'characters');
            ['characterMap' => $characterMap, 'newCharacterIds' => $newCharacterIds] = $this->importProjectCharacters(
                $targetNovel,
                $characterData,
                $franchiseId,
            );
            $settingMap = $this->importProjectSettings($targetNovel, $projectData, $franchiseId);
            $this->importProjectCharacterDetails(
                $characterData,
                $characterMap,
                $settingMap,
                $franchiseId,
            );
            $storylineMap = $this->importProjectStorylines($targetNovel, $projectData);
            $this->importProjectTimelines($targetNovel, $projectData, $franchiseId);

            [
                'importedChapters' => $importedChapters,
                'importedScenes' => $importedScenes,
                'importedChapterMap' => $importedChapterMap,
            ] = $this->importProjectChaptersAndScenes(
                $targetNovel,
                $projectData,
                $franchiseId,
                $characterMap,
                $settingMap,
                $storylineMap,
            );

            $this->updateImportedCharacterChapterBounds(
                $targetNovel,
                $characterData,
                $characterMap,
                $newCharacterIds,
                $importedChapterMap,
            );
            $this->importProjectStoryArcs($targetNovel, $projectData, $characterMap, $importedChapterMap);
            $this->importProjectPlotPoints($targetNovel, $projectData);

            return [
                'chapters_imported' => $importedChapters,
                'scenes_imported' => $importedScenes,
                'storylines_imported' => \count($storylineMap),
                'characters_imported' => \count($characterMap),
            ];
        });
    }

    /**
     * @param  array<string, mixed>  $projectData
     */
    private function validateFranchiseOwnershipForProject(array $projectData): void
    {
        $franchiseOwnedCollections = [
            'characters' => $this->projectRecords($projectData, 'characters'),
            'settings' => $this->projectRecords($projectData, 'settings'),
            'timelines' => $this->projectRecords($projectData, 'timelines'),
            'themes' => $this->projectRecords($projectData, 'themes'),
        ];

        foreach ($franchiseOwnedCollections as $collection => $entities) {
            foreach ($entities as $entityData) {
                if (! empty($entityData['name'])) {
                    throw new InvalidArgumentException(
                        "Cannot import {$collection} into a novel without an associated franchise.",
                    );
                }
            }
        }
    }

    /**
     * @param  array<string, mixed>  $projectData
     */
    private function clearNovelForProjectReplace(Novel $targetNovel, array $projectData): void
    {
        if (\array_key_exists('story_arcs', $projectData)) {
            $targetNovel->storyArcs()->delete();
        }

                $this->deleteChapters($targetNovel);
                $targetNovel->plotPoints()->delete();
                $targetNovel->timelines()->delete();
                $targetNovel->storylines()->delete();
                $targetNovel->characters()->detach();
                $targetNovel->settings()->detach();

                if (\array_key_exists('themes', $projectData)) {
                    $targetNovel->themes()->detach();
                }

                if (\array_key_exists('genres', $projectData)) {
                    $targetNovel->genres()->detach();
                }

                if (\array_key_exists('narrative_settings', $projectData)) {
                    $targetNovel->narrativeSettings()->delete();
                }

        if (\array_key_exists('metadata', $projectData)) {
            $targetNovel->metadata()->delete();
        }
    }

    /**
     * @param  array<string, mixed>  $projectData
     */
    private function importProjectNovelMetadata(Novel $targetNovel, array $projectData, ?int $franchiseId): void
    {
            $novelData = $projectData['novel'] ?? [];
            if (! empty($novelData)) {
                $targetNovel->update([
                    'subtitle' => $novelData['subtitle'] ?? $targetNovel->subtitle,
                    'blurb' => $novelData['blurb'] ?? $targetNovel->blurb,
                    'premise_one_sentence' => $novelData['premise_one_sentence'] ?? $targetNovel->premise_one_sentence,
                    'premise_one_paragraph' =>
                        $novelData['premise_one_paragraph'] ?? $targetNovel->premise_one_paragraph,
                    'premise_one_page' => $novelData['premise_one_page'] ?? $targetNovel->premise_one_page,
                    'full_synopsis' => $novelData['full_synopsis'] ?? $targetNovel->full_synopsis,
                ]);
            }

            if (\is_array($projectData['narrative_settings'] ?? null)) {
                $targetNovel->narrativeSettings()->updateOrCreate(
                    [],
                    $projectData['narrative_settings'],
                );
            }

            foreach ($this->projectRecords($projectData, 'metadata') as $metadata) {
                $targetNovel->metadata()->updateOrCreate(
                    ['meta_key' => $metadata['key']],
                    ['meta_value' => $metadata['value'] ?? null],
                );
            }

            foreach ($this->projectRecords($projectData, 'themes') as $themeData) {
                $themeName = $themeData['name'] ?? null;

                if (! \is_string($themeName) || trim($themeName) === '') {
                    continue;
                }

                $theme = Theme::query()
                    ->where('franchise_id', $franchiseId)
                    ->where('name', $themeName)
                    ->first();

                if ($theme === null) {
                    if ($franchiseId === null) {
                        throw new InvalidArgumentException(
                            'Cannot import a theme into a novel without an associated franchise.',
                        );
                    }

                    $theme = Theme::create([
                        'franchise_id' => $franchiseId,
                        'name' => $themeName,
                        'slug' => Str::slug($themeName) . '-' . uniqid(),
                        'description' => $themeData['description'] ?? null,
                    ]);
                }

                if (! $targetNovel->themes()->where('theme_id', $theme->id)->exists()) {
                    $targetNovel->themes()->attach(
                        $theme->id,
                        ['description' => $themeData['novel_description'] ?? null],
                    );
                }
            }

            foreach ($this->projectRecords($projectData, 'genres') as $genreData) {
                $genreName = $genreData['name'] ?? null;

                if (! \is_string($genreName) || trim($genreName) === '') {
                    continue;
                }

                $genre = $franchiseId === null
                    ? null
                    : Genre::query()
                        ->where('franchise_id', $franchiseId)
                        ->where('name', $genreName)
                        ->first();

                if ($genre === null) {
                    $genre = Genre::query()
                        ->whereNull('franchise_id')
                        ->where('name', $genreName)
                        ->first();
                }

                if ($genre === null) {
                    if ($franchiseId === null) {
                        throw new InvalidArgumentException(
                            'Cannot import a genre into a standalone novel unless it already exists globally.',
                        );
                    }

                    $genre = Genre::create([
                        'franchise_id' => $franchiseId,
                        'name' => $genreName,
                        'slug' => Str::slug($genreName) . '-' . uniqid(),
                        'description' => $genreData['description'] ?? null,
                    ]);
                }

                $targetNovel->genres()->syncWithoutDetaching([$genre->id]);
            }

    }

    /**
     * @param  list<array<string, mixed>>  $characterData
     * @return array{characterMap: array<string, Character>, newCharacterIds: array<int, true>}
     */
    private function importProjectCharacters(Novel $targetNovel, array $characterData, ?int $franchiseId): array
    {
        $characterMap = [];
        $newCharacterIds = [];

        foreach ($characterData as $charData) {
            $name = $charData['name'] ?? null;

            if (! \is_string($name) || $name === '') {
                continue;
            }

            $character = Character::firstOrCreate(
                [
                    'franchise_id' => $franchiseId,
                    'name' => $name,
                ],
                [
                    'full_name' => $charData['full_name'] ?? null,
                    'alias' => $charData['alias'] ?? null,
                    'status' => $charData['status'] ?? 'active',
                    'summary' => $charData['summary'] ?? $charData['description'] ?? null,
                ],
            );
            $characterMap[$name] = $character;

            if (! $targetNovel->characters()->where('character_id', $character->id)->exists()) {
                $targetNovel->characters()->attach($character->id, [
                    'role' => $charData['role'] ?? 'Supporting',
                    'significance' => $charData['significance'] ?? 'major',
                    'description' => $charData['description'] ?? null,
                ]);
                $newCharacterIds[$character->id] = true;
            }
        }

        return [
            'characterMap' => $characterMap,
            'newCharacterIds' => $newCharacterIds,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $characterData
     * @param  array<string, Character>  $characterMap
     * @param  array<string, Setting>  $settingMap
     */
    private function importProjectCharacterDetails(
        array $characterData,
        array $characterMap,
        array $settingMap,
        ?int $franchiseId,
    ): void {
        foreach ($characterData as $charData) {
            $name = $charData['name'] ?? null;
            $character = \is_string($name) ? ($characterMap[$name] ?? null) : null;

            if ($character === null) {
                continue;
            }

            $profile = $charData['profile'] ?? null;
            if (\is_array($profile)) {
                $profileSetting = $profile['setting'] ?? null;
                $setting = null;

                if (\is_array($profileSetting)) {
                    $settingName = $profileSetting['name'];
                    $setting = $settingMap[$settingName] ?? null;

                    if ($setting === null && $franchiseId !== null) {
                        $setting = Setting::firstOrCreate(
                            [
                                'franchise_id' => $franchiseId,
                                'name' => $settingName,
                            ],
                            [
                                'slug' => Str::slug($settingName) . '-' . uniqid(),
                                'setting_type' => $profileSetting['setting_type'] ?? 'Location',
                                'description' => $profileSetting['description'] ?? null,
                            ],
                        );
                    }
                }

                $character->profile()->firstOrCreate([], [
                    'age' => $profile['age'] ?? null,
                    'birth_place' => $profile['birth_place'] ?? null,
                    'gender' => $profile['gender'] ?? null,
                    'orientation' => $profile['orientation'] ?? null,
                    'bio' => $profile['bio'] ?? null,
                    'appearance' => $profile['appearance'] ?? null,
                    'setting_id' => $setting?->id,
                ]);
            }

            $personality = $charData['personality'] ?? null;
            if (\is_array($personality)) {
                $character->personality()->firstOrCreate([], $personality);
            }
        }

        foreach ($characterData as $charData) {
            $name = $charData['name'] ?? null;
            $character = \is_string($name) ? ($characterMap[$name] ?? null) : null;

            if ($character === null) {
                continue;
            }

            $relationships = $charData['relationships'] ?? [];

            if (! \is_array($relationships)) {
                continue;
            }

            foreach ($relationships as $relationshipData) {
                $relatedCharacter = $characterMap[$relationshipData['related_character_name']] ?? null;

                if ($relatedCharacter === null) {
                    throw new LogicException('Validated character relationship was not imported.');
                }

                $character->relationships()->firstOrCreate(
                    [
                        'related_character_id' => $relatedCharacter->id,
                        'type' => $relationshipData['type'],
                    ],
                    [
                        'description' => $relationshipData['description'] ?? null,
                    ],
                );
            }
        }
    }

    /**
     * @param  array<string, mixed>  $projectData
     * @return array<string, Setting>
     */
    private function importProjectSettings(Novel $targetNovel, array $projectData, ?int $franchiseId): array
    {
        $settingMap = [];
            foreach ($this->projectRecords($projectData, 'settings') as $setData) {
                if (empty($setData['name'])) {
                    continue;
                }

                $setting = Setting::firstOrCreate(
                    [
                        'franchise_id' => $franchiseId,
                        'name' => $setData['name'],
                    ],
                    [
                        'slug' => Str::slug($setData['name']) . '-' . uniqid(),
                        'setting_type' => $setData['setting_type'] ?? 'Location',
                        'description' => $setData['description'] ?? null,
                    ],
                );
                $settingMap[$setData['name']] = $setting;

                if (! $targetNovel->settings()->where('setting_id', $setting->id)->exists()) {
                    $targetNovel->settings()->attach($setting->id);
                }
            }

        return $settingMap;
    }

    /**
     * @param  array<string, mixed>  $projectData
     * @return array<string, Storyline>
     */
    private function importProjectStorylines(Novel $targetNovel, array $projectData): array
    {
        $storylineMap = [];
            foreach ($this->projectRecords($projectData, 'storylines') as $slData) {
                if (empty($slData['title'])) {
                    continue;
                }

                $storyline = Storyline::firstOrCreate(
                    [
                        'novel_id' => $targetNovel->id,
                        'title' => $slData['title'],
                    ],
                    [
                        'color' => $slData['color'] ?? '#0d9488',
                        'description' => $slData['description'] ?? null,
                        'sort_order' => (int) ($slData['sort_order'] ?? 1),
                    ],
                );
                $storylineMap[$slData['title']] = $storyline;
            }

        return $storylineMap;
    }

    /**
     * @param  array<string, mixed>  $projectData
     */
    private function importProjectTimelines(Novel $targetNovel, array $projectData, ?int $franchiseId): void
    {
            foreach ($this->projectRecords($projectData, 'timelines') as $tlData) {
                if (empty($tlData['name'])) {
                    continue;
                }

                $timeline = Timeline::firstOrCreate(
                    [
                        'franchise_id' => $franchiseId,
                        'novel_id' => $targetNovel->id,
                        'name' => $tlData['name'],
                    ],
                    [
                        'description' => $tlData['description'] ?? null,
                        'scope' => 'novel',
                    ],
                );

                foreach ($this->projectRecords($tlData, 'events') as $teData) {
                    if (empty($teData['event_name'])) {
                        continue;
                    }

                    $canonicalEvent = Event::firstOrCreate(
                        [
                            'franchise_id' => $franchiseId,
                            'name' => $teData['event_name'],
                        ],
                        [
                            'slug' => Str::slug($teData['event_name']) . '-' . uniqid(),
                            'description' => $teData['event_description'] ?? null,
                        ],
                    );

                    $timeline->events()->firstOrCreate(
                        [
                            'event_id' => $canonicalEvent->id,
                        ],
                        [
                            'date_label' => $teData['date_label'] ?? 'Unknown date',
                            'sort_order' => (int) ($teData['sort_order'] ?? 1),
                            'importance' => $teData['importance'] ?? 'normal',
                            'notes' => $teData['notes'] ?? null,
                        ],
                    );
                }
            }

    }

    /**
     * @param  array<string, mixed>  $projectData
     * @param  array<string, Character>  $characterMap
     * @param  array<string, Setting>  $settingMap
     * @param  array<string, Storyline>  $storylineMap
     * @return array{importedChapters: int, importedScenes: int, importedChapterMap: array<int, Chapter>}
     */
    private function importProjectChaptersAndScenes(
        Novel $targetNovel,
        array $projectData,
        ?int $franchiseId,
        array $characterMap,
        array $settingMap,
        array $storylineMap,
    ): array {
            $importedChapters = 0;
            $importedScenes = 0;
            $importedChapterMap = [];
            $chapterSort = (int) ($targetNovel->chapters()->max('sort_order') ?? 0);

            foreach ($this->projectRecords($projectData, 'chapters') as $chapterIndex => $chData) {
                $chapterSort++;
                $chapter = Chapter::create([
                    'novel_id' => $targetNovel->id,
                    'title' => $chData['title'] ?? "Chapter {$chapterSort}",
                    'slug' => Str::slug($chData['title'] ?? 'chapter') . '-' . uniqid(),
                    'content' => $chData['content'] ?? null,
                    'summary' => $chData['summary'] ?? null,
                    'sort_order' => $chapterSort,
                    'status' => $chData['status'] ?? 'draft',
                ]);
                $importedChapters++;
                $importedChapterMap[$chapterIndex] = $chapter;

                $sceneSort = 0;
                foreach ($this->projectRecords($chData, 'scenes') as $scData) {
                    $sceneSort++;

                    // Resolve foreign links by name
                    $povId = null;
                    if (! empty($scData['pov_character_name'])) {
                        $povId = $characterMap[$scData['pov_character_name']]->id ?? null;
                    }

                    $settingId = null;
                    if (! empty($scData['setting_name'])) {
                        $settingId = $settingMap[$scData['setting_name']]->id ?? Setting::query()
                            ->where('franchise_id', $franchiseId)
                            ->where('name', $scData['setting_name'])
                            ->value('id');
                    }

                    $eventId = null;
                    if (! empty($scData['event_name'])) {
                        $eventId = Event::where('franchise_id', $franchiseId)
                            ->where('name', $scData['event_name'])
                            ->value('id');
                    }

                    $scene = Scene::create([
                        'chapter_id' => $chapter->id,
                        'title' => $scData['title'] ?? "Scene {$sceneSort}",
                        'content' => $scData['content'] ?? null,
                        'summary' => $scData['summary'] ?? null,
                        'notes' => $scData['notes'] ?? null,
                        'sort_order' => $sceneSort,
                        'target_words' => $scData['target_words'] ?? 0,
                        'word_count' => str_word_count(strip_tags($scData['content'] ?? '')),
                        'status' => $scData['status'] ?? 'draft',
                        'pov_character_id' => $povId,
                        'setting_id' => $settingId,
                        'event_id' => $eventId,
                    ]);
                    $importedScenes++;

                    $characterIds = [];
                    foreach ($this->projectStrings($scData, 'appearing_character_names') as $characterName) {
                        if (isset($characterMap[$characterName])) {
                            $characterIds[] = $characterMap[$characterName]->id;
                        }
                    }
                    $scene->characters()->sync(array_values(array_unique($characterIds)));

                    // Attach storylines
                    $storylineNames = $this->projectStrings($scData, 'storyline_names');

                    if ($storylineNames !== []) {
                        $storylineIds = [];
                        foreach ($storylineNames as $slName) {
                            if (! isset($storylineMap[$slName])) {
                                continue;
                            }

                            $storylineIds[] = $storylineMap[$slName]->id;
                        }
                        if (! empty($storylineIds)) {
                            $scene->storylines()->sync($storylineIds);
                        }
                    }
                }
            }

        return [
            'importedChapters' => $importedChapters,
            'importedScenes' => $importedScenes,
            'importedChapterMap' => $importedChapterMap,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $characterData
     * @param  array<string, Character>  $characterMap
     * @param  array<int, true>  $newCharacterIds
     * @param  array<int, Chapter>  $importedChapterMap
     */
    private function updateImportedCharacterChapterBounds(
        Novel $targetNovel,
        array $characterData,
        array $characterMap,
        array $newCharacterIds,
        array $importedChapterMap,
    ): void {
        foreach ($characterData as $charData) {
                $character = $characterMap[$charData['name'] ?? ''] ?? null;

                if ($character === null || ! isset($newCharacterIds[$character->id])) {
                    continue;
                }

                $targetNovel->characters()->updateExistingPivot($character->id, [
                    'first_chapter_id' => $this->chapterIdFromIndex(
                        $charData,
                        'first_chapter_index',
                        $importedChapterMap,
                    ),
                    'last_chapter_id' => $this->chapterIdFromIndex(
                        $charData,
                        'last_chapter_index',
                        $importedChapterMap,
                    ),
                ]);
            }

    }

    /**
     * @param  array<string, mixed>  $projectData
     * @param  array<string, Character>  $characterMap
     * @param  array<int, Chapter>  $importedChapterMap
     */
    private function importProjectStoryArcs(
        Novel $targetNovel,
        array $projectData,
        array $characterMap,
        array $importedChapterMap,
    ): void {
        foreach ($this->projectRecords($projectData, 'story_arcs') as $arcData) {
                $arcName = $arcData['name'] ?? null;

                if (! \is_string($arcName) || trim($arcName) === '') {
                    continue;
                }

                $arc = StoryArc::firstOrCreate(
                    [
                        'novel_id' => $targetNovel->id,
                        'name' => $arcName,
                    ],
                    [
                        'arc_type' => $arcData['arc_type'] ?? null,
                        'description' => $arcData['description'] ?? null,
                        'start_chapter_id' => $this->chapterIdFromIndex(
                            $arcData,
                            'start_chapter_index',
                            $importedChapterMap,
                        ),
                        'end_chapter_id' => $this->chapterIdFromIndex(
                            $arcData,
                            'end_chapter_index',
                            $importedChapterMap,
                        ),
                    ],
                );

                $arcCharacters = [];
                foreach ($this->projectRecords($arcData, 'characters') as $arcCharacter) {
                    $character = $characterMap[$arcCharacter['name'] ?? ''] ?? null;

                    if ($character !== null && ! $arc->characters()->where('character_id', $character->id)->exists()) {
                        $arcCharacters[$character->id] = ['role' => $arcCharacter['role'] ?? null];
                    }
                }

                if ($arcCharacters !== []) {
                    $arc->characters()->attach($arcCharacters);
                }
            }

    }

    /**
     * @param  array<string, mixed>  $projectData
     */
    private function importProjectPlotPoints(Novel $targetNovel, array $projectData): void
    {
        foreach ($this->projectRecords($projectData, 'plot_points') as $ppData) {
                if (empty($ppData['title'])) {
                    continue;
                }

                PlotPoint::create([
                    'novel_id' => $targetNovel->id,
                    'title' => $ppData['title'],
                    'plot_point_type' => $ppData['plot_point_type'] ?? 'Major Plot Point',
                    'description' => $ppData['description'] ?? null,
                    'sort_order' => (int) ($ppData['sort_order'] ?? 0),
                ]);
            }
    }

    /**
     * Validate the record collections used by project import before they are iterated or persisted.
     *
     * @param  array<string, mixed>  $data
     */
    private function validateProjectData(array $data): ?string
    {
        $rules = [
            'novel' => ['sometimes', 'nullable', 'array'],
            'novel.title' => ['sometimes', 'nullable', 'string'],
            'novel.subtitle' => ['sometimes', 'nullable', 'string'],
            'novel.author_name' => ['sometimes', 'nullable', 'string'],
            'novel.slug' => ['sometimes', 'nullable', 'string'],
            'novel.blurb' => ['sometimes', 'nullable', 'string'],
            'novel.status' => ['sometimes', 'nullable', 'string'],
            'novel.novel_type' => ['sometimes', 'nullable', 'string'],
            'novel.premise_one_sentence' => ['sometimes', 'nullable', 'string'],
            'novel.premise_one_paragraph' => ['sometimes', 'nullable', 'string'],
            'novel.premise_one_page' => ['sometimes', 'nullable', 'string'],
            'novel.full_synopsis' => ['sometimes', 'nullable', 'string'],
            'narrative_settings' => [
                'sometimes',
                'nullable',
                'array:point_of_view,narrative_person,tense,narrative_style,description',
            ],
            'narrative_settings.point_of_view' => ['sometimes', 'nullable', 'string'],
            'narrative_settings.narrative_person' => ['sometimes', 'nullable', 'string'],
            'narrative_settings.tense' => ['sometimes', 'nullable', 'string'],
            'narrative_settings.narrative_style' => ['sometimes', 'nullable', 'string'],
            'narrative_settings.description' => ['sometimes', 'nullable', 'string'],
            'metadata' => ['sometimes', 'nullable', 'list'],
            'metadata.*' => ['array'],
            'metadata.*.key' => ['required', 'string'],
            'metadata.*.value' => ['sometimes', 'nullable', 'string'],
            'chapters' => ['sometimes', 'nullable', 'list'],
            'chapters.*' => ['array'],
            'chapters.*.title' => ['sometimes', 'nullable', 'string'],
            'chapters.*.content' => ['sometimes', 'nullable', 'string'],
            'chapters.*.summary' => ['sometimes', 'nullable', 'string'],
            'chapters.*.status' => ['sometimes', 'nullable', 'string'],
            'chapters.*.scenes' => ['sometimes', 'nullable', 'list'],
            'chapters.*.scenes.*' => ['array'],
            'chapters.*.scenes.*.title' => ['sometimes', 'nullable', 'string'],
            'chapters.*.scenes.*.content' => ['sometimes', 'nullable', 'string'],
            'chapters.*.scenes.*.summary' => ['sometimes', 'nullable', 'string'],
            'chapters.*.scenes.*.notes' => ['sometimes', 'nullable', 'string'],
            'chapters.*.scenes.*.status' => ['sometimes', 'nullable', 'string'],
            'chapters.*.scenes.*.pov_character_name' => ['sometimes', 'nullable', 'string'],
            'chapters.*.scenes.*.appearing_character_names' => ['sometimes', 'nullable', 'list'],
            'chapters.*.scenes.*.appearing_character_names.*' => ['string'],
            'chapters.*.scenes.*.setting_name' => ['sometimes', 'nullable', 'string'],
            'chapters.*.scenes.*.event_name' => ['sometimes', 'nullable', 'string'],
            'chapters.*.scenes.*.storyline_names' => ['sometimes', 'nullable', 'list'],
            'chapters.*.scenes.*.storyline_names.*' => ['string'],
            'storylines' => ['sometimes', 'nullable', 'list'],
            'storylines.*' => ['array'],
            'storylines.*.title' => ['sometimes', 'nullable', 'string'],
            'storylines.*.color' => [
                'sometimes',
                'nullable',
                'string',
                'regex:/\A#[0-9A-Fa-f]{6}\z/',
            ],
            'storylines.*.description' => ['sometimes', 'nullable', 'string'],
            'storylines.*.sort_order' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'plot_points' => ['sometimes', 'nullable', 'list'],
            'plot_points.*' => ['array'],
            'plot_points.*.title' => ['sometimes', 'nullable', 'string'],
            'plot_points.*.plot_point_type' => ['sometimes', 'nullable', 'string'],
            'plot_points.*.description' => ['sometimes', 'nullable', 'string'],
            'plot_points.*.sort_order' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'characters' => ['sometimes', 'nullable', 'list'],
            'characters.*' => ['array'],
            'characters.*.name' => ['sometimes', 'nullable', 'string'],
            'characters.*.full_name' => ['sometimes', 'nullable', 'string'],
            'characters.*.alias' => ['sometimes', 'nullable', 'string'],
            'characters.*.status' => ['sometimes', 'nullable', 'string', 'in:active,inactive,deceased,unknown'],
            'characters.*.role' => ['sometimes', 'nullable', 'string'],
            'characters.*.significance' => ['sometimes', 'nullable', 'string'],
            'characters.*.description' => ['sometimes', 'nullable', 'string'],
            'characters.*.summary' => ['sometimes', 'nullable', 'string'],
            'characters.*.first_chapter_index' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'characters.*.last_chapter_index' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'characters.*.profile' => [
                'sometimes',
                'nullable',
                'array:age,birth_place,gender,orientation,bio,appearance,setting',
            ],
            'characters.*.profile.age' => ['sometimes', 'nullable', 'string'],
            'characters.*.profile.birth_place' => ['sometimes', 'nullable', 'string'],
            'characters.*.profile.gender' => ['sometimes', 'nullable', 'string'],
            'characters.*.profile.orientation' => ['sometimes', 'nullable', 'string'],
            'characters.*.profile.bio' => ['sometimes', 'nullable', 'string'],
            'characters.*.profile.appearance' => ['sometimes', 'nullable', 'string'],
            'characters.*.profile.setting' => ['sometimes', 'nullable', 'array:name,setting_type,description'],
            'characters.*.profile.setting.name' => ['sometimes', 'required', 'string'],
            'characters.*.profile.setting.setting_type' => ['sometimes', 'nullable', 'string'],
            'characters.*.profile.setting.description' => ['sometimes', 'nullable', 'string'],
            'characters.*.personality' => [
                'sometimes',
                'nullable',
                'array:overview,temperament,mannerisms,mbti_energy,mbti_information,mbti_decision,mbti_lifestyle,mbti_notes,enneagram_type,enneagram_wing,enneagram_motivations,enneagram_fears,enneagram_desires,enneagram_tendencies,enneagram_notes,big_five_openness,big_five_conscientiousness,big_five_extraversion,big_five_agreeableness,big_five_neuroticism,big_five_openness_notes,big_five_conscientiousness_notes,big_five_extraversion_notes,big_five_agreeableness_notes,big_five_neuroticism_notes,big_five_notes,tki_competing,tki_collaborating,tki_compromising,tki_avoiding,tki_accommodating,tki_assertiveness,tki_cooperativeness,tki_examples,tki_notes,expected_tendencies,expected_strengths,expected_weaknesses,expected_development,expected_changes,expected_notes',
            ],
            'characters.*.personality.overview' => ['sometimes', 'nullable', 'string'],
            'characters.*.personality.temperament' => ['sometimes', 'nullable', 'string'],
            'characters.*.personality.mannerisms' => ['sometimes', 'nullable', 'string'],
            'characters.*.personality.mbti_energy' => ['sometimes', 'nullable', 'string', 'in:E,I'],
            'characters.*.personality.mbti_information' => ['sometimes', 'nullable', 'string', 'in:S,N'],
            'characters.*.personality.mbti_decision' => ['sometimes', 'nullable', 'string', 'in:T,F'],
            'characters.*.personality.mbti_lifestyle' => ['sometimes', 'nullable', 'string', 'in:J,P'],
            'characters.*.personality.enneagram_type' => ['sometimes', 'nullable', 'integer', 'between:1,9'],
            'characters.*.personality.enneagram_wing' => ['sometimes', 'nullable', 'integer', 'between:1,9'],
            'characters.*.personality.big_five_openness' => ['sometimes', 'nullable', 'integer', 'between:0,100'],
            'characters.*.personality.big_five_conscientiousness' => ['sometimes', 'nullable', 'integer', 'between:0,100'],
            'characters.*.personality.big_five_extraversion' => ['sometimes', 'nullable', 'integer', 'between:0,100'],
            'characters.*.personality.big_five_agreeableness' => ['sometimes', 'nullable', 'integer', 'between:0,100'],
            'characters.*.personality.big_five_neuroticism' => ['sometimes', 'nullable', 'integer', 'between:0,100'],
            'characters.*.personality.tki_competing' => ['sometimes', 'nullable', 'integer', 'between:0,100'],
            'characters.*.personality.tki_collaborating' => ['sometimes', 'nullable', 'integer', 'between:0,100'],
            'characters.*.personality.tki_compromising' => ['sometimes', 'nullable', 'integer', 'between:0,100'],
            'characters.*.personality.tki_avoiding' => ['sometimes', 'nullable', 'integer', 'between:0,100'],
            'characters.*.personality.tki_accommodating' => ['sometimes', 'nullable', 'integer', 'between:0,100'],
            'characters.*.personality.tki_assertiveness' => ['sometimes', 'nullable', 'integer', 'between:0,100'],
            'characters.*.personality.tki_cooperativeness' => ['sometimes', 'nullable', 'integer', 'between:0,100'],
            'characters.*.personality.mbti_notes' => ['sometimes', 'nullable', 'string'],
            'characters.*.personality.enneagram_motivations' => ['sometimes', 'nullable', 'string'],
            'characters.*.personality.enneagram_fears' => ['sometimes', 'nullable', 'string'],
            'characters.*.personality.enneagram_desires' => ['sometimes', 'nullable', 'string'],
            'characters.*.personality.enneagram_tendencies' => ['sometimes', 'nullable', 'string'],
            'characters.*.personality.enneagram_notes' => ['sometimes', 'nullable', 'string'],
            'characters.*.personality.big_five_openness_notes' => ['sometimes', 'nullable', 'string'],
            'characters.*.personality.big_five_conscientiousness_notes' => ['sometimes', 'nullable', 'string'],
            'characters.*.personality.big_five_extraversion_notes' => ['sometimes', 'nullable', 'string'],
            'characters.*.personality.big_five_agreeableness_notes' => ['sometimes', 'nullable', 'string'],
            'characters.*.personality.big_five_neuroticism_notes' => ['sometimes', 'nullable', 'string'],
            'characters.*.personality.big_five_notes' => ['sometimes', 'nullable', 'string'],
            'characters.*.personality.tki_examples' => ['sometimes', 'nullable', 'string'],
            'characters.*.personality.tki_notes' => ['sometimes', 'nullable', 'string'],
            'characters.*.personality.expected_tendencies' => ['sometimes', 'nullable', 'string'],
            'characters.*.personality.expected_strengths' => ['sometimes', 'nullable', 'string'],
            'characters.*.personality.expected_weaknesses' => ['sometimes', 'nullable', 'string'],
            'characters.*.personality.expected_development' => ['sometimes', 'nullable', 'string'],
            'characters.*.personality.expected_changes' => ['sometimes', 'nullable', 'string'],
            'characters.*.personality.expected_notes' => ['sometimes', 'nullable', 'string'],
            'characters.*.relationships' => ['sometimes', 'nullable', 'list'],
            'characters.*.relationships.*' => ['array:related_character_name,type,description'],
            'characters.*.relationships.*.related_character_name' => ['required', 'string'],
            'characters.*.relationships.*.type' => ['required', 'string'],
            'characters.*.relationships.*.description' => ['sometimes', 'nullable', 'string'],
            'settings' => ['sometimes', 'nullable', 'list'],
            'settings.*' => ['array'],
            'settings.*.name' => ['sometimes', 'nullable', 'string'],
            'settings.*.setting_type' => ['sometimes', 'nullable', 'string'],
            'settings.*.description' => ['sometimes', 'nullable', 'string'],
            'themes' => ['sometimes', 'nullable', 'list'],
            'themes.*' => ['array'],
            'themes.*.name' => ['sometimes', 'nullable', 'string'],
            'themes.*.description' => ['sometimes', 'nullable', 'string'],
            'themes.*.novel_description' => ['sometimes', 'nullable', 'string'],
            'genres' => ['sometimes', 'nullable', 'list'],
            'genres.*' => ['array'],
            'genres.*.name' => ['sometimes', 'nullable', 'string'],
            'genres.*.description' => ['sometimes', 'nullable', 'string'],
            'story_arcs' => ['sometimes', 'nullable', 'list'],
            'story_arcs.*' => ['array'],
            'story_arcs.*.name' => ['sometimes', 'nullable', 'string'],
            'story_arcs.*.arc_type' => ['sometimes', 'nullable', 'string'],
            'story_arcs.*.description' => ['sometimes', 'nullable', 'string'],
            'story_arcs.*.start_chapter_index' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'story_arcs.*.end_chapter_index' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'story_arcs.*.characters' => ['sometimes', 'nullable', 'list'],
            'story_arcs.*.characters.*' => ['array'],
            'story_arcs.*.characters.*.name' => ['required', 'string'],
            'story_arcs.*.characters.*.role' => ['sometimes', 'nullable', 'string'],
            'timelines' => ['sometimes', 'nullable', 'list'],
            'timelines.*' => ['array'],
            'timelines.*.name' => ['sometimes', 'nullable', 'string'],
            'timelines.*.description' => ['sometimes', 'nullable', 'string'],
            'timelines.*.scope' => ['sometimes', 'nullable', 'string'],
            'timelines.*.events' => ['sometimes', 'nullable', 'list'],
            'timelines.*.events.*' => ['array'],
            'timelines.*.events.*.event_name' => ['sometimes', 'nullable', 'string'],
            'timelines.*.events.*.event_description' => ['sometimes', 'nullable', 'string'],
            'timelines.*.events.*.date_label' => ['sometimes', 'nullable', 'string'],
            'timelines.*.events.*.importance' => ['sometimes', 'nullable', 'string'],
            'timelines.*.events.*.notes' => ['sometimes', 'nullable', 'string'],
            'timelines.*.events.*.sort_order' => ['sometimes', 'nullable', 'integer', 'min:0'],
        ];

        $errors = Validator::make($data, $rules)->errors();

        if ($errors->isNotEmpty()) {
            return 'Malformed project data: ' . $errors->first();
        }

        $chapters = $this->projectRecords($data, 'chapters');
        $chapterReferenceFields = [
            'characters' => ['first_chapter_index', 'last_chapter_index'],
            'story_arcs' => ['start_chapter_index', 'end_chapter_index'],
        ];

        foreach ($chapterReferenceFields as $collection => $fields) {
            foreach ($this->projectRecords($data, $collection) as $recordIndex => $record) {
                foreach ($fields as $field) {
                    $chapterIndex = $record[$field] ?? null;

                    if ($chapterIndex !== null && ! \array_key_exists($chapterIndex, $chapters)) {
                        return "Malformed project data: {$collection}.{$recordIndex}.{$field}"
                            . ' references a missing chapter.';
                    }
                }
            }
        }

        $characterRecords = $this->projectRecords($data, 'characters');
        $characterNames = [];

        foreach ($characterRecords as $characterIndex => $character) {
            $name = $character['name'] ?? null;

            if (\is_string($name) && $name !== '') {
                $characterNames[$name] = true;
            }

            $profileSetting = $character['profile']['setting'] ?? null;

            if (\is_array($profileSetting)) {
                $settingName = $profileSetting['name'] ?? null;

                if (! \is_string($settingName) || trim($settingName) === '') {
                    return "Malformed project data: characters.{$characterIndex}.profile.setting.name is required.";
                }
            }
        }

        foreach ($characterRecords as $characterIndex => $character) {
            $relationships = $character['relationships'] ?? null;

            if (! \is_array($relationships)) {
                continue;
            }

            foreach ($relationships as $relationshipIndex => $relationship) {
                $relatedName = $relationship['related_character_name'];

                if (! \array_key_exists($relatedName, $characterNames)) {
                    return "Malformed project data: characters.{$characterIndex}.relationships."
                        . "{$relationshipIndex}.related_character_name references a missing character.";
                }
            }
        }

        return null;
    }

    /**
     * @param  array<array-key, mixed>  $data
     * @return list<array<array-key, mixed>>
     */
    private function projectRecords(array $data, string $key): array
    {
        $records = $data[$key] ?? [];

        if (! \is_array($records) || ! \array_is_list($records)) {
            throw new LogicException("Validated project collection {$key} was not a list.");
        }

        foreach ($records as $record) {
            if (! \is_array($record)) {
                throw new LogicException("Validated project collection {$key} contains a non-record value.");
            }
        }

        return $records;
    }

    /**
     * @param  array<array-key, mixed>  $data
     * @return list<string>
     */
    private function projectStrings(array $data, string $key): array
    {
        $values = $data[$key] ?? [];

        if (! \is_array($values) || ! \array_is_list($values)) {
            throw new LogicException("Validated project collection {$key} was not a list.");
        }

        foreach ($values as $value) {
            if (! \is_string($value)) {
                throw new LogicException("Validated project collection {$key} contains a non-string value.");
            }
        }

        return $values;
    }

    /**
     * @param  array<array-key, mixed>  $data
     * @param  array<int, Chapter>  $chapterMap
     */
    private function chapterIdFromIndex(array $data, string $key, array $chapterMap): ?int
    {
        $index = $data[$key] ?? null;

        if ($index === null) {
            return null;
        }

        if (! \array_key_exists($index, $chapterMap)) {
            throw new LogicException("Validated project chapter reference {$key} was not imported.");
        }

        return (int) $chapterMap[$index]->getKey();
    }

    private function deleteChapters(Novel $novel): void
    {
        $novel
            ->chapters()
            ->getQuery()
            ->eachById(function (object $chapter): void {
                $this->deleteChapter($chapter);
            });
    }

    private function deleteChapter(object $chapter): void
    {
        if (! $chapter instanceof Chapter) {
            throw new LogicException('Expected chapter models while deleting novel chapters.');
        }

        $chapter->scenes()->delete();
        $chapter->delete();
    }
}
