<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CharacterCulture extends Model
{
    use HasFactory;

    protected $table = 'character_cultures';

    protected $guarded = [];

    public $timestamps = false;

    public function character(): BelongsTo
    {
        return $this->belongsTo(Character::class);
    }

    public function culture(): BelongsTo
    {
        return $this->belongsTo(Culture::class);
    }
}
