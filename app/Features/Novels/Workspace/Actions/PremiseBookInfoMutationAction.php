<?php

declare(strict_types=1);

namespace App\Features\Novels\Workspace\Actions;

use App\Models\Novel;

class PremiseBookInfoMutationAction
{
    /**
     * @param  array{
     *     title: string,
     *     subtitle: string,
     *     series_name: string,
     *     volume_number: int|null,
     *     genre: string,
     *     author_name: string,
     *     target_words: int,
     *     blurb: string
     * }  $attributes
     */
    public function updateBookInfo(Novel $novel, array $attributes): Novel
    {
        $novel->update([
            'title' => $attributes['title'],
            'subtitle' => $attributes['subtitle'],
            'series_name' => $attributes['series_name'],
            'volume_number' => $attributes['volume_number'],
            'genre' => $attributes['genre'],
            'author_name' => $attributes['author_name'],
            'target_words' => $attributes['target_words'],
            'blurb' => $attributes['blurb'],
        ]);

        return $novel;
    }

    /**
     * @param  array{
     *     premise_one_sentence: string,
     *     premise_one_paragraph: string,
     *     premise_one_page: string,
     *     full_synopsis: string
     * }  $attributes
     */
    public function updatePremise(Novel $novel, array $attributes): Novel
    {
        $novel->update([
            'premise_one_sentence' => $attributes['premise_one_sentence'],
            'premise_one_paragraph' => $attributes['premise_one_paragraph'],
            'premise_one_page' => $attributes['premise_one_page'],
            'full_synopsis' => $attributes['full_synopsis'],
        ]);

        return $novel;
    }
}
