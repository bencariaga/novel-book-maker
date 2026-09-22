<?php

namespace App\Livewire\Pages\Characters;

use App\Models\Character;
use Livewire\Component;

class Index extends Component
{
    public function render()
    {
        $franchiseIds = auth()->user()?->franchises()->pluck('id')->all() ?? [];

        $characters = Character::query()
            ->whereIn('franchise_id', $franchiseIds)
            ->with(['franchise', 'profile', 'novels'])
            ->latest()
            ->get();

        return view('livewire.pages.characters.index', [
            'characters' => $characters,
        ]);
    }
}
