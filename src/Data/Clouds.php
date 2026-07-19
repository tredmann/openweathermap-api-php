<?php

declare(strict_types=1);

namespace OpenWeatherMap\Data;

/**
 * Cloud coverage for a forecast entry.
 *
 * @see https://openweathermap.org/api/forecast5?collection=current_forecast
 */
final readonly class Clouds
{
    /**
     * @param int $cloudiness  Cloudiness as a percentage (0-100).
     */
    public function __construct(
        public int $cloudiness,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            cloudiness: (int) $data['all'],
        );
    }
}
