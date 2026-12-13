<?php

declare(strict_types=1);

namespace App\Features\Novels\Workspace\Services;

use App\Models\Novel;

class ManuscriptAnalyticsService
{
	/**
	 * @var array<int, string>
	 */
	private const STOP_WORDS = [
		'about', 'after', 'again', 'against', 'almost', 'alone', 'along', 'already',
		'also', 'although', 'always', 'among', 'another', 'around', 'because', 'been',
		'before', 'being', 'between', 'both', 'could', 'doing', 'down', 'during',
		'each', 'either', 'enough', 'even', 'every', 'first', 'from', 'further',
		'having', 'here', 'herself', 'himself', 'into', 'itself', 'just', 'like',
		'little', 'made', 'make', 'many', 'more', 'most', 'much', 'must', 'myself',
		'neither', 'never', 'only', 'other', 'others', 'ourselves', 'over', 'quite',
		'rather', 'really', 'same', 'several', 'should', 'since', 'some', 'such',
		'than', 'that', 'their', 'theirs', 'them', 'themselves', 'then', 'there',
		'these', 'they', 'this', 'those', 'though', 'through', 'under', 'until',
		'very', 'want', 'well', 'were', 'what', 'when', 'where', 'whether', 'which',
		'while', 'whom', 'whose', 'will', 'with', 'within', 'without', 'would',
		'your', 'yours', 'yourself',
	];

	/**
	 * @return array{
	 *     totalWords: int,
	 *     uniqueWords: int,
	 *     topWords: array<int, array{word: string, count: int}>
	 * }
	 */
	public function analyzeWordFrequency(Novel $novel, int $minWordLength = 4, int $limit = 25): array
	{
		$chapters = $novel->chapters()
			->with(['scenes' => static fn ($query) => $query->select(['id', 'chapter_id', 'content'])])
			->get(['id', 'novel_id', 'content']);

		$chunks = [];
		foreach ($chapters as $chapter) {
			if (! empty($chapter->content)) {
				$chunks[] = strip_tags($chapter->content);
			}

			foreach ($chapter->scenes as $scene) {
				if (! empty($scene->content)) {
					$chunks[] = strip_tags($scene->content);
				}
			}
		}

		$fullText = mb_strtolower(implode(' ', $chunks));
		preg_match_all('/[\p{L}\p{N}\']+/u', $fullText, $matches);
		$tokens = $matches[0] ?? [];

		$totalWords = count($tokens);
		$stopWordsLookup = array_flip(self::STOP_WORDS);
		$counts = [];

		foreach ($tokens as $token) {
			$word = trim($token, "'");
			if (mb_strlen($word) < $minWordLength || isset($stopWordsLookup[$word])) {
				continue;
			}

			$counts[$word] = ($counts[$word] ?? 0) + 1;
		}

		arsort($counts);

		$topWords = [];
		foreach (array_slice($counts, 0, $limit, true) as $word => $count) {
			$topWords[] = [
				'word' => (string) $word,
				'count' => $count,
			];
		}

		return [
			'totalWords' => $totalWords,
			'uniqueWords' => count($counts),
			'topWords' => $topWords,
		];
	}
}
