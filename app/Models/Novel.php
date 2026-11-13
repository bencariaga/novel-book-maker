<?php

namespace App\Models;

use App\Enums\NovelType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Novel extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'novel_type' => NovelType::class,
    ];

    public function franchise(): BelongsTo
    {
        return $this->belongsTo(Franchise::class);
    }

    /**
     * @return HasMany<Chapter, $this>
     */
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

    public function storylines(): HasMany
    {
        return $this->hasMany(Storyline::class)->orderBy('sort_order');
    }

    public function timelines(): HasMany
    {
        return $this->hasMany(Timeline::class);
    }

    public function themes(): BelongsToMany
    {
        return $this->belongsToMany(Theme::class, 'novel_themes');
    }

    public function genres(): BelongsToMany
    {
        return $this->belongsToMany(Genre::class, 'novel_genres');
    }

    public function storyArcs(): HasMany
    {
        return $this->hasMany(StoryArc::class);
    }

    public function plotPoints(): HasMany
    {
        return $this->hasMany(PlotPoint::class);
    }

    public function narrativeSettings(): HasOne
    {
        return $this->hasOne(NarrativeSetting::class);
    }

    public function settings(): BelongsToMany
    {
        return $this->belongsToMany(Setting::class, 'novel_settings');
    }

    public function inspirations(): MorphToMany
    {
        return $this->morphToMany(Inspiration::class, 'inspirationable', 'inspiration_links');
    }

    public function inspirationLinks(): HasMany
    {
        return $this->hasMany(InspirationLink::class, 'inspirationable_id')->where('inspirationable_type', self::class);
    }

    public function metadata(): HasMany
    {
        return $this->hasMany(NovelMetadata::class);
    }
}
