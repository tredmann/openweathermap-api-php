<?php

declare(strict_types=1);

namespace OpenWeatherMap\Data;

final readonly class Rain
{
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
