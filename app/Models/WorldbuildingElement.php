<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorldbuildingElement extends Model
{
    protected $guarded = [];

    public function novel(): BelongsTo
    {
        return $this->belongsTo(Novel::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(WorldbuildingCategory::class);
    }

    public function relationships(): HasMany
    {
        return $this->hasMany(WorldbuildingRelationship::class, 'element_id');
    }

    public function relatedRelationships(): HasMany
    {
        return $this->hasMany(WorldbuildingRelationship::class, 'related_element_id');
    }
}
