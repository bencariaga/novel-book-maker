<?php

declare(strict_types=1);

namespace App\Features\Novels\Workspace\Data;

use App\Features\Novels\Workspace\Queries\ChapterSceneQuery;
use App\Features\Novels\Workspace\Queries\CharacterWorkspaceQuery;
use App\Features\Novels\Workspace\Queries\StorylineMatrixQuery;
use App\Features\Novels\Workspace\Queries\TimelineQuery;
use App\Features\Novels\Workspace\Queries\WorldbuildingQuery;
use App\Features\Novels\Workspace\Queries\WorldbuildingChartQuery;
use App\Models\Chapter;
use App\Models\Novel;
use Illuminate\Support\Collection;

class WorkspaceViewDataBuilder
{
    public function __construct(
        private readonly ChapterSceneQuery $chapterSceneQuery,
        private readonly CharacterWorkspaceQuery $characterWorkspaceQuery,
        private readonly StorylineMatrixQuery $storylineMatrixQuery,
        private readonly WorldbuildingQuery $worldbuildingQuery,
        private readonly TimelineQuery $timelineQuery,
        private readonly WorldbuildingChartQuery $worldbuildingChartQuery,
    ) {}

    /**
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    public function build(Novel $novel, array $state): array
    {
        $manuscript = $this->manuscriptData($novel, $state);
        $characters = $this->characterData($novel, $state);
        $storylines = $this->storylineData($novel, $state, $characters);
        $worldbuilding = $this->worldbuildingData($novel, $state);
        $timeline = $this->timelineData($novel, $state);
        $metrics = $this->metricsData($novel, $state, $manuscript['wordCountChapters']);

        $viewData = array_merge(
            $manuscript['viewData'],
            $characters['viewData'],
            $storylines,
            $worldbuilding,
            $timeline['viewData'],
            $metrics,
        );
        $viewData['_selectedTimelineId'] = $timeline['selectedTimelineId'];

        return $viewData;
    }

    /**
     * @param  array<string, mixed>  $state
     * @return array{viewData: array<string, mixed>, wordCountChapters: Collection<int, Chapter>}
     */
    private function manuscriptData(Novel $novel, array $state): array
    {
        $chapters = $this->chapterSceneQuery->chaptersForWorkspace(
            $novel,
            $state['activeTab'],
            $state['filterChapterId'],
            $state['filterStatus'],
            $state['filterStorylineId'],
            $state['outlineSearch'],
        );
        $allChapters = $this->chapterSceneQuery->chapterOptionsForWorkspace(
            $novel,
            $state['activeTab'],
            $state['showQuickEditCardModal'],
        );

        $wordCountChapters = $novel
            ->chapters()
            ->select(['id', 'content'])
            ->withSum('scenes', 'word_count')
            ->with([
                'scenes' => static fn ($query) => $query
                    ->select(['id', 'chapter_id', 'content'])
                    ->where('word_count', 0)
                    ->whereNotNull('content')
                    ->where('content', '<>', ''),
            ])
            ->get();
        $selectedChapter = $state['selectedChapterId']
            ? $wordCountChapters->firstWhere('id', $state['selectedChapterId'])
            : null;

        $eventSceneChapters = $state['activeTab'] === 'chronology' && $state['showNewEventModal']
            ? $novel
                ->chapters()
                ->with(['scenes' => static fn ($query) => $query->orderBy('sort_order')])
                ->orderBy('sort_order')
                ->get(['id', 'title', 'sort_order'])
            : collect();

        return [
            'wordCountChapters' => $wordCountChapters,
            'viewData' => [
                'chapters' => $chapters,
                'selectedChapter' => $selectedChapter,
                'allChapters' => $allChapters,
                'eventSceneChapters' => $eventSceneChapters,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $state
     * @return array{viewData: array<string, mixed>}
     */
    private function characterData(Novel $novel, array $state): array
    {
        $data = $this->characterWorkspaceQuery->forWorkspace(
            $novel,
            $state['activeTab'],
            $state['characterSignificanceFilter'],
            $state['characterSearch'],
            $state['selectedCharacterId'],
            $state['showAttachCharacterModal'],
            $state['characterSubTab'],
            $state['traitSearch'],
            $state['traitCategoryFilter'],
        );

        return [
            'viewData' => [
                'characters' => $data['characters'],
                'selectedCharacter' => $data['selectedCharacter'],
                'characterAppearanceCounts' => $data['characterAppearanceCounts'],
                'characterAppearanceScenes' => $data['characterAppearanceScenes'],
                'franchiseCharacters' => $data['franchiseCharacters'],
                'personalityTraits' => $data['personalityTraits'],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $state
     * @param  array<string, mixed>  $characters
     * @return array<string, mixed>
     */
    private function storylineData(Novel $novel, array $state, array $characters): array
    {
        $data = $this->storylineMatrixQuery->forWorkspace(
            $novel,
            $state['activeTab'],
            $state['showNewEventModal'],
            $characters['viewData']['characters'],
        );

        return [
            'storylines' => $data['storylines'],
            'matrixData' => $data['matrixData'],
            'matrixSceneResults' => $state['activeTab'] === 'story-arcs'
                ? $this->storylineMatrixQuery->searchScenes($novel, $state['matrixSceneSearch'])
                : collect(),
        ];
    }

    /**
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    private function worldbuildingData(Novel $novel, array $state): array
    {
        $data = $this->worldbuildingQuery->forWorkspace(
            $novel,
            $state['activeTab'],
            $state['showNewSettingModal'],
            $state['showNewEventModal'],
            $state['showAttachSettingModal'],
            $state['worldSearch'],
            $state['selectedSettingId'],
        );
        $chartData = $this->worldbuildingChartQuery->forWorkspace($novel, $state);

        return [
            'settings' => $data['settings'],
            'franchiseSettings' => $data['franchiseSettings'],
            'selectedSetting' => $data['selectedSetting'],
            'scenesGroupedBySetting' => $data['scenesGroupedBySetting'],
            'cultures' => $data['cultures'],
            'species' => $data['species'],
            'languages' => $data['languages'],
            'religions' => $data['religions'],
            'organizations' => $data['organizations'],
            'items' => $data['items'],
            'technologies' => $data['technologies'],
            'magicSystems' => $data['magicSystems'],
            'worldCounts' => $data['worldCounts'],
            'worldbuildingCategories' => $chartData['categories'],
            'worldbuildingCategoryLinks' => $chartData['categoryLinks'],
            'worldbuildingElements' => $chartData['elements'],
            'worldbuildingRelationshipCandidates' => $chartData['relationshipCandidates'],
            'selectedWorldElement' => $chartData['selectedElement'],
        ];
    }

    /**
     * @param  array<string, mixed>  $state
     * @return array{selectedTimelineId: ?int, viewData: array<string, mixed>}
     */
    private function timelineData(Novel $novel, array $state): array
    {
        $data = $this->timelineQuery->forWorkspace(
            $novel,
            $state['activeTab'],
            $state['selectedTimelineId'],
            $state['timelineScope'],
            $state['timelineImportanceFilter'],
            $state['timelineSearch'],
            $state['timelineSortDirection'],
            $state['showAttachEventModal'],
        );

        return [
            'selectedTimelineId' => $data['selectedTimelineId'],
            'viewData' => [
                'timelines' => $data['timelines'],
                'selectedTimeline' => $data['selectedTimeline'],
                'timelineEvents' => $data['timelineEvents'],
                'franchiseEvents' => $data['franchiseEvents'],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $state
     * @param  Collection<int, Chapter>  $wordCountChapters
     * @return array<string, mixed>
     */
    private function metricsData(Novel $novel, array $state, Collection $wordCountChapters): array
    {
        $totalWords = $wordCountChapters->sum(function ($chapter) {
            $chapterDirectWords = $this->wordCount($chapter->content ?? '');
            $sceneWords = (int) $chapter->getAttribute('scenes_sum_word_count')
                + $chapter->scenes->sum(fn ($scene) => $this->wordCount($scene->content));

            return $chapterDirectWords + $sceneWords;
        });
        $targetWords = $novel->target_words ?? 0;
        $progressPercent = $targetWords > 0
            ? min(100, round(($totalWords / $targetWords) * 100))
            : 0;

        $premiseWords = [
            '1' => $this->wordCount($state['premiseOneSentence']),
            '2' => $this->wordCount($state['premiseOneParagraph']),
            '3' => $this->wordCount($state['premiseOnePage']),
            '4' => $this->wordCount($state['fullSynopsis']),
        ];
        $premiseWords['sentence'] = $premiseWords['1'];
        $premiseWords['paragraph'] = $premiseWords['2'];
        $premiseWords['page'] = $premiseWords['3'];
        $premiseWords['synopsis'] = $premiseWords['4'];
        $premiseWords['total'] = $premiseWords['1'] + $premiseWords['2'] + $premiseWords['3'] + $premiseWords['4'];

        return [
            'totalWords' => $totalWords,
            'progressPercent' => $progressPercent,
            'currentSceneWordCount' => $this->wordCount($state['editorContent']),
            'currentSceneCharCount' => mb_strlen(strip_tags($state['editorContent'])),
            'premiseWords' => $premiseWords,
        ];
    }

    private function wordCount(?string $text): int
    {
        if (empty($text)) {
            return 0;
        }

        return str_word_count(strip_tags($text));
    }
}
