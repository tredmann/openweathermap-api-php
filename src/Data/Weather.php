<?php

declare(strict_types=1);

namespace OpenWeatherMap\Data;

final readonly class Weather
{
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
