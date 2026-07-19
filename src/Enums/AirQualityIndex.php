<?php

declare(strict_types=1);

namespace OpenWeatherMap\Enums;

/**
 * Air Quality Index (AQI) from the `main.aqi` field: a 1 (Good) to 5
 * (Very Poor) qualitative scale. Hydrated with `from()`, so an index outside
 * the documented range intentionally throws.
 *
 * @see https://openweathermap.org/api/air-pollution
 */
enum AirQualityIndex: int
{
    case Good = 1;
    case Fair = 2;
    case Moderate = 3;
    case Poor = 4;
    case VeryPoor = 5;
}
