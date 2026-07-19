<?php

declare(strict_types=1);

namespace OpenWeatherMap\Data;

/**
 * A single location result from the Geocoding API's direct and reverse endpoints.
 *
 * @see https://openweathermap.org/api/geocoding-api
 */
final readonly class GeoLocation
{
    /**
     * @param string                $name        Location name.
     * @param array<string, string> $localNames  Localized names keyed by language code (e.g. "en", "fr").
     * @param float                 $latitude    Latitude of the location.
     * @param float                 $longitude   Longitude of the location.
     * @param string                $country     Country code (ISO 3166, e.g. "GB").
     * @param string|null           $state       State/region where applicable, otherwise null.
     */
    public function __construct(
        public string $name,
        public array $localNames,
        public float $latitude,
        public float $longitude,
        public string $country,
        public ?string $state = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $localNames = [];

        if (isset($data['local_names'])) {
            /** @var array<string, mixed> $rawLocalNames */
            $rawLocalNames = $data['local_names'];

            // `local_names` is a flat map of language code → name, but also
            // carries string extras like `ascii`/`feature_name`. Keep only the
            // string values so a future nested shape can't coerce to "Array".
            foreach ($rawLocalNames as $code => $value) {
                if (is_string($value)) {
                    $localNames[(string) $code] = $value;
                }
            }
        }

        return new self(
            name: (string) $data['name'],
            localNames: $localNames,
            latitude: (float) $data['lat'],
            longitude: (float) $data['lon'],
            country: (string) $data['country'],
            state: isset($data['state']) ? (string) $data['state'] : null,
        );
    }
}
