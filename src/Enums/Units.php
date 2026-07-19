<?php

declare(strict_types=1);

namespace OpenWeatherMap\Enums;

/**
 * Measurement system for forecast values, sent as the `units` query parameter.
 *
 * @see https://openweathermap.org/api/forecast5?collection=current_forecast
 */
enum Units: string
{
    case Standard = 'standard';
    case Metric = 'metric';
    case Imperial = 'imperial';
}
