<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Franchise;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

final class FranchiseController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(401);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:4000'],
        ]);

        $baseSlug = Str::slug($validated['name']) ?: 'franchise';
        $slug = $baseSlug;
        $counter = 2;
        while (Franchise::query()->withTrashed()->where('user_id', $user->id)->where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $counter++;
        }

        $franchise = DB::transaction(static fn () => $user
            ->franchises()
            ->create([
                'name' => $validated['name'],
                'slug' => $slug,
                'description' => $validated['description'] ?? null,
            ]));

        return redirect()->route('franchises.show', $franchise)->with('success', 'Franchise created.');
    }

    public function destroy(Franchise $franchise): RedirectResponse
    {
        Gate::authorize('delete', $franchise);
        $franchise->delete();

        return redirect()->route('franchises.index')->with('success', "The franchise {$franchise->name} has been deleted.");
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(401);
        }

        $franchises = $user
            ->franchises()
            ->withCount('novels')
            ->latest()
            ->get();

        return view('franchises.index', compact('franchises'));
    }

    public function show(Franchise $franchise): View
    {
        Gate::authorize('view', $franchise);

        $franchise->load(['novels' => static fn ($query) => $query->withCount('chapters')->latest()]);

        return view('franchises.show', compact('franchise'));
    }

    public function worldbuilding(Franchise $franchise): View
    {
        Gate::authorize('view', $franchise);

        $franchise->load([
            'settings' => static fn ($query) => $query->orderBy('name'),
            'species' => static fn ($query) => $query->orderBy('name'),
            'cultures' => static fn ($query) => $query->orderBy('name'),
            'languages' => static fn ($query) => $query->orderBy('name'),
            'religions' => static fn ($query) => $query->orderBy('name'),
            'organizations' => static fn ($query) => $query->orderBy('name'),
            'items' => static fn ($query) => $query->orderBy('name'),
            'events' => static fn ($query) => $query->orderBy('name'),
            'technologies' => static fn ($query) => $query->orderBy('name'),
            'magicSystems' => static fn ($query) => $query->orderBy('name'),
        ]);

        return view('franchises.worldbuilding', compact('franchise'));
    }

    public function storyPlanning(Franchise $franchise): View
    {
        Gate::authorize('view', $franchise);

        $franchise->load([
            'novels.storyArcs.characters' => static fn ($query) => $query->orderBy('name'),
            'novels.plotPoints' => static fn ($query) => $query->orderBy('sort_order'),
            'novels.narrativeSettings',
            'timelines.events' => static fn ($query) => $query->orderBy('sort_order'),
            'themes' => static fn ($query) => $query->orderBy('name'),
            'genres' => static fn ($query) => $query->orderBy('name'),
        ]);

        return view('franchises.story-planning', compact('franchise'));
    }
}
