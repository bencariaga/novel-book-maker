<?php

namespace App\Livewire\Pages\Search;

use App\Models\Character;
use App\Models\Franchise;
use App\Models\Novel;
use App\Models\Setting;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    #[Url]
    public string $query = '';

    #[Url]
    public string $entity = 'all';

    #[Url]
    public string $sort = 'relevance';

    public function updatedQuery(): void
    {
        $this->resetPage();
    }

    public function updatedEntity(): void
    {
        $this->resetPage();
    }

    public function updatedSort(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $franchiseIds = auth()->user()?->franchises()->pluck('id')->all() ?? [];

        $results = collect();

        if ($this->query !== '') {
            $baseQuery = trim($this->query);

            $novels = Novel::query()
                ->whereIn('franchise_id', $franchiseIds)
                ->where(function (Builder $query) use ($baseQuery) {
                    $query->where('title', 'like', "%{$baseQuery}%")
                        ->orWhere('subtitle', 'like', "%{$baseQuery}%")
                        ->orWhere('blurb', 'like', "%{$baseQuery}%");
                })
                ->with('franchise')
                ->when($this->sort === 'name', fn (Builder $query) => $query->orderBy('title'))
                ->when($this->sort === 'latest', fn (Builder $query) => $query->latest())
                ->when($this->sort === 'relevance', fn (Builder $query) => $query->orderByRaw("CASE WHEN title LIKE ? THEN 0 ELSE 1 END", ["%{$baseQuery}%"]))
                ->when($this->sort === 'relevance', fn (Builder $query) => $query->orderBy('title'));

            $characters = Character::query()
                ->whereIn('franchise_id', $franchiseIds)
                ->where(function (Builder $query) use ($baseQuery) {
                    $query->where('name', 'like', "%{$baseQuery}%")
                        ->orWhere('full_name', 'like', "%{$baseQuery}%")
                        ->orWhere('summary', 'like', "%{$baseQuery}%");
                })
                ->with('franchise')
                ->when($this->sort === 'name', fn (Builder $query) => $query->orderBy('name'))
                ->when($this->sort === 'latest', fn (Builder $query) => $query->latest())
                ->when($this->sort === 'relevance', fn (Builder $query) => $query->orderByRaw("CASE WHEN name LIKE ? THEN 0 ELSE 1 END", ["%{$baseQuery}%"]))
                ->when($this->sort === 'relevance', fn (Builder $query) => $query->orderBy('name'));

            $settings = Setting::query()
                ->whereIn('franchise_id', $franchiseIds)
                ->where(function (Builder $query) use ($baseQuery) {
                    $query->where('name', 'like', "%{$baseQuery}%")
                        ->orWhere('summary', 'like', "%{$baseQuery}%")
                        ->orWhere('description', 'like', "%{$baseQuery}%");
                })
                ->with('franchise')
                ->when($this->sort === 'name', fn (Builder $query) => $query->orderBy('name'))
                ->when($this->sort === 'latest', fn (Builder $query) => $query->latest())
                ->when($this->sort === 'relevance', fn (Builder $query) => $query->orderByRaw("CASE WHEN name LIKE ? THEN 0 ELSE 1 END", ["%{$baseQuery}%"]))
                ->when($this->sort === 'relevance', fn (Builder $query) => $query->orderBy('name'));

            $franchises = Franchise::query()
                ->whereIn('id', $franchiseIds)
                ->where(function (Builder $query) use ($baseQuery) {
                    $query->where('name', 'like', "%{$baseQuery}%")
                        ->orWhere('description', 'like', "%{$baseQuery}%");
                })
                ->when($this->sort === 'name', fn (Builder $query) => $query->orderBy('name'))
                ->when($this->sort === 'latest', fn (Builder $query) => $query->latest())
                ->when($this->sort === 'relevance', fn (Builder $query) => $query->orderByRaw("CASE WHEN name LIKE ? THEN 0 ELSE 1 END", ["%{$baseQuery}%"]))
                ->when($this->sort === 'relevance', fn (Builder $query) => $query->orderBy('name'));

            $results = match ($this->entity) {
                'novels' => $novels->paginate(10, pageName: 'searchPage'),
                'characters' => $characters->paginate(10, pageName: 'searchPage'),
                'settings' => $settings->paginate(10, pageName: 'searchPage'),
                'franchises' => $franchises->paginate(10, pageName: 'searchPage'),
                default => collect([
                    'novels' => $novels->limit(6)->get(),
                    'characters' => $characters->limit(6)->get(),
                    'settings' => $settings->limit(6)->get(),
                    'franchises' => $franchises->limit(6)->get(),
                ]),
            };
        }

        return view('livewire.pages.search.index', [
            'results' => $results,
            'hasFilters' => $this->query !== '' || $this->entity !== 'all' || $this->sort !== 'relevance',
        ]);
    }
}
