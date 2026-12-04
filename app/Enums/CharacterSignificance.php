<?php

declare(strict_types=1);

namespace App\Enums;

enum CharacterSignificance: string
{
    case MAIN = 'Main';
    case SUPPORTING = 'Supporting';
    case MINOR = 'Minor';
    case BACKGROUND = 'Background';
}
