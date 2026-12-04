<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $story_arc_id
 * @property int|null $novel_id
 * @property int|null $chapter_id
 * @property int|null $scene_id
 * @property string|null $plot_point_type
 * @property string|null $title
 * @property string|null $description
 * @property int $sort_order
 */
class PlotPoint extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function storyArc(): BelongsTo
    {
        return $this->belongsTo(StoryArc::class);
    }

    public function novel(): BelongsTo
    {
        return $this->belongsTo(Novel::class);
    }

    public function chapter(): BelongsTo
    {
        return $this->belongsTo(Chapter::class);
    }

    public function scene(): BelongsTo
    {
        return $this->belongsTo(Scene::class);
    }
}
