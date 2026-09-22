<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\SettingCulture;
use App\Models\CharacterCulture;

class Culture extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function franchise(): BelongsTo
    {
        return $this->belongsTo(Franchise::class);
    }

    public function settingCultures(): HasMany
    {
        return $this->hasMany(SettingCulture::class);
    }

    public function characterCultures(): HasMany
    {
        return $this->hasMany(CharacterCulture::class);
    }
}
