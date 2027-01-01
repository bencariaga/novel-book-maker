<?php

declare(strict_types=1);

namespace App\Features\Novels\Workspace\Services;

use App\Enums\NovelType;
use App\Models\Chapter;
use App\Models\Novel;
use Illuminate\Database\Eloquent\Collection;
use RuntimeException;

class ExportService
{
    /**
     * Filter chapters and scenes according to user options.
     *
     * @param  array<array-key, mixed>  $options
     * @return Collection<int, Chapter>
     */
    protected function getFilteredChapters(Novel $novel, array $options = []): Collection
    {
        $chapterQuery = $novel
            ->chapters()
            ->whereNull('parent_id')
            ->orderBy('sort_order');

        if (! empty($options['chapter_ids']) && \is_array($options['chapter_ids'])) {
            $chapterQuery->whereIn('id', $options['chapter_ids']);
        }

        $chapters = $chapterQuery->with([
            'children' => static fn ($cq) => $cq->orderBy('sort_order'),
            'scenes' => static fn ($sq) => $sq->orderBy('sort_order'),
        ])->get();

        if (! empty($options['scene_ids']) && \is_array($options['scene_ids'])) {
            foreach ($chapters as $chapter) {
                $filteredScenes = $chapter->scenes->filter(
                    static fn ($s) => \in_array($s->id, $options['scene_ids'], strict: true),
                );
                $chapter->setRelation('scenes', $filteredScenes);
            }
        }

        return $chapters;
    }

    /**
     * Export the novel manuscript to Markdown.
     */
    public function exportMarkdown(Novel $novel, array $options = []): string
    {
        $chapters = $this->getFilteredChapters($novel, $options);
        $output = '';

        if (! empty($options['include_title_page']) || ! isset($options['include_title_page'])) {
            $output .= '# ' . ($novel->title ?? 'Untitled Novel') . "\n";
            if ($novel->subtitle) {
                $output .= '### ' . $novel->subtitle . "\n";
            }
            if ($novel->author_name) {
                $output .= '*By ' . $novel->author_name . "*\n\n";
            }
            $output .= "---\n\n";

            if (! empty($options['include_summary']) && $novel->blurb) {
                $output .= '> ' . $novel->blurb . "\n\n---\n\n";
            }
        }

        $chapterIndex = 0;
        foreach ($chapters as $chapter) {
            $chapterIndex++;
            $chapterNumPrefix = ! empty($options['include_numbering']) ? "Chapter {$chapterIndex}: " : '';
            $chapterTitle = $chapter->title ? $chapterNumPrefix . $chapter->title : "Chapter {$chapterIndex}";

            $output .= "## {$chapterTitle}\n\n";

            if ($chapter->content) {
                $output .= trim($chapter->content) . "\n\n";
            }

            // Scenes belonging directly to chapter
            $scenes = $chapter->scenes;
            if ($scenes->isNotEmpty()) {
                foreach ($scenes as $scene) {
                    if (! empty($options['include_scene_titles']) && $scene->title) {
                        $output .= '### ' . $scene->title . "\n\n";
                    }
                    if ($scene->content) {
                        $output .= trim($scene->content) . "\n\n";
                    }
                    $output .= "* * *\n\n";
                }
            }

            // Child sub-chapters/scenes if structured as tree
            foreach ($chapter->children as $child) {
                $output .= '### ' . $child->title . "\n\n";
                if ($child->content) {
                    $output .= trim($child->content) . "\n\n";
                }
                $output .= "* * *\n\n";
            }
        }

        return trim($output);
    }

    /**
     * Export the novel manuscript to Plain Text.
     */
    public function exportPlainText(Novel $novel, array $options = []): string
    {
        $markdown = $this->exportMarkdown($novel, $options);
        // Strip markdown headings and markers
        $plain = $this->replacePattern('/^#+\s+/m', '', $markdown);
        $plain = $this->replacePattern('/^\* \* \*/m', '----------------------------------------', $plain);
        $plain = $this->replacePattern('/^---\s*/m', '========================================', $plain);
        $plain = str_replace(['*', '_', '`', '> '], '', $plain);

        return trim($plain);
    }

