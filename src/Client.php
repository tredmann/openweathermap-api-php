<?php

declare(strict_types=1);

namespace OpenWeatherMap;

use OpenWeatherMap\Data\ForecastResponse;
use OpenWeatherMap\Enums\Language;
use OpenWeatherMap\Enums\Units;
use OpenWeatherMap\Http\OpenWeatherMapConnector;
use OpenWeatherMap\Http\Requests\ForecastRequest;

/**
 * Thin entry point to the OpenWeatherMap API.
 *
 * The underlying {@see OpenWeatherMapConnector} is exposed via the readonly
 * `$connector` property for callers who need the raw Saloon response (for
 * example to inspect the HTTP status when `forecast()` returns null).
 *
 * @see https://openweathermap.org/api/forecast5?collection=current_forecast
 */
final readonly class Client
{
    public OpenWeatherMapConnector $connector;

    public function __construct(string $apiKey)
    {
        $this->connector = new OpenWeatherMapConnector($apiKey);
    }

    /**
     * Fetch the 5-day / 3-hour forecast for a pair of coordinates.
     *
     * Returns null on any non-2xx response; use the `$connector` property to
     * obtain the raw response when the failure reason is needed.
     */
    public function forecast(
        float $latitude,
        float $longitude,
        ?Units $units = null,
        ?Language $language = null,
        ?int $count = null,
    ): ?ForecastResponse {
        $dto = $this->connector
            ->send(new ForecastRequest($latitude, $longitude, $units, $language, $count))
            ->dto();

        return $dto instanceof ForecastResponse ? $dto : null;
    }
}
