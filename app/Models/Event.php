<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Event extends Model
{
    use HasFactory;

    protected $guarded = [];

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
}
