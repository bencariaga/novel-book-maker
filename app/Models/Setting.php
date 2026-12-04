<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\SettingType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int|null $franchise_id
 * @property int|null $parent_id
 * @property string|null $name
 * @property string|null $summary
 * @property string|null $description
 * @property SettingType|null $setting_type
 */
class Setting extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'setting_type' => SettingType::class,
    ];

    public function franchise(): BelongsTo
    {
        return $this->belongsTo(Franchise::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function novels(): BelongsToMany
    {
        return $this->belongsToMany(Novel::class, 'novel_settings');
    }

    public function attributes(): HasMany
    {
        return $this->hasMany(SettingAttribute::class);
    }

    public function cultures(): BelongsToMany
    {
        return $this->belongsToMany(Culture::class, 'setting_cultures');
    }
}
