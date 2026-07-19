<?php

declare(strict_types=1);

namespace OpenWeatherMap\Data;

/**
 * Rain volume for a forecast entry.
 *
 * @see https://openweathermap.org/api/forecast5?collection=current_forecast
 */
final readonly class Rain
{
    /**
     * @param float $threeHour  Rain volume for the last 3 hours, in millimetres.
     */
    public function __construct(
        public float $threeHour,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            threeHour: (float) $data['3h'],
        );
    }
}
