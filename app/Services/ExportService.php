<?php

namespace App\Services;

use App\Models\Novel;

class ExportService
{
    /**
     * Export the novel manuscript to Markdown.
     */
    public function exportMarkdown(Novel $novel, array $options = []): string
    {
        $novel->loadMissing([
            'chapters' => fn ($q) => $q->whereNull('parent_id')->with(['children' => fn ($cq) => $cq->orderBy('sort_order'), 'scenes' => fn ($sq) => $sq->orderBy('sort_order')])->orderBy('sort_order'),
        ]);

        $output = '# ' . ($novel->title ?? 'Untitled Novel') . "\n";
        if ($novel->subtitle) {
            $output .= '### ' . $novel->subtitle . "\n";
        }
        if ($novel->author_name) {
            $output .= '*By ' . $novel->author_name . "*\n\n";
        }
        $output .= "---\n\n";

        if (!empty($options['include_summary']) && $novel->blurb) {
            $output .= '> ' . $novel->blurb . "\n\n---\n\n";
        }

        foreach ($novel->chapters as $chapter) {
            $output .= '## ' . ($chapter->title ?? 'Untitled Chapter') . "\n\n";

            if ($chapter->content) {
                $output .= trim($chapter->content) . "\n\n";
            }

            // Scenes belonging directly to chapter
            $scenes = $chapter->scenes()->orderBy('sort_order')->get();
            if ($scenes->isNotEmpty()) {
                foreach ($scenes as $scene) {
                    if (!empty($options['include_scene_titles']) && $scene->title) {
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
                $output .= '### ' . ($child->title ?? 'Scene') . "\n\n";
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
        $plain = preg_replace('/^#+\s+/m', '', $markdown);
        $plain = preg_replace('/^\* \* \*/m', '----------------------------------------', $plain);
        $plain = preg_replace('/^---\s*/m', '========================================', $plain);
        $plain = str_replace(['*', '_', '`', '> '], '', $plain);

        return trim($plain);
    }

    /**
     * Export the novel manuscript to HTML.
     */
    public function exportHtml(Novel $novel, array $options = []): string
    {
        $novel->loadMissing([
            'chapters' => fn ($q) => $q->whereNull('parent_id')->with(['children' => fn ($cq) => $cq->orderBy('sort_order'), 'scenes' => fn ($sq) => $sq->orderBy('sort_order')])->orderBy('sort_order'),
        ]);

        $title = e($novel->title ?? 'Untitled Novel');
        $subtitle = e($novel->subtitle ?? '');
        $author = e($novel->author_name ?? 'Anonymous');

        $body = "<header style='text-align: center; margin-bottom: 3rem;'>\n";
        $body .= "  <h1 style='font-size: 2.4rem; margin-bottom: 0.5rem;'>{$title}</h1>\n";
        if ($subtitle) {
            $body .= "  <p style='font-size: 1.3rem; color: #555; margin-bottom: 0.5rem;'>{$subtitle}</p>\n";
        }
        $body .= "  <p style='font-style: italic; color: #777;'>By {$author}</p>\n";
        $body .= "</header>\n<hr style='border: 0; border-top: 1px solid #ccc; margin: 2rem 0;'>\n";

        foreach ($novel->chapters as $chapter) {
            $chapterTitle = e($chapter->title ?? 'Untitled Chapter');
            $body .= "<section style='margin-bottom: 2.5rem;'>\n";
            $body .= "  <h2 style='font-size: 1.8rem; margin-top: 2rem;'>{$chapterTitle}</h2>\n";

            if ($chapter->content) {
                $body .= "  <div style='line-height: 1.8; margin-top: 1rem;'>" . nl2br(e($chapter->content)) . "</div>\n";
            }

            $scenes = $chapter->scenes()->orderBy('sort_order')->get();
            foreach ($scenes as $scene) {
                if (!empty($options['include_scene_titles']) && $scene->title) {
                    $body .= "  <h3 style='font-size: 1.3rem; margin-top: 1.5rem;'>" . e($scene->title) . "</h3>\n";
                }
                if ($scene->content) {
                    $body .= "  <div style='line-height: 1.8; margin-top: 0.75rem;'>" . nl2br(e($scene->content)) . "</div>\n";
                }
                $body .= "  <div style='text-align: center; margin: 1.5rem 0; color: #888;'>&#10087; &#10087; &#10087;</div>\n";
            }

            foreach ($chapter->children as $child) {
                $childTitle = e($child->title ?? 'Scene');
                $body .= "  <h3 style='font-size: 1.3rem; margin-top: 1.5rem;'>{$childTitle}</h3>\n";
                if ($child->content) {
                    $body .= "  <div style='line-height: 1.8; margin-top: 0.75rem;'>" . nl2br(e($child->content)) . "</div>\n";
                }
                $body .= "  <div style='text-align: center; margin: 1.5rem 0; color: #888;'>&#10087; &#10087; &#10087;</div>\n";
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
        // Generates Microsoft Word 2003 XML format which natively opens cleanly in Word, LibreOffice, Pages
        $novel->loadMissing([
            'chapters' => fn ($q) => $q->whereNull('parent_id')->with(['children' => fn ($cq) => $cq->orderBy('sort_order'), 'scenes' => fn ($sq) => $sq->orderBy('sort_order')])->orderBy('sort_order'),
        ]);

        $title = htmlspecialchars($novel->title ?? 'Untitled Novel', ENT_QUOTES | ENT_XML1, 'UTF-8');
        $author = htmlspecialchars($novel->author_name ?? 'Anonymous', ENT_QUOTES | ENT_XML1, 'UTF-8');

        $paragraphs = "<w:p><w:pPr><w:pStyle w:val=\"Title\"/></w:pPr><w:r><w:t>{$title}</w:t></w:r></w:p>\n";
        $paragraphs .= "<w:p><w:pPr><w:pStyle w:val=\"Subtitle\"/></w:pPr><w:r><w:t>By {$author}</w:t></w:r></w:p>\n";

        foreach ($novel->chapters as $chapter) {
            $chTitle = htmlspecialchars($chapter->title ?? 'Untitled Chapter', ENT_QUOTES | ENT_XML1, 'UTF-8');
            $paragraphs .= "<w:p><w:pPr><w:pStyle w:val=\"Heading1\"/></w:pPr><w:r><w:t>{$chTitle}</w:t></w:r></w:p>\n";

            if ($chapter->content) {
                $lines = explode("\n", $chapter->content);
                foreach ($lines as $line) {
                    $escaped = htmlspecialchars(trim($line), ENT_QUOTES | ENT_XML1, 'UTF-8');
                    if ($escaped !== '') {
                        $paragraphs .= "<w:p><w:r><w:t>{$escaped}</w:t></w:r></w:p>\n";
                    }
                }
            }

            $scenes = $chapter->scenes()->orderBy('sort_order')->get();
            foreach ($scenes as $scene) {
                if (!empty($options['include_scene_titles']) && $scene->title) {
                    $scTitle = htmlspecialchars($scene->title, ENT_QUOTES | ENT_XML1, 'UTF-8');
                    $paragraphs .= "<w:p><w:pPr><w:pStyle w:val=\"Heading2\"/></w:pPr><w:r><w:t>{$scTitle}</w:t></w:r></w:p>\n";
                }
                if ($scene->content) {
                    $lines = explode("\n", $scene->content);
                    foreach ($lines as $line) {
                        $escaped = htmlspecialchars(trim($line), ENT_QUOTES | ENT_XML1, 'UTF-8');
                        if ($escaped !== '') {
                            $paragraphs .= "<w:p><w:r><w:t>{$escaped}</w:t></w:r></w:p>\n";
                        }
                    }
                }
                $paragraphs .= "<w:p><w:pPr><w:jc w:val=\"center\"/></w:pPr><w:r><w:t>* * *</w:t></w:r></w:p>\n";
            }
        }

        return <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<?mso-application progid="Word.Document"?>
<w:wordDocument xmlns:w="http://schemas.microsoft.com/office/word/2003/wordml" xmlns:v="urn:schemas-microsoft-com:vml" xml:space="preserve">
  <w:body>
    {$paragraphs}
  </w:body>
</w:wordDocument>
XML;
    }
}
