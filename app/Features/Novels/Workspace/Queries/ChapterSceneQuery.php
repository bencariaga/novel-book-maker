<?php

declare(strict_types=1);

namespace App\Features\Novels\Workspace\Queries;

use App\Models\Chapter;
use App\Models\Novel;
use Illuminate\Support\Collection;

class ChapterSceneQuery
{
    /**
     * @return Collection<int, Chapter>
     */
    public function chaptersForWorkspace(
        Novel $novel,
        string $activeTab,
        ?int $filterChapterId,
        ?string $filterStatus,
        ?int $filterStorylineId,
        string $outlineSearch,
    ): Collection {
        $chapterTabs = ['editor', 'outline', 'corkboard'];

        if (! \in_array($activeTab, $chapterTabs, true)) {
            return collect();
        }

        $chaptersQuery = $novel
            ->chapters()
            ->whereNull('parent_id')
            ->orderBy('sort_order');

        $normalizedOutlineSearch = trim(preg_replace('/\s+/u', ' ', $outlineSearch) ?? '');
        if ($normalizedOutlineSearch !== '') {
            $term = '%' . $normalizedOutlineSearch . '%';
            $chaptersQuery->where(static function ($query) use ($term) {
                $query
                    ->where('title', 'like', $term)
                    ->orWhere('summary', 'like', $term)
                    ->orWhereHas('scenes', static function ($sceneQuery) use ($term) {
                        $sceneQuery
                            ->where('title', 'like', $term)
                            ->orWhere('summary', 'like', $term);
                    })
                    ->orWhereHas('children', static function ($childQuery) use ($term) {
                        $childQuery
                            ->where('title', 'like', $term)
                            ->orWhere('summary', 'like', $term)
                            ->orWhereHas('scenes', static function ($sceneQuery) use ($term) {
                                $sceneQuery
                                    ->where('title', 'like', $term)
                                    ->orWhere('summary', 'like', $term);
                            });
                    });
            });
        }

        if ($filterChapterId !== null) {
            $chaptersQuery->where('id', $filterChapterId);
        }

        return $chaptersQuery->with([
            'scenes' => static function ($query) use ($filterStatus, $filterStorylineId, $outlineSearch) {
                $query
                    ->select([
                        'id',
                        'chapter_id',
                        'title',
                        'summary',
                        'status',
                        'sort_order',
                        'pov_character_id',
                        'setting_id',
                        'word_count',
                    ])
                    ->selectRaw('CASE WHEN word_count = 0 THEN content END AS content');

                if ($filterStatus && $filterStatus !== 'all') {
                    $query->where('status', $filterStatus);
                }

                if ($filterStorylineId !== null) {
                    $query->whereHas(
                        'storylines',
                        static fn ($storylineQuery) => $storylineQuery->where('storylines.id', $filterStorylineId),
                    );
                }

                if (! empty($outlineSearch)) {
                    $term = '%' . trim($outlineSearch) . '%';
                    $query->where(static function ($subQuery) use ($term) {
                        $subQuery->where('title', 'like', $term)
                            ->orWhere('summary', 'like', $term);
                    });
                }

                $query
                    ->with(['povCharacter', 'setting', 'storylines'])
                    ->orderBy('sort_order');
            },
            'children' => static fn ($query) => $query->orderBy('sort_order'),
        ])->get();
    }

    /**
     * @return Collection<int, Chapter>
     */
    public function chapterOptionsForWorkspace(
        Novel $novel,
        string $activeTab,
        bool $showQuickEditCardModal,
    ): Collection {
        $needsChapterOptions = \in_array($activeTab, ['corkboard', 'export'], true) || $showQuickEditCardModal;

        if (! $needsChapterOptions) {
            return collect();
        }

        return $novel
            ->chapters()
            ->whereNull('parent_id')
            ->select(['id', 'novel_id', 'title', 'sort_order'])
            ->orderBy('sort_order')
            ->get();
    }
}
