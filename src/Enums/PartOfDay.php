<?php

declare(strict_types=1);

namespace OpenWeatherMap\Enums;

enum PartOfDay: string
{
    case Day = 'd';
    case Night = 'n';
}
