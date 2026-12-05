<?php

declare(strict_types=1);

namespace App\Features\Novels\Workspace\Services;

use App\Models\Chapter;
use App\Models\Character;
use App\Models\Event;
use App\Models\Novel;
use App\Models\PlotPoint;
use App\Models\Scene;
use App\Models\Setting;
use App\Models\Storyline;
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
        $chapterNumber = 0;
        $sceneNumber = 0;
        $totalWords = 0;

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
                // If there's content under chapter before first explicit scene, create a default scene
                if ($trimmed !== '') {
                    $sceneNumber++;
                    $currentScene = [
                        'number' => $sceneNumber,
                        'title' => 'Scene ' . $sceneNumber,
                        'word_count' => 0,
                        'content_preview' => '',
                        'buffer' => [$line],
                    ];
                }
            } else {
                // Initial content before any chapter heading
                if ($trimmed !== '') {
                    $chapterNumber++;
                    $currentChapter = [
                        'number' => $chapterNumber,
                        'title' => 'Chapter 1',
                        'scenes' => [],
                    ];
                    $sceneNumber = 1;
                    $currentScene = [
                        'number' => $sceneNumber,
                        'title' => 'Scene 1',
                        'word_count' => 0,
                        'content_preview' => '',
                        'buffer' => [$line],
                    ];
                }
            }
        }

        $flushSceneBuffer();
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

            $flushBuffer = static function () use (&$currentScene, &$currentChapter, &$buffer) {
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
                    $chapterSortOrder++;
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
                $franchiseOwnedCollections = [
                    'characters' => $this->projectRecords($projectData, 'characters'),
                    'settings' => $this->projectRecords($projectData, 'settings'),
                    'timelines' => $this->projectRecords($projectData, 'timelines'),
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

            if ($mode === 'replace') {
                // Delete existing novel chapters, plot points, timelines
                $this->deleteChapters($targetNovel);
                $targetNovel->plotPoints()->delete();
                $targetNovel->timelines()->delete();
                $targetNovel->storylines()->delete();
                $targetNovel->characters()->detach();
                $targetNovel->settings()->detach();

                if (\array_key_exists('narrative_settings', $projectData)) {
                    $targetNovel->narrativeSettings()->delete();
                }

                if (\array_key_exists('metadata', $projectData)) {
                    $targetNovel->metadata()->delete();
                }
            }

            // 1. Update Novel attributes (premise, blurb, etc)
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

            // 2. Resolve or associate franchise Characters
            $characterMap = []; // name => Character model
            foreach ($this->projectRecords($projectData, 'characters') as $charData) {
                if (empty($charData['name'])) {
                    continue;
                }

                $character = Character::firstOrCreate(
                    [
                        'franchise_id' => $franchiseId,
                        'name' => $charData['name'],
                    ],
                    [
                        'summary' => $charData['description'] ?? null,
                    ],
                );
                $characterMap[$charData['name']] = $character;

                // Attach to novel if not attached
                if (! $targetNovel->characters()->where('character_id', $character->id)->exists()) {
                    $targetNovel->characters()->attach($character->id, [
                        'role' => $charData['role'] ?? 'Supporting',
                        'significance' => $charData['significance'] ?? 'major',
                    ]);
                }
            }

            // 3. Resolve or associate Settings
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

            // 4. Storylines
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

            // 5. Timelines & Events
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

            // 6. Chapters & Scenes
            $importedChapters = 0;
            $importedScenes = 0;
            $chapterSort = (int) ($targetNovel->chapters()->max('sort_order') ?? 0);

            foreach ($this->projectRecords($projectData, 'chapters') as $chData) {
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

            // 7. Plot points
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

            return [
                'chapters_imported' => $importedChapters,
                'scenes_imported' => $importedScenes,
                'storylines_imported' => \count($storylineMap),
                'characters_imported' => \count($characterMap),
            ];
        });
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
            'characters.*.role' => ['sometimes', 'nullable', 'string'],
            'characters.*.significance' => ['sometimes', 'nullable', 'string'],
            'characters.*.description' => ['sometimes', 'nullable', 'string'],
            'settings' => ['sometimes', 'nullable', 'list'],
            'settings.*' => ['array'],
            'settings.*.name' => ['sometimes', 'nullable', 'string'],
            'settings.*.setting_type' => ['sometimes', 'nullable', 'string'],
            'settings.*.description' => ['sometimes', 'nullable', 'string'],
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

        return $errors->isNotEmpty()
            ? 'Malformed project data: ' . $errors->first()
            : null;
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
