<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\InspirationCategory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Inspiration extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'category' => InspirationCategory::class,
    ];

    public function franchise(): BelongsTo
    {
        return $this->belongsTo(Franchise::class);
    }

    public function realLifeDetails(): HasOne
    {
        return $this->hasOne(RealLifeInspiration::class);
    }

    public function workDetails(): HasOne
    {
        return $this->hasOne(WorkInspiration::class);
    }

    public function links(): HasMany
    {
        return $this->hasMany(InspirationLink::class);
    }
}
