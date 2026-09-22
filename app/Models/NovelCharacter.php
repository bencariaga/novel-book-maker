<?php

namespace App\Models;

use App\Enums\CharacterSignificance;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NovelCharacter extends Model
{
    use HasFactory;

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
