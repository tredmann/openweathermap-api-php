<?php

declare(strict_types=1);

namespace OpenWeatherMap\Data;

use OpenWeatherMap\Enums\PartOfDay;

final readonly class Sys
{
    public function __construct(
        public PartOfDay $pod,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            pod: PartOfDay::from((string) $data['pod']),
        );
    }
}
