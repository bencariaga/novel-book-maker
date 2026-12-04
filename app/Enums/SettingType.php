<?php

declare(strict_types=1);

namespace App\Enums;

enum SettingType: string
{
    case UNIVERSE = 'Universe';
    case GALAXY = 'Galaxy';
    case STAR_SYSTEM = 'Star System';
    case PLANET = 'Planet';
    case CONTINENT = 'Continent';
    case COUNTRY = 'Country';
    case REGION = 'Region';
    case CITY = 'City';
    case TOWN = 'Town';
    case VILLAGE = 'Village';
    case NEIGHBORHOOD = 'Neighborhood';
    case BUILDING = 'Building';
    case ROOM = 'Room';
    case NATURAL_LOCATION = 'Natural Location';
    case HISTORICAL_LOCATION = 'Historical Location';
    case OTHER = 'Other';
}
