<?php

declare(strict_types=1);

namespace App\Enums;

enum CharacterTraitPolarity: string
{
    case POSITIVE = 'Positive';
    case NEGATIVE = 'Negative';
    case NEUTRAL = 'Neutral';
}
