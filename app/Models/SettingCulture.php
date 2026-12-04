<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SettingCulture extends Model
{
    use HasFactory;

    protected $table = 'setting_cultures';

    protected $guarded = [];

    public $timestamps = false;

    public function setting(): BelongsTo
    {
        return $this->belongsTo(Setting::class);
    }

    public function culture(): BelongsTo
    {
        return $this->belongsTo(Culture::class);
    }
}
