<?php

namespace App\Http\Controllers;

use App\Models\Novel;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class NovelController extends Controller
{
    public function index(): View
    {
        $franchiseIds = auth()->user()->franchises()->pluck('id')->all();

        $novels = Novel::query()
            ->where(fn ($query) => $query->whereNull('franchise_id')->orWhereIn('franchise_id', $franchiseIds))
            ->with(['franchise', 'chapters'])
            ->latest()
            ->get();

        return view('novels.index', compact('novels'));
    }

    public function show(Novel $novel): View
    {
        Gate::authorize('view', $novel);

        $novel->load([
            'franchise',
            'chapters' => fn ($query) => $query->whereNull('parent_id')->with('scenes.povCharacter')->orderBy('sort_order'),
            'characters',
            'inspirations',
            'settings',
            'metadata',
        ]);

        return view('novels.show', compact('novel'));
    }

    public function write(Novel $novel): View
    {
        Gate::authorize('view', $novel);

        $novel->load([
            'franchise',
            'chapters' => fn ($query) => $query->whereNull('parent_id')->with('scenes.povCharacter')->orderBy('sort_order'),
            'characters' => fn ($query) => $query->orderBy('name'),
        ]);

        return view('novels.write', compact('novel'));
    }
}
