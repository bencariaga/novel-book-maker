<?php

declare(strict_types=1);

namespace App\Livewire\Pages\Characters;

use App\Enums\CharacterStatus;
use App\Features\Characters\Actions\UpdateCharacterIdentityAction;
use App\Models\Character;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Show extends Component
{
    public Character $character;

    public bool $editing = false;

    public string $charEditName = '';

    public string $charEditFullName = '';

    public string $charEditAlias = '';

    public string $charEditStatus = 'active';

    public string $charEditSummary = '';

    public string $charEditBio = '';

    public string $charEditAge = '';

    public string $charEditGender = '';

    public function mount(Character $character): void
    {
        $this->character = $character;
        $this->findOwnedCharacter();
    }

    public function startEditing(): void
    {
        $this->character = $this->findOwnedCharacter();

        $this->charEditName = $this->character->name ?? '';
        $this->charEditFullName = $this->character->full_name ?? '';
        $this->charEditAlias = $this->character->alias ?? '';
        $this->charEditStatus = $this->character->status instanceof CharacterStatus
            ? $this->character->status->value
            : (string) ($this->character->status ?: 'unknown');
        $this->charEditSummary = $this->character->summary ?? '';
        $this->charEditBio = $this->character->profile->bio ?? '';
        $this->charEditAge = $this->character->profile->age ?? '';
        $this->charEditGender = $this->character->profile->gender ?? '';

        $this->resetValidation();
        $this->editing = true;
    }

    public function deleteCharacter(): void
    {
        $character = $this->findOwnedCharacter();
        $name = $character->name;
        $character->delete();

        session()->flash('success', "Character '{$name}' archived.");
        $this->redirect(route('characters.index'), navigate: true);
    }

    public function cancelEditing(): void
    {
        $this->findOwnedCharacter();
        $this->editing = false;
        $this->resetValidation();
    }

    public function saveCharacterIdentity(): void
    {
        $character = $this->findOwnedCharacter();
        $validated = $this->validate([
            'charEditName' => ['required', 'string', 'max:255'],
            'charEditFullName' => ['nullable', 'string', 'max:255'],
            'charEditAlias' => ['nullable', 'string', 'max:255'],
            'charEditStatus' => ['required', 'string', 'in:active,inactive,deceased,unknown'],
            'charEditSummary' => ['nullable', 'string', 'max:4000'],
            'charEditBio' => ['nullable', 'string', 'max:10000'],
            'charEditAge' => ['nullable', 'string', 'max:255'],
            'charEditGender' => ['nullable', 'string', 'max:255'],
        ]);

        $this->character = app(UpdateCharacterIdentityAction::class)->execute($character, [
            'name' => $validated['charEditName'],
            'full_name' => $validated['charEditFullName'] ?: null,
            'alias' => $validated['charEditAlias'] ?: null,
            'status' => $validated['charEditStatus'],
            'summary' => $validated['charEditSummary'] ?: null,
            'bio' => $validated['charEditBio'] ?: null,
            'age' => $validated['charEditAge'] ?: null,
            'gender' => $validated['charEditGender'] ?: null,
        ]);

        $this->editing = false;
        $this->dispatch(
            'character-title-updated',
            title: $this->character->name,
            appName: config('app.name', 'Novel Book Maker'),
        );
        $this->dispatch('toast', message: 'Character profile updated.', type: 'success');
    }

    public function render()
    {
        $this->character->loadMissing([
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
        ])->layoutData(['title' => $this->character->name]);
    }

    private function findOwnedCharacter(): Character
    {
        $user = Auth::guard()->user();
        abort_unless($user instanceof User, 401);

        $franchiseId = $this->character->franchise_id;
        abort_unless(
            $franchiseId !== null && $user->franchises()->whereKey($franchiseId)->exists(),
            403,
        );

        return Character::query()
            ->where('franchise_id', $franchiseId)
            ->with('profile')
            ->findOrFail($this->character->getKey());
    }
}
