<?php

declare(strict_types=1);

namespace OpenWeatherMap\Data;

use DateTimeImmutable;
use DateTimeZone;

/**
 * System (internal) fields for a current-weather response.
 *
 * Distinct from the forecast {@see Sys} (which carries only the part of day):
 * the current-weather `sys` block reports station metadata plus sunrise/sunset.
 *
 * @see https://openweathermap.org/api/current?collection=current_forecast
 */
final readonly class CurrentSys
{
    /**
     * @param int|null          $type     Internal parameter used by OpenWeatherMap, when reported.
     * @param int|null          $id       Internal station id used by OpenWeatherMap, when reported.
     * @param string|null       $country  Country code (ISO 3166, e.g. "DE"), when reported.
     * @param DateTimeImmutable $sunrise  Sunrise time (UTC).
     * @param DateTimeImmutable $sunset   Sunset time (UTC).
     */
    public function __construct(
        public ?int $type,
        public ?int $id,
        public ?string $country,
        public DateTimeImmutable $sunrise,
        public DateTimeImmutable $sunset,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            type: isset($data['type']) ? (int) $data['type'] : null,
            id: isset($data['id']) ? (int) $data['id'] : null,
            country: isset($data['country']) ? (string) $data['country'] : null,
            sunrise: self::timestamp((int) $data['sunrise']),
            sunset: self::timestamp((int) $data['sunset']),
        );
    }

    private static function timestamp(int $unix): DateTimeImmutable
    {
        return new DateTimeImmutable('@' . $unix)->setTimezone(new DateTimeZone('UTC'));
    }
}
