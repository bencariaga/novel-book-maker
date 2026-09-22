<?php

namespace App\Http\Controllers;

use App\Models\Novel;
use Illuminate\View\View;

class NovelController extends Controller
{
    public function show(Novel $novel): View
    {
        $novel->load([
            'franchise',
            'chapters' => fn ($query) => $query->whereNull('parent_id')->with('children')->orderBy('sort_order'),
            'characters',
            'inspirations',
            'settings',
            'metadata',
        ]);

        return view('novels.show', compact('novel'));
    }

    public function write(Novel $novel): View
    {
        $novel->load([
            'franchise',
            'chapters' => fn ($query) => $query->whereNull('parent_id')->with(['children' => fn ($sceneQuery) => $sceneQuery->orderBy('sort_order'), 'children.povCharacter'])->orderBy('sort_order'),
            'characters' => fn ($query) => $query->orderBy('name'),
        ]);

        return view('novels.write', compact('novel'));
    }
}
