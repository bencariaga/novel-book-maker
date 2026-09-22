<?php

namespace App\Enums;

enum CharacterStatus: string
{
    case ACTIVE = 'active';
    case INACTIVE = 'inactive';
    case DECEASED = 'deceased';
    case UNKNOWN = 'unknown';
}
