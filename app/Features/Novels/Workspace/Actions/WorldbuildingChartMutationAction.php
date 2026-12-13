<?php

declare(strict_types=1);

namespace App\Features\Novels\Workspace\Actions;

use App\Models\Novel;
use App\Models\WorldbuildingElement;
use App\Models\WorldbuildingRelationship;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class WorldbuildingChartMutationAction
{
    public function create(Novel $novel, int $categoryId, string $name, ?string $description): WorldbuildingElement
    {
        return $novel->worldbuildingElements()->create([
            'category_id' => $categoryId,
            'name' => $name,
            'description' => $description,
        ]);
    }

    public function update(
        Novel $novel,
        int $elementId,
        int $categoryId,
        string $name,
        ?string $description,
    ): WorldbuildingElement {
        $element = $novel->worldbuildingElements()->findOrFail($elementId);
        $element->update([
            'category_id' => $categoryId,
            'name' => $name,
            'description' => $description,
        ]);

        return $element;
    }

    public function delete(Novel $novel, int $elementId): void
    {
        $novel->worldbuildingElements()->whereKey($elementId)->firstOrFail()->delete();
    }

    public function connect(Novel $novel, int $elementId, int $relatedElementId, string $style): WorldbuildingRelationship
    {
        if ($elementId === $relatedElementId) {
            throw new InvalidArgumentException('A worldbuilding element cannot be related to itself.');
        }

        return DB::transaction(static function () use ($novel, $elementId, $relatedElementId, $style) {
            $ids = $novel->worldbuildingElements()
                ->whereKey([$elementId, $relatedElementId])
                ->orderBy('id')
                ->pluck('id');

            if ($ids->count() !== 2) {
                throw new InvalidArgumentException('Both worldbuilding elements must belong to this novel.');
            }

            return WorldbuildingRelationship::query()->firstOrCreate(
                [
                    'element_id' => $ids[0],
                    'related_element_id' => $ids[1],
                ],
                ['style' => $style],
            );
        });
    }

    public function disconnect(Novel $novel, int $elementId, int $relatedElementId): void
    {
        $novel->worldbuildingElements()->whereKey($elementId)->firstOrFail();
        $novel->worldbuildingElements()->whereKey($relatedElementId)->firstOrFail();
        $firstId = min($elementId, $relatedElementId);
        $secondId = max($elementId, $relatedElementId);

        WorldbuildingRelationship::query()
            ->where('element_id', $firstId)
            ->where('related_element_id', $secondId)
            ->delete();
    }

    public function deleteRelationship(Novel $novel, int $relationshipId): void
    {
        WorldbuildingRelationship::query()
            ->whereKey($relationshipId)
            ->whereHas('element', static fn ($query) => $query->where('novel_id', $novel->id))
            ->whereHas('relatedElement', static fn ($query) => $query->where('novel_id', $novel->id))
            ->delete();
    }
}
