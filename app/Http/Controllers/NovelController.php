<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Novel;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

final class NovelController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(401);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'blurb' => ['nullable', 'string', 'max:4000'],
            'franchise_id' => ['nullable', 'integer'],
        ]);

        $franchiseId = $validated['franchise_id'] ?? null;
        if ($franchiseId) {
            $franchise = $user->franchises()->whereKey($franchiseId)->first();
            abort_unless($franchise !== null, 403);
            Gate::authorize('update', $franchise);
        }

        $baseSlug = Str::slug($validated['title']) ?: 'novel';
        $slug = $baseSlug;
        $counter = 2;
        while (Novel::query()->withTrashed()->where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $counter++;
        }

        $novel = DB::transaction(static fn () => Novel::create([
            'user_id' => $user->id,
            'franchise_id' => $franchiseId,
            'title' => $validated['title'],
            'slug' => $slug,
            'author_name' => $user->name,
            'blurb' => $validated['blurb'] ?? null,
        ]));

        return redirect()
            ->route('novels.write', $novel)
            ->with('success', 'Novel created. Start writing in the workspace.');
    }

    public function destroy(Novel $novel): RedirectResponse
    {
        Gate::authorize('delete', $novel);
        $novel->delete();

        return redirect()->route('novels.index')->with('success', "The novel {$novel->title} has been deleted.");
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(401);
        }

        $novels = Novel::query()
            ->accessibleTo($user)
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
            'chapters' => static fn ($query) => $query
                ->whereNull('parent_id')
                ->with('scenes.povCharacter')
                ->orderBy('sort_order'),
            'characters',
            'inspirations',
            'settings',
            'metadata',
        ]);

        return view('novels.show', compact('novel'));
    }
}
