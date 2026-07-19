<?php

declare(strict_types=1);

namespace OpenWeatherMap\Data;

final readonly class Clouds
{
    public function __construct(
        public int $all,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            all: (int) $data['all'],
        );
    }
}
