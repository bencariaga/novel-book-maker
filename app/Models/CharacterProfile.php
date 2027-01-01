<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $character_id
 * @property int|null $setting_id
 * @property string|null $bio
 * @property string|null $age
 * @property string|null $gender
 * @property-read Setting|null $setting
 */
class CharacterProfile extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function character(): BelongsTo
    {
        return $this->belongsTo(Character::class);
    }

    /**
     * @return BelongsTo<Setting, $this>
     */
    public function setting(): BelongsTo
    {
        return $this->belongsTo(Setting::class);
    }
}
