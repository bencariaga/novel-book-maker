<?php

namespace App\Livewire\Pages\Characters;

use App\Models\Character;
use Livewire\Component;

class Show extends Component
{
    public Character $character;

    public function mount(Character $character): void
    {
        abort_unless(
            auth()->check() && auth()->user()->franchises()->whereKey($character->franchise_id)->exists(),
            403,
        );
    }

    public function render()
    {
        $this->character->load([
            'franchise',
            'profile',
            'traits',
            'goals',
            'fears',
            'desires',
            'values',
            'strengths',
            'flaws',
            'abilities',
            'roles',
            'relationships.character',
            'relatedRelationships.relatedCharacter',
            'histories',
            'arcs',
            'organizations.organization',
            'items.item',
            'tags',
            'trivia',
            'inspirationLinks.inspiration',
            'novels' => static fn ($query) => $query->orderBy('title'),
        ]);

        return view('livewire.pages.characters.show', [
            'character' => $this->character,
        ]);
    }
}
