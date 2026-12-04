<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $novel_id
 * @property string|null $point_of_view
 * @property string|null $narrative_person
 * @property string|null $tense
 * @property string|null $narrative_style
 * @property string|null $description
 */
class NarrativeSetting extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function novel(): BelongsTo
    {
        return $this->belongsTo(Novel::class);
    }
}
