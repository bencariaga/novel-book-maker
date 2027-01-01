<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CharacterStatus;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property-read int $id
 * @property-read int|null $franchise_id
 * @property-read string|null $name
 * @property-read string|null $full_name
 * @property-read string|null $summary
 * @property-read string|null $alias
 * @property-read CharacterStatus|string|null $status
 * @property-read string|null $role
 * @property-read string|null $significance
 * @property-read string|null $description
 * @property-read Pivot|null $pivot
 * @property-read CharacterProfile|null $profile
 * @property-read CharacterPersonality|null $personality
 * @property-read Collection<int, CharacterRelationship> $relationships
 */
class Character extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'status' => CharacterStatus::class,
    ];

    public function franchise(): BelongsTo
    {
        return $this->belongsTo(Franchise::class);
    }

    /**
     * @return BelongsToMany<Novel, $this>
     */
    public function novels(): BelongsToMany
    {
        return $this
            ->belongsToMany(Novel::class, 'novel_characters')
            ->withPivot(['role', 'significance', 'first_chapter_id', 'last_chapter_id', 'description'])
            ->withTimestamps();
    }

    /**
     * @return BelongsToMany<Scene, $this>
     */
    public function scenes(): BelongsToMany
    {
        return $this->belongsToMany(Scene::class, 'scene_characters');
    }

    public function novelCharacters(): HasMany
    {
        return $this->hasMany(NovelCharacter::class);
    }

    /**
     * @return HasOne<CharacterProfile, $this>
     */
    public function profile(): HasOne
    {
        return $this->hasOne(CharacterProfile::class);
    }

    public function physicalAttributes(): HasMany
    {
        return $this->hasMany(CharacterPhysicalAttribute::class);
    }

    /**
     * @return HasOne<CharacterPersonality, $this>
     */
    public function personality(): HasOne
    {
        return $this->hasOne(CharacterPersonality::class);
    }

    /**
     * @return HasMany<CharacterTrait, $this>
     */
    public function traits(): HasMany
    {
        return $this->hasMany(CharacterTrait::class);
    }

    public function goals(): HasMany
    {
        return $this->hasMany(CharacterGoal::class);
    }

    public function fears(): HasMany
    {
        return $this->hasMany(CharacterFear::class);
    }

    public function desires(): HasMany
    {
        return $this->hasMany(CharacterDesire::class);
    }

    public function values(): HasMany
    {
        return $this->hasMany(CharacterValue::class);
    }

    public function strengths(): HasMany
    {
        return $this->hasMany(CharacterStrength::class);
    }

    public function flaws(): HasMany
    {
        return $this->hasMany(CharacterFlaw::class);
    }

    public function abilities(): HasMany
    {
        return $this->hasMany(CharacterAbility::class);
    }

    public function roles(): HasMany
    {
        return $this->hasMany(CharacterRole::class);
    }

    /**
     * @return HasMany<CharacterRelationship, $this>
     */
    public function relationships(): HasMany
    {
        return $this->hasMany(CharacterRelationship::class, 'character_id');
    }

    public function relatedRelationships(): HasMany
    {
        return $this->hasMany(CharacterRelationship::class, 'related_character_id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(CharacterHistory::class);
    }

    public function arcs(): HasMany
    {
        return $this->hasMany(CharacterArc::class);
    }

    public function cultures(): HasMany
    {
        return $this->hasMany(CharacterCulture::class);
    }

    public function languages(): HasMany
    {
        return $this->hasMany(CharacterLanguage::class);
    }

    public function religions(): HasMany
    {
        return $this->hasMany(CharacterReligion::class);
    }

    public function organizations(): HasMany
    {
        return $this->hasMany(CharacterOrganization::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(CharacterItem::class);
    }

    public function tags(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'taggable');
    }

    public function trivia(): MorphMany
    {
        return $this->morphMany(Trivia::class, 'triviable');
    }

    public function inspirationLinks(): MorphMany
    {
        return $this->morphMany(InspirationLink::class, 'inspirationable');
    }
}
