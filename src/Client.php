<?php

declare(strict_types=1);

namespace OpenWeatherMap;

use OpenWeatherMap\Data\AirPollutionItem;
use OpenWeatherMap\Data\AirPollutionResponse;
use OpenWeatherMap\Data\CurrentWeatherResponse;
use OpenWeatherMap\Data\ForecastResponse;
use OpenWeatherMap\Data\GeoLocation;
use OpenWeatherMap\Data\ZipLocation;
use OpenWeatherMap\Enums\Language;
use OpenWeatherMap\Enums\Units;
use OpenWeatherMap\Http\OpenWeatherMapConnector;
use OpenWeatherMap\Http\Requests\CurrentAirPollutionRequest;
use OpenWeatherMap\Http\Requests\CurrentWeatherRequest;
use OpenWeatherMap\Http\Requests\DirectGeocodingRequest;
use OpenWeatherMap\Http\Requests\ForecastAirPollutionRequest;
use OpenWeatherMap\Http\Requests\ForecastRequest;
use OpenWeatherMap\Http\Requests\ReverseGeocodingRequest;
use OpenWeatherMap\Http\Requests\ZipGeocodingRequest;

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

    /**
     * Fetch the current weather for a pair of coordinates.
     *
     * Returns null on any non-2xx response; use the `$connector` property to
     * obtain the raw response when the failure reason is needed.
     */
    public function currentWeather(
        float $latitude,
        float $longitude,
        ?Units $units = null,
        ?Language $language = null,
    ): ?CurrentWeatherResponse {
        $dto = $this->connector
            ->send(new CurrentWeatherRequest($latitude, $longitude, $units, $language))
            ->dto();

        return $dto instanceof CurrentWeatherResponse ? $dto : null;
    }

    /**
     * Fetch the current air pollution for a pair of coordinates.
     *
     * The endpoint returns a single reading; this unwraps it to one
     * {@see AirPollutionItem}. Returns null on any non-2xx response, or when
     * the reading list is empty; use the `$connector` property to obtain the
     * raw response when the failure reason is needed.
     */
    public function currentAirPollution(float $latitude, float $longitude): ?AirPollutionItem
    {
        $dto = $this->connector
            ->send(new CurrentAirPollutionRequest($latitude, $longitude))
            ->dto();

        return $dto instanceof AirPollutionItem ? $dto : null;
    }

    /**
     * Fetch the hourly air-pollution forecast for a pair of coordinates.
     *
     * Returns null on any non-2xx response; use the `$connector` property to
     * obtain the raw response when the failure reason is needed.
     */
    public function forecastAirPollution(float $latitude, float $longitude): ?AirPollutionResponse
    {
        $dto = $this->connector
            ->send(new ForecastAirPollutionRequest($latitude, $longitude))
            ->dto();

        return $dto instanceof AirPollutionResponse ? $dto : null;
    }

    /**
     * Look up coordinates for a place-name query (direct geocoding).
     *
     * Returns an empty list on any non-2xx response or when nothing matches;
     * use the `$connector` property to inspect the raw response when needed.
     *
     * @return list<GeoLocation>
     */
    public function geocode(string $query, ?int $limit = null): array
    {
        /** @var list<GeoLocation> $dto */
        $dto = $this->connector
            ->send(new DirectGeocodingRequest($query, $limit))
            ->dto();

        return $dto;
    }

    /**
     * Look up place names for a pair of coordinates (reverse geocoding).
     *
     * Returns an empty list on any non-2xx response or when nothing matches.
     *
     * @return list<GeoLocation>
     */
    public function reverseGeocode(float $latitude, float $longitude, ?int $limit = null): array
    {
        /** @var list<GeoLocation> $dto */
        $dto = $this->connector
            ->send(new ReverseGeocodingRequest($latitude, $longitude, $limit))
            ->dto();

        return $dto;
    }

    /**
     * Look up the location for a postal code (zip geocoding).
     *
     * Returns null on any non-2xx response; use the `$connector` property to
     * obtain the raw response when the failure reason is needed.
     */
    public function geocodeZip(string $zip): ?ZipLocation
    {
        $dto = $this->connector
            ->send(new ZipGeocodingRequest($zip))
            ->dto();

        return $dto instanceof ZipLocation ? $dto : null;
    }
}
