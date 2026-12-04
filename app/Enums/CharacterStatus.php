<?php

declare(strict_types=1);

namespace App\Enums;

enum CharacterStatus: string
{
    case ACTIVE = 'active';
    case INACTIVE = 'inactive';
    case DECEASED = 'deceased';
    case UNKNOWN = 'unknown';
}
