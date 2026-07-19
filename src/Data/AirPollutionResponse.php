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
        /** @var list<array<string, mixed>> $list */
        $list = $data['list'];

        return new self(
            coordinates: self::coordinates($data),
            list: array_map(AirPollutionItem::fromArray(...), $list),
        );
    }

    /**
     * Read the `coord` block into a {@see Coordinates}.
     *
     * The live API returns the same `{lon, lat}` object as the weather endpoints,
     * but the published docs render `coord` as a positional `[lat, lon]` array.
     * Accept both so a doc/live mismatch can never silently zero the coordinates.
     *
     * @param array<string, mixed> $data
     */
    private static function coordinates(array $data): Coordinates
    {
        $coord = $data['coord'];

        if (is_array($coord) && array_is_list($coord)) {
            return new Coordinates(
                latitude: (float) ($coord[0] ?? 0),
                longitude: (float) ($coord[1] ?? 0),
            );
        }

        /** @var array<string, mixed> $coord */
        return Coordinates::fromArray($coord);
    }
}
