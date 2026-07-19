<?php

declare(strict_types=1);

namespace OpenWeatherMap\Data;

final readonly class MainWeather
{
    public function __construct(
        public float $temp,
        public float $feelsLike,
        public float $tempMin,
        public float $tempMax,
        public int $pressure,
        public int $humidity,
        public ?int $seaLevel = null,
        public ?int $grndLevel = null,
        public ?float $tempKf = null,
        public ?float $dewPoint = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            temp: (float) $data['temp'],
            feelsLike: (float) $data['feels_like'],
            tempMin: (float) $data['temp_min'],
            tempMax: (float) $data['temp_max'],
            pressure: (int) $data['pressure'],
            humidity: (int) $data['humidity'],
            seaLevel: isset($data['sea_level']) ? (int) $data['sea_level'] : null,
            grndLevel: isset($data['grnd_level']) ? (int) $data['grnd_level'] : null,
            tempKf: isset($data['temp_kf']) ? (float) $data['temp_kf'] : null,
            dewPoint: isset($data['dew_point']) ? (float) $data['dew_point'] : null,
        );
    }
}
