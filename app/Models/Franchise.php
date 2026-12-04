<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property-read int $id
 * @property-read int $user_id
 * @property-read string $name
 * @property-read string $slug
 */
class Franchise extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $guarded = [];

    public function novels(): HasMany
    {
        return $this->hasMany(Novel::class);
    }

    public function characters(): HasMany
    {
        return $this->hasMany(Character::class);
    }

    public function themes(): HasMany
    {
        return $this->hasMany(Theme::class);
    }

    public function genres(): HasMany
    {
        return $this->hasMany(Genre::class);
    }

    public function timelines(): HasMany
    {
        return $this->hasMany(Timeline::class);
    }

    public function settings(): HasMany
    {
        return $this->hasMany(Setting::class);
    }

    public function species(): HasMany
    {
        return $this->hasMany(Species::class);
    }

    public function cultures(): HasMany
    {
        return $this->hasMany(Culture::class);
    }

    public function languages(): HasMany
    {
        return $this->hasMany(Language::class);
    }

    public function religions(): HasMany
    {
        return $this->hasMany(Religion::class);
    }

    public function organizations(): HasMany
    {
        return $this->hasMany(Organization::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    public function technologies(): HasMany
    {
        return $this->hasMany(Technology::class);
    }

    public function magicSystems(): HasMany
    {
        return $this->hasMany(MagicSystem::class);
    }

    public function inspirations(): HasMany
    {
        return $this->hasMany(Inspiration::class);
    }
}
