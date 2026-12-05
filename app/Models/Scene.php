<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $chapter_id
 * @property string|null $title
 * @property string|null $content
 * @property string|null $summary
 * @property string|null $notes
 * @property string|null $status
 * @property int|null $importance
 * @property int|null $pov_character_id
 * @property int|null $setting_id
 * @property int|null $event_id
 * @property int|null $target_words
 * @property int|null $word_count
 * @property int $sort_order
 * @property-read Chapter $chapter
 * @property-read Character|null $povCharacter
 * @property-read Collection<int, Character> $characters
 * @property-read Setting|null $setting
 * @property-read Event|null $event
 * @property-read Collection<int, Storyline> $storylines
 */
class Scene extends Model
{
    use HasFactory;

    protected $guarded = [];

    /**
     * @return BelongsTo<Chapter, $this>
     */
    public function chapter(): BelongsTo
    {
        return $this->belongsTo(Chapter::class);
    }

    /**
     * @return BelongsTo<Setting, $this>
     */
    public function setting(): BelongsTo
    {
        return $this->belongsTo(Setting::class);
    }

    /**
     * @return BelongsTo<Character, $this>
     */
    public function povCharacter(): BelongsTo
    {
        return $this->belongsTo(Character::class, 'pov_character_id');
    }

    /**
     * @return BelongsToMany<Character, $this>
     */
    public function characters(): BelongsToMany
    {
        return $this->belongsToMany(Character::class, 'scene_characters');
    }

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function timelineEvents(): HasMany
    {
        return $this->hasMany(TimelineEvent::class);
    }

    /**
     * @return BelongsToMany<Storyline, $this>
     */
    public function storylines(): BelongsToMany
    {
        return $this->belongsToMany(Storyline::class, 'scene_storylines');
    }

    public function themes(): BelongsToMany
    {
        return $this->belongsToMany(Theme::class, 'scene_themes');
    }

    public function plotPoints(): HasMany
    {
        return $this->hasMany(PlotPoint::class);
    }
}
