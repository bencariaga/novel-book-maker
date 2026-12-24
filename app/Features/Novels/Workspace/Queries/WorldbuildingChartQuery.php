<?php

declare(strict_types=1);

namespace App\Features\Novels\Workspace\Queries;

use App\Models\Novel;
use App\Models\WorldbuildingCategory;
use App\Models\WorldbuildingCategoryLink;
use App\Models\WorldbuildingElement;
use Illuminate\Support\Collection;

class WorldbuildingChartQuery
{
    /**
     * @param  array{
     *     activeTab: string,
     *     worldSearch: string,
     *     worldChartPillar: string,
     *     selectedWorldElementId: ?int,
     *     worldMode: string,
     *     worldChartView: string
     * }  $state
     * @return array{
     *     categories: Collection<int, WorldbuildingCategory>,
     *     categoryLinks: Collection<int, WorldbuildingCategoryLink>,
     *     elements: Collection<int, WorldbuildingElement>,
     *     relationshipCandidates: Collection<int, WorldbuildingElement>,
     *     selectedElement: ?WorldbuildingElement
     * }
     */
    public function forWorkspace(Novel $novel, array $state): array
    {
        if ($state['activeTab'] !== 'worldbuilding' || $state['worldMode'] !== 'chart') {
            return [
                'categories' => collect(),
                'categoryLinks' => collect(),
                'elements' => collect(),
                'relationshipCandidates' => collect(),
                'selectedElement' => null,
            ];
        }

        $categories = WorldbuildingCategory::query()
            ->with('parent')
            ->orderBy('sort_order')
            ->get();
        $categoryLinks = WorldbuildingCategoryLink::query()
            ->with(['category', 'relatedCategory'])
            ->get();

        $elementsQuery = $novel->worldbuildingElements()
            ->with($state['worldChartView'] === 'graph'
                ? [
                    'category',
                    'relationships.relatedElement.category',
                    'relatedRelationships.element.category',
                ]
                : ['category'])
            ->when($state['worldChartPillar'] !== 'all', static fn ($query) => $query->whereHas(
                'category',
                static fn ($categoryQuery) => $categoryQuery->where('pillar', $state['worldChartPillar']),
            ))
            ->when(trim($state['worldSearch']) !== '', static function ($query) use ($state) {
                $term = '%' . trim($state['worldSearch']) . '%';
                $query->where(static fn ($elementQuery) => $elementQuery
                    ->where('name', 'like', $term)
                    ->orWhere('description', 'like', $term));
            })
            ->orderBy('name');

        $elements = $elementsQuery->get();
        $relationshipCandidates = $novel->worldbuildingElements()->with('category')->orderBy('name')->get();
        $selectedElement = $state['selectedWorldElementId'] === null
            ? null
            : $novel->worldbuildingElements()
                ->with([
                    'category',
                    'relationships.relatedElement.category',
                    'relatedRelationships.element.category',
                ])
                ->find($state['selectedWorldElementId']);

        return [
            'categories' => $categories,
            'categoryLinks' => $categoryLinks,
            'elements' => $elements,
            'relationshipCandidates' => $relationshipCandidates,
            'selectedElement' => $selectedElement,
        ];
    }
}
