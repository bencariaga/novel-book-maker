<?php

namespace App\Http\Controllers;

use App\Models\Novel;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class NovelController extends Controller
{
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
