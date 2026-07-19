<?php

declare(strict_types=1);

namespace OpenWeatherMap\Enums;

/**
 * Part of the day a forecast entry falls in, from the `sys.pod` field.
 *
 * @see https://openweathermap.org/api/forecast5?collection=current_forecast
 */
enum PartOfDay: string
{
    case Day = 'd';
    case Night = 'n';
}
