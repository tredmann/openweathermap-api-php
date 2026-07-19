<?php

declare(strict_types=1);

namespace OpenWeatherMap\Data;

/**
 * A single location result from the Geocoding API's zip/postal-code endpoint.
 *
 * @see https://openweathermap.org/api/geocoding-api
 */
final readonly class ZipLocation
{
    /**
     * @param string $zip       The postal code that was queried.
     * @param string $name      Location name.
     * @param float  $latitude  Latitude of the postal-code centroid.
     * @param float  $longitude Longitude of the postal-code centroid.
     * @param string $country   Country code (ISO 3166, e.g. "US").
     */
    public function __construct(
        public string $zip,
        public string $name,
        public float $latitude,
        public float $longitude,
        public string $country,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            zip: (string) $data['zip'],
            name: (string) $data['name'],
            latitude: (float) $data['lat'],
            longitude: (float) $data['lon'],
            country: (string) $data['country'],
        );
    }
}
