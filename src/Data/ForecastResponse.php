<?php

declare(strict_types=1);

namespace OpenWeatherMap\Data;

final readonly class ForecastResponse
{
    /**
     * @param list<ForecastItem> $list
     */
    public function __construct(
        public string $cod,
        public float $message,
        public int $cnt,
        public array $list,
        public City $city,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        /** @var array<int, array<string, mixed>> $listData */
        $listData = $data['list'];

        /** @var array<string, mixed> $city */
        $city = $data['city'];

        return new self(
            cod: (string) $data['cod'],
            message: (float) $data['message'],
            cnt: (int) $data['cnt'],
            list: array_map(
                static fn (array $item): ForecastItem => ForecastItem::fromArray($item),
                $listData,
            ),
            city: City::fromArray($city),
        );
    }
}
