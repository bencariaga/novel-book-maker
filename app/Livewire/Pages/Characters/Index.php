<?php

namespace App\Livewire\Pages\Characters;

use App\Models\Character;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app', ['title' => 'Characters'])]
class Index extends Component
{
    public bool $showCreateForm = false;
    public string $name = '';
    public string $summary = '';
    public ?int $franchiseId = null;

    public function createCharacter(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'summary' => ['nullable', 'string', 'max:4000'],
            'franchiseId' => ['required', 'integer'],
        ]);

        $franchise = auth()->user()->franchises()->find($validated['franchiseId']);
        abort_unless($franchise, 403);

        Character::create([
            'franchise_id' => $franchise->id,
            'name' => $validated['name'],
            'summary' => $validated['summary'] ?: null,
            'status' => 'active',
        ]);

        $this->reset(['name', 'summary', 'franchiseId', 'showCreateForm']);
        $this->dispatch('toast', message: 'Character created.', type: 'success');
    }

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
