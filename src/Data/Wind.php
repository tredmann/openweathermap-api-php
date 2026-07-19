<?php

declare(strict_types=1);

namespace OpenWeatherMap\Data;

/**
 * Wind conditions for a forecast entry.
 *
 * @see https://openweathermap.org/api/forecast5?collection=current_forecast
 */
final readonly class Wind
{
    /**
     * @param float      $speed    Wind speed (metric: m/s, imperial: mph).
     * @param int        $degrees  Wind direction in meteorological degrees (0-360).
     * @param float|null $gust     Wind gust speed, when reported (metric: m/s, imperial: mph).
     */
    public function __construct(
        public float $speed,
        public int $degrees,
        public ?float $gust = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            speed: (float) $data['speed'],
            degrees: (int) $data['deg'],
            gust: isset($data['gust']) ? (float) $data['gust'] : null,
        );
    }
}
