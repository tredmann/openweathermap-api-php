<?php

declare(strict_types=1);

namespace OpenWeatherMap\Data;

use DateTimeImmutable;
use DateTimeZone;

/**
 * The city (location) the forecast was requested for.
 *
 * @see https://openweathermap.org/api/forecast5?collection=current_forecast
 */
final readonly class City
{
    /**
     * @param int               $id           OpenWeatherMap city id.
     * @param string            $name         City name.
     * @param Coordinates       $coordinates  Geographic coordinates of the city.
     * @param string            $country      Country code (ISO 3166, e.g. "DE").
     * @param int               $population   City population.
     * @param int               $timezone     Shift in seconds from UTC.
     * @param DateTimeImmutable $sunrise      Sunrise time (UTC).
     * @param DateTimeImmutable $sunset       Sunset time (UTC).
     */
    public function __construct(
        public int $id,
        public string $name,
        public Coordinates $coordinates,
        public string $country,
        public int $population,
        public int $timezone,
        public DateTimeImmutable $sunrise,
        public DateTimeImmutable $sunset,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        /** @var array<string, mixed> $coord */
        $coord = $data['coord'];

        return new self(
            id: (int) $data['id'],
            name: (string) $data['name'],
            coordinates: Coordinates::fromArray($coord),
            country: (string) $data['country'],
            population: (int) $data['population'],
            timezone: (int) $data['timezone'],
            sunrise: self::timestamp((int) $data['sunrise']),
            sunset: self::timestamp((int) $data['sunset']),
        );
    }

    private static function timestamp(int $unix): DateTimeImmutable
    {
        return new DateTimeImmutable('@' . $unix)->setTimezone(new DateTimeZone('UTC'));
    }
}
