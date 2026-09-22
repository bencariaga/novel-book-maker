<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class StoryArc extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $guarded = [];

    public function novel(): BelongsTo
    {
        return $this->belongsTo(Novel::class);
    }

    public function characters(): BelongsToMany
    {
        return $this->belongsToMany(Character::class, 'arc_characters')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function plotPoints(): HasMany
    {
        return $this->hasMany(PlotPoint::class);
    }
}
