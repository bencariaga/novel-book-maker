<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NovelSetting extends Model
{
    use HasFactory;

    protected $table = 'novel_settings';

    protected $guarded = [];

    public $timestamps = false;

    public function novel(): BelongsTo
    {
        return $this->belongsTo(Novel::class);
    }

    public function setting(): BelongsTo
    {
        return $this->belongsTo(Setting::class);
    }
}
