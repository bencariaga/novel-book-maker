<?php

namespace App\Enums;

enum NovelType: string
{
    case ORIGINAL = 'Original';
    case PREQUEL = 'Prequel';
    case SEQUEL = 'Sequel';
}
