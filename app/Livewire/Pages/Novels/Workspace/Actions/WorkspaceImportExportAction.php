<?php

namespace App\Livewire\Pages\Novels\Workspace\Actions;

use App\Models\Novel;
use App\Services\ExportService;
use App\Services\ImportService;

class WorkspaceImportExportAction
{
    public function __construct(
        private readonly ImportService $importService,
        private readonly ExportService $exportService,
    ) {}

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
     * @param  array<string, mixed>  $projectData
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
}
