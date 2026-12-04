<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CharacterTraitPolarity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CharacterTrait extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'polarity' => CharacterTraitPolarity::class,
    ];

    public function character(): BelongsTo
    {
        return $this->belongsTo(Character::class);
    }

    public function personalityTrait(): BelongsTo
    {
        return $this->belongsTo(PersonalityTrait::class);
    }
}
