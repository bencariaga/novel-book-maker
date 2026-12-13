<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorldbuildingCategory extends Model
{
    protected $guarded = [];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    public function elements(): HasMany
    {
        return $this->hasMany(WorldbuildingElement::class, 'category_id');
    }

    public function categoryLinks(): HasMany
    {
        return $this->hasMany(WorldbuildingCategoryLink::class, 'category_id');
    }
}
