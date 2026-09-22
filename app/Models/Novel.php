<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\NovelCharacter;

class Novel extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $guarded = [];

    public function franchise(): BelongsTo
    {
        return $this->belongsTo(Franchise::class);
    }

    public function chapters(): HasMany
    {
        return $this->hasMany(Chapter::class);
    }

    public function characters(): BelongsToMany
    {
        return $this->belongsToMany(Character::class, 'novel_characters')
            ->withPivot(['role', 'significance', 'first_chapter_id', 'last_chapter_id', 'description'])
            ->withTimestamps();
    }

    public function novelCharacters(): HasMany
    {
        return $this->hasMany(NovelCharacter::class);
    }

    public function settings(): HasMany
    {
        return $this->hasMany(Setting::class);
    }

    public function inspirations(): HasMany
    {
        return $this->hasMany(Inspiration::class);
    }

    public function metadata(): HasMany
    {
        return $this->hasMany(NovelMetadata::class);
    }
}
