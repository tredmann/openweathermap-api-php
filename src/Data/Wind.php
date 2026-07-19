<?php

declare(strict_types=1);

namespace OpenWeatherMap\Data;

final readonly class Wind
{
    public function __construct(
        public float $speed,
        public int $deg,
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
            deg: (int) $data['deg'],
            gust: isset($data['gust']) ? (float) $data['gust'] : null,
        );
    }
}
