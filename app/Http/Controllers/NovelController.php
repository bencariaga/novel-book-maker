<?php

namespace App\Http\Controllers;

use App\Models\Novel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class NovelController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'blurb' => ['nullable', 'string', 'max:4000'],
            'franchise_id' => ['nullable', 'integer'],
        ]);

        $franchiseId = $validated['franchise_id'] ?? null;
        if ($franchiseId) {
            $franchise = auth()->user()->franchises()->find($franchiseId);
            abort_unless($franchise, 403);
            Gate::authorize('update', $franchise);
        }

        $baseSlug = Str::slug($validated['title']) ?: 'novel';
        $slug = $baseSlug;
        $counter = 2;
        while (Novel::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$counter++;
        }

        $novel = DB::transaction(fn () => Novel::create([
            'franchise_id' => $franchiseId,
            'title' => $validated['title'],
            'slug' => $slug,
            'author_name' => auth()->user()->name,
            'blurb' => $validated['blurb'] ?? null,
        ]));

        return redirect()->route('novels.write', $novel)
            ->with('success', 'Novel created. Start writing in the workspace.');
    }

    public function destroy(Novel $novel): RedirectResponse
    {
        Gate::authorize('delete', $novel);
        $novel->delete();

        return redirect()->route('novels.index')->with('success', 'Novel moved to archive.');
    }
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
