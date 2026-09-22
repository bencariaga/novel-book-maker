<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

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
}
