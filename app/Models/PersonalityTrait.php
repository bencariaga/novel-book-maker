<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PersonalityTrait extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'is_custom' => 'boolean',
    ];

    public function scopeAvailableToNovel(Builder $query, Novel $novel): Builder
    {
        return $query->where(static function (Builder $query) use ($novel): void {
            $query->where(static fn (Builder $globalQuery) => $globalQuery
                ->whereNull('franchise_id')
                ->whereNull('user_id'));

            if ($novel->franchise_id !== null) {
                $query->orWhere('franchise_id', $novel->franchise_id);
            }

            if ($novel->user_id !== null) {
                $query->orWhere('user_id', $novel->user_id);
            }
        });
    }

    public function franchise(): BelongsTo
    {
        return $this->belongsTo(Franchise::class);
    }

    public function characterTraits(): HasMany
    {
        return $this->hasMany(CharacterTrait::class);
    }
}
