<?php

namespace App\Http\Controllers;

use App\Models\Franchise;
use Illuminate\View\View;

class FranchiseController extends Controller
{
    public function show(Franchise $franchise): View
    {
        $franchise->load(['novels' => fn ($query) => $query->withCount('chapters')->latest()]);

        return view('franchises.show', compact('franchise'));
    }

    public function worldbuilding(Franchise $franchise): View
    {
        abort_unless(
            auth()->check() && auth()->user()->franchises()->whereKey($franchise->id)->exists(),
            403,
        );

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
        abort_unless(
            auth()->check() && auth()->user()->franchises()->whereKey($franchise->id)->exists(),
            403,
        );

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
