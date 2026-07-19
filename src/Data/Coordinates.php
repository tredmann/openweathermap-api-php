<?php

declare(strict_types=1);

namespace OpenWeatherMap\Data;

/**
 * Geographic coordinates of the forecast location.
 *
 * @see https://openweathermap.org/api/forecast5?collection=current_forecast
 */
final readonly class Coordinates
{
    /**
     * @param float $latitude   Latitude in decimal degrees.
     * @param float $longitude  Longitude in decimal degrees.
     */
    public function __construct(
        public float $latitude,
        public float $longitude,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            latitude: (float) $data['lat'],
            longitude: (float) $data['lon'],
        );
    }
}
