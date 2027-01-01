<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\NovelType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int|null $user_id
 * @property int|null $franchise_id
 * @property string|null $title
 * @property string|null $subtitle
 * @property string|null $series_name
 * @property int|null $volume_number
 * @property string|null $genre
 * @property string|null $author_name
 * @property int|null $target_words
 * @property string|null $blurb
 * @property string|null $slug
 * @property string|null $status
 * @property NovelType|null $novel_type
 * @property string|null $premise_one_sentence
 * @property string|null $premise_one_paragraph
 * @property string|null $premise_one_page
 * @property string|null $full_synopsis
 * @property-read Franchise|null $franchise
 * @property-read User|null $user
 * @property-read Collection<int, Chapter> $chapters
 * @property-read Collection<int, Character> $characters
 * @property-read Collection<int, Storyline> $storylines
 * @property-read Collection<int, PlotPoint> $plotPoints
 * @property-read Collection<int, StoryArc> $storyArcs
 * @property-read Collection<int, Theme> $themes
 * @property-read Collection<int, Genre> $genres
 * @property-read NarrativeSetting|null $narrativeSettings
 * @property-read Collection<int, Setting> $settings
 * @property-read Collection<int, Timeline> $timelines
 * @property-read Collection<int, NovelMetadata> $metadata
 *
 * @method static Builder<Novel> accessibleTo(User $user)
 */
class Novel extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'novel_type' => NovelType::class,
    ];

    /**
     * @return BelongsTo<Franchise, $this>
     */
    public function franchise(): BelongsTo
    {
        return $this->belongsTo(Franchise::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeAccessibleTo(Builder $query, User $user): Builder
    {
        return $query->where(static function (Builder $query) use ($user) {
            $query
                ->whereHas('franchise', static fn (Builder $franchiseQuery) => $franchiseQuery
                    ->withoutGlobalScope(SoftDeletingScope::class)
                    ->where('franchises.user_id', $user->id))
                ->orWhere(static fn (Builder $standaloneQuery) => $standaloneQuery
                    ->whereNull('novels.franchise_id')
                    ->where('novels.user_id', $user->id));
        });
    }

    /**
     * @return HasMany<Chapter, $this>
     */
    public function chapters(): HasMany
    {
        return $this->hasMany(Chapter::class);
    }

    /**
     * @return BelongsToMany<Character, $this>
     */
    public function characters(): BelongsToMany
    {
        return $this
            ->belongsToMany(Character::class, 'novel_characters')
            ->withPivot(['role', 'significance', 'first_chapter_id', 'last_chapter_id', 'description'])
            ->withTimestamps();
    }

    public function novelCharacters(): HasMany
    {
        return $this->hasMany(NovelCharacter::class);
    }

    /**
     * @return HasMany<Storyline, $this>
     */
    public function storylines(): HasMany
    {
        return $this->hasMany(Storyline::class)->orderBy('sort_order');
    }

    /**
     * @return HasMany<Timeline, $this>
     */
    public function timelines(): HasMany
    {
        return $this->hasMany(Timeline::class);
    }

    /**
     * @return BelongsToMany<Theme, $this>
     */
    public function themes(): BelongsToMany
    {
        return $this->belongsToMany(Theme::class, 'novel_themes')->withPivot('description');
    }

    /**
     * @return BelongsToMany<Genre, $this>
     */
    public function genres(): BelongsToMany
    {
        return $this->belongsToMany(Genre::class, 'novel_genres');
    }

    /**
     * @return HasMany<StoryArc, $this>
     */
    public function storyArcs(): HasMany
    {
        return $this->hasMany(StoryArc::class);
    }

    /**
     * @return HasMany<PlotPoint, $this>
     */
    public function plotPoints(): HasMany
    {
        return $this->hasMany(PlotPoint::class);
    }

    /**
     * @return HasOne<NarrativeSetting, $this>
     */
    public function narrativeSettings(): HasOne
    {
        return $this->hasOne(NarrativeSetting::class);
    }

    /**
     * @return BelongsToMany<Setting, $this>
     */
    public function settings(): BelongsToMany
    {
        return $this->belongsToMany(Setting::class, 'novel_settings');
    }

    /**
     * @return HasMany<WorldbuildingElement, $this>
     */
    public function worldbuildingElements(): HasMany
    {
        return $this->hasMany(WorldbuildingElement::class);
    }

    public function inspirations(): MorphToMany
    {
        return $this->morphToMany(Inspiration::class, 'inspirationable', 'inspiration_links');
    }

    public function inspirationLinks(): HasMany
    {
        return $this->hasMany(InspirationLink::class, 'inspirationable_id')->where('inspirationable_type', self::class);
    }

    /**
     * @return HasMany<NovelMetadata, $this>
     */
    public function metadata(): HasMany
    {
        return $this->hasMany(NovelMetadata::class);
    }
}
