<?php

declare(strict_types=1);

namespace OpenWeatherMap\Enums;

/**
 * The accumulation window a precipitation volume (rain/snow) is measured over.
 *
 * The forecast endpoint reports the `3h` window; the current-weather endpoint
 * reports the `1h` window. The enum bridges the raw block key to a typed value.
 *
 * @see https://openweathermap.org/api/current?collection=current_forecast
 */
enum AccumulationPeriod: string
{
    case OneHour = '1h';
    case ThreeHour = '3h';
}
