<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

class Tag extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function novels(): MorphToMany
    {
        return $this->morphedByMany(Novel::class, 'taggable');
    }

    public function characters(): MorphToMany
    {
        return $this->morphedByMany(Character::class, 'taggable');
    }

    public function settings(): MorphToMany
    {
        return $this->morphedByMany(Setting::class, 'taggable');
    }

    public function organizations(): MorphToMany
    {
        return $this->morphedByMany(Organization::class, 'taggable');
    }

    public function items(): MorphToMany
    {
        return $this->morphedByMany(Item::class, 'taggable');
    }

    public function events(): MorphToMany
    {
        return $this->morphedByMany(Event::class, 'taggable');
    }
}
