<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Novel;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use stdClass;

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
            ->select([
                'novels.id',
                'novels.franchise_id',
                'novels.title',
                'novels.slug',
                'novels.blurb',
                'novels.premise_one_sentence',
                'novels.updated_at',
            ])
            ->with(['franchise:id,name'])
            ->withCount('chapters')
            ->latest()
            ->get();
        $novelIds = $novels->modelKeys();
        $directChapterWords = $novelIds === []
            ? 0
            : DB::table('chapters')
                ->select('content')
                ->whereIn('novel_id', $novelIds)
                ->whereNotNull('content')
                ->where('content', '<>', '')
                ->cursor()
                ->sum(static fn (stdClass $chapter): int => str_word_count(strip_tags((string) $chapter->content)));
        $sceneWords = $novelIds === []
            ? 0
            : (int) DB::table('scenes')
                ->join('chapters', 'chapters.id', '=', 'scenes.chapter_id')
                ->whereIn('chapters.novel_id', $novelIds)
                ->sum('scenes.word_count');
        $legacySceneWords = $novelIds === []
            ? 0
            : DB::table('scenes')
                ->select('scenes.content')
                ->join('chapters', 'chapters.id', '=', 'scenes.chapter_id')
                ->whereIn('chapters.novel_id', $novelIds)
                ->where('scenes.word_count', 0)
                ->whereNotNull('scenes.content')
                ->where('scenes.content', '<>', '')
                ->cursor()
                ->sum(static fn (stdClass $scene): int => str_word_count(strip_tags((string) $scene->content)));
        $activeSince = now()->subDays(14);

        return view('pages.dashboard', [
            'franchises' => $franchises,
            'novels' => $novels,
            'stats' => [
                'words' => $directChapterWords + $sceneWords + $legacySceneWords,
                'chapters' => $novels->sum('chapters_count'),
                'active' => $novels
                    ->filter(
                        static fn (Novel $novel) => $novel->getAttribute('updated_at')?->isAfter($activeSince),
                    )
                    ->count(),
            ],
        ]);
    }
}
