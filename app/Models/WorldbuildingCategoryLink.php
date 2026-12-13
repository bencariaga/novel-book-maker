<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorldbuildingCategoryLink extends Model
{
    protected $guarded = [];

    public function category(): BelongsTo
    {
        return $this->belongsTo(WorldbuildingCategory::class, 'category_id');
    }

    public function relatedCategory(): BelongsTo
    {
        return $this->belongsTo(WorldbuildingCategory::class, 'related_category_id');
    }
}
