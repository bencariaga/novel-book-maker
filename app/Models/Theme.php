<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string|null $name
 * @property string|null $description
 * @property-read Pivot|null $pivot
 */
class Theme extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $guarded = [];

    public function franchise(): BelongsTo
    {
        return $this->belongsTo(Franchise::class);
    }

    public function novels(): BelongsToMany
    {
        return $this->belongsToMany(Novel::class, 'novel_themes');
    }

    public function characters(): BelongsToMany
    {
        return $this->belongsToMany(Character::class, 'character_themes');
    }

    public function scenes(): BelongsToMany
    {
        return $this->belongsToMany(Scene::class, 'scene_themes');
    }
}
