<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CharacterOrganization extends Model
{
    use HasFactory;

    protected $table = 'character_organizations';

    protected $guarded = [];

    public $timestamps = false;

    public function character(): BelongsTo
    {
        return $this->belongsTo(Character::class);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
