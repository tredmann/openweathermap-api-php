<?php

declare(strict_types=1);

namespace OpenWeatherMap\Data;

/**
 * A weather condition (group, description and icon) for a forecast entry.
 *
 * @see https://openweathermap.org/api/forecast5?collection=current_forecast
 * @see https://openweathermap.org/weather-conditions
 */
final readonly class Weather
{
    /**
     * @param int    $id           Weather condition id (see the weather-conditions reference).
     * @param string $main         Group of weather parameters (e.g. "Rain", "Clouds", "Clear").
     * @param string $description  Human-readable condition within the group (e.g. "light rain").
     * @param string $icon         Weather icon id (e.g. "10d"); build the URL from this id.
     */
    public function __construct(
        public int $id,
        public string $main,
        public string $description,
        public string $icon,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (int) $data['id'],
            main: (string) $data['main'],
            description: (string) $data['description'],
            icon: (string) $data['icon'],
        );
    }
}
