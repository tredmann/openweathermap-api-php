<?php

declare(strict_types=1);

namespace OpenWeatherMap\Data;

final readonly class Coordinates
{
    public function __construct(
        public float $lat,
        public float $lon,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            lat: (float) $data['lat'],
            lon: (float) $data['lon'],
        );
    }
}
