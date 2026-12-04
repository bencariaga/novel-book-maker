<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int|null $franchise_id
 * @property int|null $novel_id
 * @property string|null $name
 * @property string|null $description
 * @property string|null $scope
 */
class Timeline extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $guarded = [];

    public function franchise(): BelongsTo
    {
        return $this->belongsTo(Franchise::class);
    }

    public function novel(): BelongsTo
    {
        return $this->belongsTo(Novel::class);
    }

    /**
     * @return HasMany<TimelineEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(TimelineEvent::class)->orderBy('sort_order');
    }
}
