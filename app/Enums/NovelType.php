<?php

declare(strict_types=1);

namespace App\Enums;

enum NovelType: string
{
    case ORIGINAL = 'Original';
    case PREQUEL = 'Prequel';
    case SEQUEL = 'Sequel';
}
