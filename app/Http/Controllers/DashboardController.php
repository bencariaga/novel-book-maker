<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Novel;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

final class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $user = Auth::guard()->user();
        if (! $user instanceof User) {
            abort(401);
        }

        $franchises = $user->franchises()->withCount('novels')->latest()->get();
        $novels = Novel::query()
            ->accessibleTo($user)
            ->with(['franchise', 'chapters'])
            ->latest()
            ->get();

        return view('pages.dashboard', [
            'franchises' => $franchises,
            'novels' => $novels,
            'stats' => [
                'words' => $novels->sum(
                    static fn (Novel $novel) => $novel->chapters->sum(
                        static fn ($chapter) => str_word_count(strip_tags($chapter->content ?? '')),
                    ),
                ),
                'chapters' => $novels->sum(static fn (Novel $novel) => $novel->chapters->count()),
                'active' => $novels
                    ->filter(
                        static fn (Novel $novel) => $novel->getAttribute('updated_at')?->isAfter(now()->subDays(14)),
                    )
                    ->count(),
            ],
        ]);
    }
}
