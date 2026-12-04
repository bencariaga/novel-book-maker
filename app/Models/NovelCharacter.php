<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CharacterSignificance;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * @property int $id
 * @property int $novel_id
 * @property int $character_id
 * @property string|null $role
 * @property CharacterSignificance|null $significance
 * @property string|null $description
 */
class NovelCharacter extends Pivot
{
    protected $table = 'novel_characters';

    protected $guarded = [];

    protected $casts = [
        'significance' => CharacterSignificance::class,
    ];

    public function novel(): BelongsTo
    {
        return $this->belongsTo(Novel::class);
    }

    public function character(): BelongsTo
    {
        return $this->belongsTo(Character::class);
    }

    public function firstChapter(): BelongsTo
    {
        return $this->belongsTo(Chapter::class, 'first_chapter_id');
    }

    public function lastChapter(): BelongsTo
    {
        return $this->belongsTo(Chapter::class, 'last_chapter_id');
    }
}
