<?php

declare(strict_types=1);

namespace OpenWeatherMap\Data;

use DateTimeImmutable;
use DateTimeZone;

final readonly class City
{
    public function __construct(
        public int $id,
        public string $name,
        public Coordinates $coord,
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
            coord: Coordinates::fromArray($coord),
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
