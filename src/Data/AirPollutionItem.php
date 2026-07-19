<?php

declare(strict_types=1);

namespace OpenWeatherMap\Data;

use DateTimeImmutable;
use DateTimeZone;
use OpenWeatherMap\Enums\AirQualityIndex;

/**
 * A single air-pollution reading: the air quality index, the pollutant
 * concentrations, and the time the data was measured.
 *
 * The API's single-field `main` block (`{ "aqi": N }`) is flattened directly
 * into `airQualityIndex`.
 *
 * @see https://openweathermap.org/api/air-pollution
 */
final readonly class AirPollutionItem
{
    /**
     * @param AirQualityIndex   $airQualityIndex  Air Quality Index (1 Good – 5 Very Poor).
     * @param AirComponents     $components        Pollutant concentrations (µg/m³).
     * @param DateTimeImmutable $dateTime          Time of the measurement (UTC).
     */
    public function __construct(
        public AirQualityIndex $airQualityIndex,
        public AirComponents $components,
        public DateTimeImmutable $dateTime,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        /** @var array<string, mixed> $main */
        $main = $data['main'];
        /** @var array<string, mixed> $components */
        $components = $data['components'];

        return new self(
            airQualityIndex: AirQualityIndex::from((int) $main['aqi']),
            components: AirComponents::fromArray($components),
            dateTime: new DateTimeImmutable('@' . (int) $data['dt'])->setTimezone(new DateTimeZone('UTC')),
        );
    }
}
