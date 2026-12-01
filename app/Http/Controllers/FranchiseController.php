<?php

namespace App\Http\Controllers;

use App\Models\Franchise;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class FranchiseController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:4000'],
        ]);

        $baseSlug = Str::slug($validated['name']) ?: 'franchise';
        $slug = $baseSlug;
        $counter = 2;
        while (Franchise::withTrashed()->where('user_id', auth()->id())->where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $counter++;
        }

        $franchise = DB::transaction(fn () => auth()->user()->franchises()->create([
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
        ]));

        return redirect()->route('franchises.show', $franchise)
            ->with('success', 'Franchise created.');
    }

    public function destroy(Franchise $franchise): RedirectResponse
    {
        Gate::authorize('delete', $franchise);
        $franchise->delete();

        return redirect()->route('franchises.index')->with('success', 'Franchise archived.');
    }

    public function index(): View
    {
        $franchises = auth()->user()->franchises()
            ->withCount('novels')
            ->latest()
            ->get();

        return view('franchises.index', compact('franchises'));
    }

    public function show(Franchise $franchise): View
    {
        Gate::authorize('view', $franchise);

        $franchise->load(['novels' => fn ($query) => $query->withCount('chapters')->latest()]);

        return view('franchises.show', compact('franchise'));
    }

    public function worldbuilding(Franchise $franchise): View
    {
        Gate::authorize('view', $franchise);

        $franchise->load([
            'settings' => fn ($query) => $query->orderBy('name'),
            'species' => fn ($query) => $query->orderBy('name'),
            'cultures' => fn ($query) => $query->orderBy('name'),
            'languages' => fn ($query) => $query->orderBy('name'),
            'religions' => fn ($query) => $query->orderBy('name'),
            'organizations' => fn ($query) => $query->orderBy('name'),
            'items' => fn ($query) => $query->orderBy('name'),
            'events' => fn ($query) => $query->orderBy('name'),
            'technologies' => fn ($query) => $query->orderBy('name'),
            'magicSystems' => fn ($query) => $query->orderBy('name'),
        ]);

        return view('franchises.worldbuilding', compact('franchise'));
    }

    public function storyPlanning(Franchise $franchise): View
    {
        Gate::authorize('view', $franchise);

        $franchise->load([
            'novels.storyArcs.characters' => fn ($query) => $query->orderBy('name'),
            'novels.plotPoints' => fn ($query) => $query->orderBy('sort_order'),
            'novels.narrativeSettings',
            'timelines.events' => fn ($query) => $query->orderBy('sort_order'),
            'themes' => fn ($query) => $query->orderBy('name'),
            'genres' => fn ($query) => $query->orderBy('name'),
        ]);

        return view('franchises.story-planning', compact('franchise'));
    }
}
