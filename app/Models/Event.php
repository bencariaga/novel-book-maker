<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int|null $franchise_id
 * @property string|null $name
 * @property string|null $title
 * @property string|null $description
 */
class Event extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function getTitleAttribute(): ?string
    {
        return $this->getAttribute('name');
    }

    public function setTitleAttribute(?string $value): void
    {
        $this->setAttribute('name', $value);
    }

    public function franchise(): BelongsTo
    {
        return $this->belongsTo(Franchise::class);
    }

    public function characters(): BelongsToMany
    {
        return $this->belongsToMany(Character::class, 'event_characters');
    }

    public function locations(): BelongsToMany
    {
        return $this->belongsToMany(Setting::class, 'event_locations');
    }

    public function timelineEvents(): HasMany
    {
        return $this->hasMany(TimelineEvent::class);
    }

    public function scenes(): HasMany
    {
        return $this->hasMany(Scene::class);
    }
}
