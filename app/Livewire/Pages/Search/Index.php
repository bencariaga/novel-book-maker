<?php

declare(strict_types=1);

namespace App\Livewire\Pages\Search;

use App\Models\Character;
use App\Models\Franchise;
use App\Models\Novel;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'Search'])]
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
        $this->query = $this->normalizeQuery($this->query);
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

    private function normalizeQuery(string $query): string
    {
        $normalized = preg_replace('/\s+/u', ' ', trim($query));

        return is_string($normalized) ? trim($normalized) : '';
    }

    public function render()
    {
        $user = Auth::guard()->user();

        $normalizedQuery = $this->normalizeQuery($this->query);

        if (! $user instanceof User || $normalizedQuery === '') {
            return view('livewire.pages.search.index', [
                'results' => collect(),
                'hasFilters' => false,
            ]);
        }

        $franchiseIds = $user->franchises()->pluck('id')->all();
        $results = $this->resolveResults($user, $franchiseIds, $normalizedQuery);

        return view('livewire.pages.search.index', [
            'results' => $results,
            'hasFilters' => true,
        ]);
    }

    private function resolveResults(User $user, array $franchiseIds, string $baseQuery)
    {
        $novels = $this->searchNovels($user, $baseQuery);
        $characters = $this->searchCharacters($franchiseIds, $baseQuery);
        $settings = $this->searchSettings($franchiseIds, $baseQuery);
        $franchises = $this->searchFranchises($franchiseIds, $baseQuery);

        return match ($this->entity) {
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

    private function searchNovels(User $user, string $baseQuery): Builder
    {
        return Novel::query()
            ->accessibleTo($user)
            ->select(['id', 'franchise_id', 'slug', 'title', 'subtitle', 'blurb'])
            ->where(static function (Builder $query) use ($baseQuery) {
                $query
                    ->where('title', 'like', "%{$baseQuery}%")
                    ->orWhere('subtitle', 'like', "%{$baseQuery}%")
                    ->orWhere('blurb', 'like', "%{$baseQuery}%");
            })
            ->with('franchise:id,name,slug')
            ->when($this->sort === 'name', static fn (Builder $query) => $query->orderBy('title'))
            ->when($this->sort === 'latest', static fn (Builder $query) => $query->latest())
            ->when(
                $this->sort === 'relevance',
                static fn (Builder $query) => $query->orderByRaw(
                    'CASE WHEN title LIKE ? THEN 0 ELSE 1 END',
                    ["%{$baseQuery}%"],
                ),
            )
            ->when($this->sort === 'relevance', static fn (Builder $query) => $query->orderBy('title'));
    }

    private function searchCharacters(array $franchiseIds, string $baseQuery): Builder
    {
        return Character::query()
            ->select(['id', 'franchise_id', 'name', 'summary'])
            ->whereIn('franchise_id', $franchiseIds)
            ->where(static function (Builder $query) use ($baseQuery) {
                $query
                    ->where('name', 'like', "%{$baseQuery}%")
                    ->orWhere('full_name', 'like', "%{$baseQuery}%")
                    ->orWhere('summary', 'like', "%{$baseQuery}%");
            })
            ->with('franchise:id,name,slug')
            ->when($this->sort === 'name', static fn (Builder $query) => $query->orderBy('name'))
            ->when($this->sort === 'latest', static fn (Builder $query) => $query->latest())
            ->when(
                $this->sort === 'relevance',
                static fn (Builder $query) => $query->orderByRaw(
                    'CASE WHEN name LIKE ? THEN 0 ELSE 1 END',
                    ["%{$baseQuery}%"],
                ),
            )
            ->when($this->sort === 'relevance', static fn (Builder $query) => $query->orderBy('name'));
    }

    private function searchSettings(array $franchiseIds, string $baseQuery): Builder
    {
        return Setting::query()
            ->select(['id', 'franchise_id', 'name', 'summary', 'description'])
            ->whereIn('franchise_id', $franchiseIds)
            ->where(static function (Builder $query) use ($baseQuery) {
                $query
                    ->where('name', 'like', "%{$baseQuery}%")
                    ->orWhere('summary', 'like', "%{$baseQuery}%")
                    ->orWhere('description', 'like', "%{$baseQuery}%");
            })
            ->with('franchise:id,name,slug')
            ->when($this->sort === 'name', static fn (Builder $query) => $query->orderBy('name'))
            ->when($this->sort === 'latest', static fn (Builder $query) => $query->latest())
            ->when(
                $this->sort === 'relevance',
                static fn (Builder $query) => $query->orderByRaw(
                    'CASE WHEN name LIKE ? THEN 0 ELSE 1 END',
                    ["%{$baseQuery}%"],
                ),
            )
            ->when($this->sort === 'relevance', static fn (Builder $query) => $query->orderBy('name'));
    }

    private function searchFranchises(array $franchiseIds, string $baseQuery): Builder
    {
        return Franchise::query()
            ->select(['id', 'name', 'slug', 'description'])
            ->whereIn('id', $franchiseIds)
            ->where(static function (Builder $query) use ($baseQuery) {
                $query->where('name', 'like', "%{$baseQuery}%")
                    ->orWhere('description', 'like', "%{$baseQuery}%");
            })
            ->when($this->sort === 'name', static fn (Builder $query) => $query->orderBy('name'))
            ->when($this->sort === 'latest', static fn (Builder $query) => $query->latest())
            ->when(
                $this->sort === 'relevance',
                static fn (Builder $query) => $query->orderByRaw(
                    'CASE WHEN name LIKE ? THEN 0 ELSE 1 END',
                    ["%{$baseQuery}%"],
                ),
            )
            ->when($this->sort === 'relevance', static fn (Builder $query) => $query->orderBy('name'));
    }
}
