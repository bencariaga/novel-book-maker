<?php

namespace App\Livewire\Pages\Novels\Workspace\Actions;

use App\Models\Novel;
use App\Models\Storyline;

class StorylineMutationAction
{
    public function create(Novel $novel, string $title, string $color, string $description): Storyline
    {
        $maxOrder = (int) ($novel->storylines()->max('sort_order') ?? 0);

        return $novel->storylines()->create([
            'title' => $title,
            'color' => $color,
            'description' => $description,
            'sort_order' => $maxOrder + 1,
        ]);
    }

    public function update(Novel $novel, int $storylineId, string $title, string $color, string $description): Storyline
    {
        $storyline = $novel->storylines()->findOrFail($storylineId);
        $storyline->update([
            'title' => $title,
            'color' => $color,
            'description' => $description,
        ]);

        return $storyline;
    }

    public function delete(Novel $novel, int $storylineId): void
    {
        $novel->storylines()->findOrFail($storylineId)->delete();
    }
}
