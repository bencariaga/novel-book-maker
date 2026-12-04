<?php

declare(strict_types=1);

namespace App\Livewire\Pages\Characters;

use App\Models\Character;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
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

        $user = Auth::guard()->user();
        if (! $user instanceof User) {
            abort(401);
        }

        $franchise = $user->franchises()->whereKey($validated['franchiseId'])->first();
        abort_unless($franchise !== null, 403);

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
        $user = Auth::guard()->user();
        $franchises = $user instanceof User
            ? $user->franchises()->orderBy('name')->get(['id', 'name'])
            : collect();
        $franchiseIds = $franchises->pluck('id')->all();

        $characters = Character::query()
            ->whereIn('franchise_id', $franchiseIds)
            ->with(['franchise:id,name'])
            ->withCount('novels')
            ->latest()
            ->get();

        return view('livewire.pages.characters.index', [
            'characters' => $characters,
            'franchises' => $franchises,
        ]);
    }
}
