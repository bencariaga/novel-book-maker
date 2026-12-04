<?php

declare(strict_types=1);

namespace App\Features\Novels\Workspace\Actions;

use App\Features\Novels\Workspace\Services\ExportService;
use App\Features\Novels\Workspace\Services\ImportService;
use App\Models\Novel;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WorkspaceImportExportAction
{
    public function __construct(
        private readonly ImportService $importService,
        private readonly ExportService $exportService,
    ) {}

    /**
     * Preview manuscript contents from an uploaded file or raw text.
     *
     * @return array<string, mixed>
     */
    public function previewManuscriptFile(UploadedFile $file): array
    {
        $content = $this->readUploadedFileContents($file);
        $filename = $file->getClientOriginalName();

        return $this->previewManuscript($content, $filename);
    }

    /**
     * Commit manuscript import from an uploaded file.
     *
     * @return array<string, int>
     */
    public function commitManuscriptFile(Novel $novel, UploadedFile $file, string $mode): array
    {
        $content = $this->readUploadedFileContents($file);

        return $this->commitManuscript($novel, $content, $mode);
    }

    /**
     * Validate project archive from an uploaded file.
     *
     * @return array<string, mixed>
     */
    public function validateProjectFile(UploadedFile $file): array
    {
        $content = $this->readUploadedFileContents($file);

        return $this->validateProject($content);
    }

    /**
     * Stream a novel project backup download.
     */
    public function downloadProjectBackup(Novel $novel): StreamedResponse
    {
        $safeTitle = Str::slug($novel->title ?: 'project');
        $content = $this->exportProject($novel);

        return response()->streamDownload(
            static fn () => print $content,
            "{$safeTitle}-project-backup.json",
            ['Content-Type' => 'application/json'],
        );
    }

    /**
     * Stream a manuscript file download in the chosen format.
     *
     * @param  array<string, mixed>  $options
     */
    public function downloadManuscript(Novel $novel, string $format, array $options): StreamedResponse
    {
        $safeTitle = Str::slug($novel->title ?: 'manuscript');

        return match ($format) {
            'html' => response()->streamDownload(
                fn () => print $this->exportManuscript($novel, 'html', $options),
                "{$safeTitle}.html",
                ['Content-Type' => 'text/html'],
            ),
            'txt' => response()->streamDownload(
                fn () => print $this->exportManuscript($novel, 'txt', $options),
                "{$safeTitle}.txt",
                ['Content-Type' => 'text/plain'],
            ),
            'docx' => response()->streamDownload(
                fn () => print $this->exportManuscript($novel, 'docx', $options),
                "{$safeTitle}.doc",
                ['Content-Type' => 'application/msword'],
            ),
            default => response()->streamDownload(
                fn () => print $this->exportManuscript($novel, 'markdown', $options),
                "{$safeTitle}.md",
                ['Content-Type' => 'text/markdown'],
            ),
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function previewManuscript(string $content, string $filename): array
    {
        return $this->importService->previewContent($content, $filename);
    }

    /**
     * @return array<string, int>
     */
    public function commitManuscript(Novel $novel, string $content, string $mode): array
    {
        return $this->importService->importContent($novel, $content, ['mode' => $mode]);
    }

    /**
     * @return array<string, mixed>
     */
    public function validateProject(string $content): array
    {
        return $this->importService->validateProjectJson($content);
    }

    /**
     * @param  array<array-key, mixed>  $projectData
     * @return array<string, int>
     */
    public function commitProject(Novel $novel, array $projectData, string $mode): array
    {
        return $this->importService->importProject($novel, $projectData, ['mode' => $mode]);
    }

    public function exportProject(Novel $novel): string
    {
        return $this->exportService->exportProjectJson($novel);
    }

    /**
     * @param  array<string, mixed>  $options
     */
    public function exportManuscript(Novel $novel, string $format, array $options): string
    {
        return match ($format) {
            'html' => $this->exportService->exportHtml($novel, $options),
            'txt' => $this->exportService->exportPlainText($novel, $options),
            'docx' => $this->exportService->exportDocx($novel, $options),
            default => $this->exportService->exportMarkdown($novel, $options),
        };
    }

    private function readUploadedFileContents(UploadedFile $file): string
    {
        $path = $file->getRealPath();

        if (! \is_string($path)) {
            throw new RuntimeException('Unable to access the uploaded file.');
        }

        $content = file_get_contents($path);

        if ($content === false) {
            throw new RuntimeException('Unable to read the uploaded file.');
        }

        return $content;
    }
}
