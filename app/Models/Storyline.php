<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property int $id
 * @property int $novel_id
 * @property string|null $title
 * @property string|null $color
 * @property string|null $description
 * @property int $sort_order
 */
class Storyline extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function colorForDisplay(): string
    {
        $color = $this->color;

        return \is_string($color) && preg_match('/\A#[0-9A-Fa-f]{6}\z/', $color) === 1
            ? $color
            : '#0d9488';
    }

    public function novel(): BelongsTo
    {
        return $this->belongsTo(Novel::class);
    }

    /**
     * @return BelongsToMany<Scene, $this>
     */
    public function scenes(): BelongsToMany
    {
        return $this->belongsToMany(Scene::class, 'scene_storylines');
    }
}
