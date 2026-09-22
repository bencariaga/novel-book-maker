<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\PersonalityTrait;

class CharacterTrait extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function character(): BelongsTo
    {
        return $this->belongsTo(Character::class);
    }

    public function personalityTrait(): BelongsTo
    {
        return $this->belongsTo(PersonalityTrait::class);
    }
}
