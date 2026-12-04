<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class InspirationLink extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function inspiration(): BelongsTo
    {
        return $this->belongsTo(Inspiration::class);
    }

    public function inspirationable(): MorphTo
    {
        return $this->morphTo();
    }
}
