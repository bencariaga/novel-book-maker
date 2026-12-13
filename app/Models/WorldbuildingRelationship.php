<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorldbuildingRelationship extends Model
{
    protected $guarded = [];

    public function element(): BelongsTo
    {
        return $this->belongsTo(WorldbuildingElement::class, 'element_id');
    }

    public function relatedElement(): BelongsTo
    {
        return $this->belongsTo(WorldbuildingElement::class, 'related_element_id');
    }
}
