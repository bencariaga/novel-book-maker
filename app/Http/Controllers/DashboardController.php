<?php

namespace App\Http\Controllers;

use App\Models\Novel;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $franchises = auth()->user()->franchises()->withCount('novels')->latest()->get();
        $franchiseIds = $franchises->modelKeys();

        $novels = Novel::query()
            ->where(fn ($query) => $query->whereNull('franchise_id')->orWhereIn('franchise_id', $franchiseIds))
            ->with(['franchise', 'chapters'])
            ->latest()
            ->get();

        return view('pages.dashboard', [
            'franchises' => $franchises,
            'novels' => $novels,
            'stats' => [
                'words' => $novels->sum(
                    fn (Novel $novel) => $novel->chapters->sum(
                        fn ($chapter) => str_word_count(strip_tags($chapter->content ?? '')),
                    ),
                ),
                'chapters' => $novels->sum(fn (Novel $novel) => $novel->chapters->count()),
                'active' => $novels->filter(
                    fn (Novel $novel) => $novel->getAttribute('updated_at')
                        ?->isAfter(now()->subDays(14)),
                )->count(),
            ],
        ]);
    }
}
