<?php

declare(strict_types=1);

namespace OpenWeatherMap\Data;

use OpenWeatherMap\Enums\AccumulationPeriod;

/**
 * Precipitation (rain) volume over a fixed accumulation window.
 *
 * The single block key (`1h` or `3h`) becomes the {@see AccumulationPeriod};
 * the value under it becomes the volume in millimetres. The block is assumed to
 * carry exactly one key; if the API ever reports both `1h` and `3h`, only the
 * first is captured.
 *
 * @see https://openweathermap.org/api/forecast5?collection=current_forecast
 */
final readonly class Rain
{
    /**
     * @param AccumulationPeriod $accumulationPeriod  The window the volume is measured over (1h or 3h).
     * @param float              $volume              Rain volume over the window, in millimetres.
     */
    public function __construct(
        public AccumulationPeriod $accumulationPeriod,
        public float $volume,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $key = (string) array_key_first($data);

        return new self(
            accumulationPeriod: AccumulationPeriod::from($key),
            volume: (float) $data[$key],
        );
    }
}
