<?php

declare(strict_types=1);

namespace OpenWeatherMap\Data;

/**
 * The full response of the 5-day / 3-hour forecast endpoint.
 *
 * @see https://openweathermap.org/api/forecast5?collection=current_forecast
 */
final readonly class ForecastResponse
{
    /**
     * @param string             $statusCode  Internal response status code (e.g. "200").
     * @param float              $message     Internal parameter used by OpenWeatherMap.
     * @param int                $count       Number of forecast entries returned.
     * @param list<ForecastItem> $list        The forecast entries (3-hour time slots).
     * @param City               $city        The city the forecast was requested for.
     */
    public function __construct(
        public string $statusCode,
        public float $message,
        public int $count,
        public array $list,
        public City $city,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        /** @var list<array<string, mixed>> $listData */
        $listData = $data['list'];

        /** @var array<string, mixed> $city */
        $city = $data['city'];

        return new self(
            statusCode: (string) $data['cod'],
            message: (float) $data['message'],
            count: (int) $data['cnt'],
            list: array_map(
                ForecastItem::fromArray(...),
                $listData,
            ),
            city: City::fromArray($city),
        );
    }
}
