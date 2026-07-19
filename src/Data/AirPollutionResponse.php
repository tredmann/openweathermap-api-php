<?php

declare(strict_types=1);

namespace OpenWeatherMap\Data;

/**
 * The envelope returned by both air-pollution endpoints (`/data/2.5/air_pollution`
 * and `/data/2.5/air_pollution/forecast`): the queried coordinates and a list of
 * readings. The current endpoint returns one entry; the forecast endpoint returns
 * many (hourly).
 *
 * @see https://openweathermap.org/api/air-pollution
 */
final readonly class AirPollutionResponse
{
    /**
     * @param Coordinates            $coordinates  Geographic coordinates of the location.
     * @param list<AirPollutionItem> $list         Air-pollution readings.
     */
    public function __construct(
        public Coordinates $coordinates,
        public array $list,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        /** @var array<string, mixed> $coord */
        $coord = $data['coord'];
        /** @var list<array<string, mixed>> $list */
        $list = $data['list'];

        return new self(
            coordinates: Coordinates::fromArray($coord),
            list: array_map(AirPollutionItem::fromArray(...), $list),
        );
    }
}
