<?php

declare(strict_types=1);

namespace OpenWeatherMap\Data;

use OpenWeatherMap\Enums\PartOfDay;

/**
 * System (internal) fields for a forecast entry.
 *
 * @see https://openweathermap.org/api/forecast5?collection=current_forecast
 */
final readonly class Sys
{
    /**
     * @param PartOfDay $partOfDay  Part of the day the entry falls in (day or night).
     */
    public function __construct(
        public PartOfDay $partOfDay,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            partOfDay: PartOfDay::from((string) $data['pod']),
        );
    }
}