    private function replacePattern(string $pattern, string $replacement, string $subject): string
    {
        $result = preg_replace($pattern, $replacement, $subject);

        if ($result === null) {
            throw new RuntimeException('Unable to convert the manuscript to plain text.');
        }

        return $result;
    }

    /**
     * Export the novel manuscript to HTML.
     */
    public function exportHtml(Novel $novel, array $options = []): string
    {
        $chapters = $this->getFilteredChapters($novel, $options);

        $title = e($novel->title ?? 'Untitled Novel');
        $subtitle = e($novel->subtitle ?? '');
        $author = e($novel->author_name ?? 'Anonymous');

        $body = '';
        if (! empty($options['include_title_page']) || ! isset($options['include_title_page'])) {
            $body .= "<header style='text-align: center; margin-bottom: 3rem;'>\n";
            $body .= "  <h1 style='font-size: 2.4rem; margin-bottom: 0.5rem;'>{$title}</h1>\n";
            if ($subtitle) {
                $body .= "  <p style='font-size: 1.3rem; color: #555; margin-bottom: 0.5rem;'>{$subtitle}</p>\n";
            }
            $body .= "  <p style='font-style: italic; color: #777;'>By {$author}</p>\n";
            if (! empty($options['include_summary']) && $novel->blurb) {
                $body .=
                    "  <blockquote style='margin: 1.5rem auto; font-style: italic; "
                    . "max-width: 600px; color: #555;'>"
                    . nl2br(e($novel->blurb))
                    . "</blockquote>\n";
            }
            $body .= "</header>\n<hr style='border: 0; border-top: 1px solid #ccc; margin: 2rem 0;'>\n";
        }

        $chapterIndex = 0;
        foreach ($chapters as $chapter) {
            $chapterIndex++;
            $chapterNumPrefix = ! empty($options['include_numbering']) ? "Chapter {$chapterIndex}: " : '';
            $chapterTitle = e($chapter->title ? $chapterNumPrefix . $chapter->title : "Chapter {$chapterIndex}");

            $body .= "<section style='margin-bottom: 2.5rem;'>\n";
            $body .= "  <h2 style='font-size: 1.8rem; margin-top: 2rem;'>{$chapterTitle}</h2>\n";

            if ($chapter->content) {
                $body .=
                    "  <div style='line-height: 1.8; margin-top: 1rem;'>" . nl2br(e($chapter->content)) . "</div>\n";
            }

            $scenes = $chapter->scenes;
            foreach ($scenes as $scene) {
                if (! empty($options['include_scene_titles']) && $scene->title) {
                    $body .= "  <h3 style='font-size: 1.3rem; margin-top: 1.5rem;'>" . e($scene->title) . "</h3>\n";
                }
                if ($scene->content) {
                    $body .=
                        "  <div style='line-height: 1.8; margin-top: 0.75rem;'>"
                        . nl2br(e($scene->content))
                        . "</div>\n";
                }
                $body .=
                    "  <div style='text-align: center; margin: 1.5rem 0; color: #888;'>"
                    . '&#10087; &#10087; &#10087;</div>'
                    . "\n";
            }

            foreach ($chapter->children as $child) {
                $childTitle = e($child->title);
                $body .= "  <h3 style='font-size: 1.3rem; margin-top: 1.5rem;'>{$childTitle}</h3>\n";
                if ($child->content) {
                    $body .=
                        "  <div style='line-height: 1.8; margin-top: 0.75rem;'>"
                        . nl2br(e($child->content))
                        . "</div>\n";
                }
                $body .=
                    "  <div style='text-align: center; margin: 1.5rem 0; color: #888;'>"
                    . '&#10087; &#10087; &#10087;</div>'
                    . "\n";
            }
            $body .= "</section>\n";
        }

        return <<<HTML
            <!DOCTYPE html>
            <html lang="en">
            <head>
                <meta charset="UTF-8">
                <title>{$title}</title>
                <style>
                    body {
                        font-family: 'Georgia', 'Times New Roman', serif;
                        max-width: 780px;
                        margin: 2rem auto;
                        padding: 0 1.5rem;
                        color: #222;
                        background: #fff;
                        line-height: 1.8;
                        font-size: 16px;
                    }
                    h1, h2, h3 { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
                </style>
            </head>
            <body>
            {$body}
            </body>
            </html>
            HTML;
    }

    /**
     * Export the novel manuscript to DOCX-compatible Word XML format.
     */
    public function exportDocx(Novel $novel, array $options = []): string
    {
        $chapters = $this->getFilteredChapters($novel, $options);

        $title = htmlspecialchars($novel->title ?? 'Untitled Novel', \ENT_QUOTES | \ENT_XML1, 'UTF-8');
        $author = htmlspecialchars($novel->author_name ?? 'Anonymous', \ENT_QUOTES | \ENT_XML1, 'UTF-8');

        $paragraphs = '';
        if (! empty($options['include_title_page']) || ! isset($options['include_title_page'])) {
            $paragraphs .= "<w:p><w:pPr><w:pStyle w:val=\"Title\"/></w:pPr><w:r><w:t>{$title}</w:t></w:r></w:p>\n";
            $paragraphs .=
                '<w:p><w:pPr><w:pStyle w:val="Subtitle"/></w:pPr><w:r><w:t>By ' . $author . "</w:t></w:r></w:p>\n";
            if (! empty($options['include_summary']) && $novel->blurb) {
                $blurb = htmlspecialchars($novel->blurb, \ENT_QUOTES | \ENT_XML1, 'UTF-8');
                $paragraphs .= "<w:p><w:r><w:rPr><w:i/></w:rPr><w:t>{$blurb}</w:t></w:r></w:p>\n";
            }
        }

        $chapterIndex = 0;
        foreach ($chapters as $chapter) {
            $chapterIndex++;
            $chapterNumPrefix = ! empty($options['include_numbering']) ? "Chapter {$chapterIndex}: " : '';
            $chTitle = htmlspecialchars(
                $chapter->title ? $chapterNumPrefix . $chapter->title : "Chapter {$chapterIndex}",
                \ENT_QUOTES | \ENT_XML1,
                'UTF-8',
            );

            $paragraphs .= "<w:p><w:pPr><w:pStyle w:val=\"Heading1\"/></w:pPr><w:r><w:t>{$chTitle}</w:t></w:r></w:p>\n";

            if ($chapter->content) {
                $lines = explode("\n", $chapter->content);
                foreach ($lines as $line) {
                    $escaped = htmlspecialchars(trim($line), \ENT_QUOTES | \ENT_XML1, 'UTF-8');
                    if ($escaped !== '') {
                        $paragraphs .= "<w:p><w:r><w:t>{$escaped}</w:t></w:r></w:p>\n";
                    }
                }
            }

            $scenes = $chapter->scenes;
            foreach ($scenes as $scene) {
                if (! empty($options['include_scene_titles']) && $scene->title) {
                    $scTitle = htmlspecialchars($scene->title, \ENT_QUOTES | \ENT_XML1, 'UTF-8');
                    $paragraphs .=
                        '<w:p><w:pPr><w:pStyle w:val="Heading2"/></w:pPr><w:r><w:t>'
                        . $scTitle
                        . "</w:t></w:r></w:p>\n";
                }
                if ($scene->content) {
                    $lines = explode("\n", $scene->content);
                    foreach ($lines as $line) {
                        $escaped = htmlspecialchars(trim($line), \ENT_QUOTES | \ENT_XML1, 'UTF-8');
                        if ($escaped !== '') {
                            $paragraphs .= "<w:p><w:r><w:t>{$escaped}</w:t></w:r></w:p>\n";
                        }
                    }
                }
                $paragraphs .= "<w:p><w:pPr><w:jc w:val=\"center\"/></w:pPr><w:r><w:t>* * *</w:t></w:r></w:p>\n";
            }
        }

        $wordDocumentStartTag =
            '<w:wordDocument xmlns:w="http://schemas.microsoft.com/office/word/2003/wordml" '
            . 'xmlns:v="urn:schemas-microsoft-com:vml" xml:space="preserve">';

        return <<<XML
            <?xml version="1.0" encoding="UTF-8" standalone="yes"?>
            <?mso-application progid="Word.Document"?>
            {$wordDocumentStartTag}
              <w:body>
                {$paragraphs}
              </w:body>
            </w:wordDocument>
            XML;
    }

    /**
     * Export complete novel project data as structured, versioned array.
     */
    public function exportProjectData(Novel $novel): array
    {
        $novel->loadMissing([
            'narrativeSettings',
            'metadata',
            'chapters' => static fn ($q) => $q->orderBy('sort_order')->with([
                'scenes' => static fn ($sq) => $sq->orderBy('sort_order')->with([
                    'storylines',
                    'povCharacter',
                    'characters',
                    'setting',
                    'event',
                ]),
            ]),
            'storylines' => static fn ($q) => $q->orderBy('sort_order'),
            'plotPoints' => static fn ($q) => $q->orderBy('sort_order'),
            'storyArcs' => static fn ($q) => $q->with('characters'),
            'characters',
            'settings',
            'timelines' => static fn ($q) => $q->with(['events' => static fn ($eq) => $eq->with('event')]),
            'themes',
            'genres',
        ]);

        return [
            'format_version' => '1.0',
            'generator' => 'Novel Book Maker',
            'exported_at' => now()->toIso8601String(),
            'novel' => [
                'title' => $novel->title,
                'subtitle' => $novel->subtitle,
                'author_name' => $novel->author_name,
                'slug' => $novel->slug,
                'blurb' => $novel->blurb,
                'target_words' => $novel->target_words,
                'novel_type' => $novel->novel_type instanceof NovelType
                    ? $novel->novel_type->value
                    : null,
                // Premise stages
                'premise_one_sentence' => $novel->premise_one_sentence,
                'premise_one_paragraph' => $novel->premise_one_paragraph,
                'premise_one_page' => $novel->premise_one_page,
                'full_synopsis' => $novel->full_synopsis,
            ],
            'narrative_settings' => $this->exportNarrativeSettingsData($novel),
            'metadata' => $this->exportMetadataData($novel),
            'chapters' => $this->exportChaptersData($novel),
            'storylines' => $this->exportStorylinesData($novel),
            'plot_points' => $this->exportPlotPointsData($novel),
            'characters' => $this->exportCharactersData($novel),
            'story_arcs' => $this->exportStoryArcsData($novel),
            'settings' => $this->exportSettingsData($novel),
            'timelines' => $this->exportTimelinesData($novel),
            'themes' => $this->exportThemesData($novel),
            'genres' => $this->exportGenresData($novel),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function exportNarrativeSettingsData(Novel $novel): ?array
    {
        return (
            $novel->narrativeSettings
                ? [
                    'point_of_view' => $novel->narrativeSettings->point_of_view,
                    'narrative_person' => $novel->narrativeSettings->narrative_person,
                    'tense' => $novel->narrativeSettings->tense,
                    'narrative_style' => $novel->narrativeSettings->narrative_style,
                    'description' => $novel->narrativeSettings->description,
                ] : null
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function exportMetadataData(Novel $novel): array
    {
        return array_values(
            $novel->metadata->map(static fn ($m) => [
                'key' => $m->meta_key,
                'value' => $m->meta_value,
            ])->all(),
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function exportChaptersData(Novel $novel): array
    {
        $novelCharacterIds = $novel->characters->modelKeys();
        $chapters = $novel->chapters->sortBy('sort_order')->values();

        return array_values(
            $chapters->map(static function ($c) use ($novelCharacterIds): array {
                return [
                'title' => $c->title,
                'content' => $c->content,
                'summary' => $c->summary,
                'sort_order' => $c->sort_order,
                'status' => $c->status,
                'scenes' => $c
                    ->scenes
                    ->map(static function ($s) use ($novelCharacterIds): array {
                        $appearingCharacterNames = $s->characters
                            ->whereIn('id', $novelCharacterIds)
                            ->pluck('name')
                            ->filter()
                            ->unique()
                            ->values()
                            ->all();

                        return [
                            'title' => $s->title,
                            'content' => $s->content,
                            'summary' => $s->summary,
                            'notes' => $s->notes,
                            'sort_order' => $s->sort_order,
                            'target_words' => $s->target_words,
                            'status' => $s->status,
                            'pov_character_name' => $s->povCharacter?->name,
                            'appearing_character_names' => $appearingCharacterNames,
                            'setting_name' => $s->setting?->name,
                            'event_name' => $s->event?->name,
                            'storyline_names' => $s->storylines->pluck('title')->all(),
                        ];
                    })
                    ->values()
                    ->all(),
                ];
            })->all(),
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function exportStorylinesData(Novel $novel): array
    {
        return array_values(
            $novel->storylines->map(static fn ($sl) => [
                'title' => $sl->title,
                'color' => $sl->color,
                'description' => $sl->description,
                'sort_order' => $sl->sort_order,
            ])->all(),
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function exportPlotPointsData(Novel $novel): array
    {
        return array_values(
            $novel->plotPoints->map(static fn ($pp) => [
                'plot_point_type' => $pp->plot_point_type,
                'title' => $pp->title,
                'description' => $pp->description,
                'sort_order' => $pp->sort_order,
            ])->all(),
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function exportCharactersData(Novel $novel): array
    {
        $chapterIndexes = $this->chapterIndexes($novel);

        return array_values(
            $novel->characters->map(static fn ($character): array => [
                'name' => $character->name,
                'role' => $character->pivot?->getAttribute('role') ?: $character->role ?: 'Supporting',
                'significance' => $character->pivot?->getAttribute('significance') ?: 'major',
                'description' => $character->pivot?->getAttribute('description') ?? $character->summary ?? '',
                'first_chapter_index' => $chapterIndexes[$character->pivot?->getAttribute('first_chapter_id')] ?? null,
                'last_chapter_index' => $chapterIndexes[$character->pivot?->getAttribute('last_chapter_id')] ?? null,
            ])->all(),
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function exportStoryArcsData(Novel $novel): array
    {
        $chapterIndexes = $this->chapterIndexes($novel);
        $novelCharacterIds = $novel->characters->modelKeys();

        return array_values(
            $novel->storyArcs->map(static fn ($arc) => [
                'name' => $arc->name,
                'arc_type' => $arc->arc_type,
                'description' => $arc->description,
                'start_chapter_index' => $chapterIndexes[$arc->start_chapter_id] ?? null,
                'end_chapter_index' => $chapterIndexes[$arc->end_chapter_id] ?? null,
                'characters' => $arc->characters
                    ->whereIn('id', $novelCharacterIds)
                    ->sortBy('name')
                    ->map(static fn ($character) => [
                        'name' => $character->name,
                        'role' => $character->pivot?->getAttribute('role'),
                    ])
                    ->values()
                    ->all(),
            ])->all(),
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function exportSettingsData(Novel $novel): array
    {
        return array_values(
            $novel->settings->map(static fn ($st) => [
                'name' => $st->name,
                'setting_type' => $st->setting_type,
                'description' => $st->description,
            ])->all(),
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function exportThemesData(Novel $novel): array
    {
        return array_values(
            $novel->themes->map(static fn ($theme) => [
                'name' => $theme->name,
                'description' => $theme->description,
                'novel_description' => $theme->pivot?->getAttribute('description'),
            ])->all(),
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function exportGenresData(Novel $novel): array
    {
        return array_values(
            $novel->genres->map(static fn ($genre) => [
                'name' => $genre->name,
                'description' => $genre->description,
            ])->all(),
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function exportTimelinesData(Novel $novel): array
    {
        return array_values(
            $novel->timelines->map(static fn ($tl) => [
                'name' => $tl->name,
                'description' => $tl->description,
                'scope' => $tl->scope ?? 'novel',
                'events' => $tl
                    ->events
                    ->map(static fn ($te) => [
                        'event_name' => $te->event?->name,
                        'event_description' => $te->event?->description,
                        'date_label' => $te->date_label,
                        'sort_order' => $te->sort_order,
                        'importance' => $te->importance ?? 'normal',
                        'notes' => $te->notes,
                    ])
                    ->values()
                    ->all(),
            ])->all(),
        );
    }

    /**
     * @return array<int, int>
     */
    private function chapterIndexes(Novel $novel): array
    {
        $indexes = [];

        foreach ($novel->chapters->sortBy('sort_order')->values() as $index => $chapter) {
            $indexes[$chapter->getKey()] = $index;
        }

        return $indexes;
    }

    /**
     * Export complete novel project as formatted JSON string.
     */
    public function exportProjectJson(Novel $novel): string
    {
        $data = $this->exportProjectData($novel);

        return json_encode(
            $data,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
        );
    }
}
