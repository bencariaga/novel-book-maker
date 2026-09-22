<?php

namespace App\Enums;

enum CharacterSignificance: string
{
    case MAIN = 'Main';
    case SUPPORTING = 'Supporting';
    case MINOR = 'Minor';
    case BACKGROUND = 'Background';
}
