<?php

declare(strict_types=1);

namespace OpenWeatherMap\Data;

use DateTimeImmutable;
use DateTimeZone;

final readonly class ForecastItem
{
    /**
     * @param list<Weather> $weather
     */
    public function __construct(
        public DateTimeImmutable $dt,
        public MainWeather $main,
        public array $weather,
        public Clouds $clouds,
        public Wind $wind,
        public float $pop,
        public Sys $sys,
        public string $dtTxt,
        public ?int $visibility = null,
        public ?Rain $rain = null,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        /** @var array<int, array<string, mixed>> $weatherData */
        $weatherData = $data['weather'];

        /** @var array<string, mixed> $main */
        $main = $data['main'];
        /** @var array<string, mixed> $clouds */
        $clouds = $data['clouds'];
        /** @var array<string, mixed> $wind */
        $wind = $data['wind'];
        /** @var array<string, mixed> $sys */
        $sys = $data['sys'];

        return new self(
            dt: (new DateTimeImmutable('@' . (int) $data['dt']))->setTimezone(new DateTimeZone('UTC')),
            main: MainWeather::fromArray($main),
            weather: array_map(
                static fn (array $w): Weather => Weather::fromArray($w),
                $weatherData,
            ),
            clouds: Clouds::fromArray($clouds),
            wind: Wind::fromArray($wind),
            pop: (float) $data['pop'],
            sys: Sys::fromArray($sys),
            dtTxt: (string) $data['dt_txt'],
            visibility: isset($data['visibility']) ? (int) $data['visibility'] : null,
            rain: self::rain($data),
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function rain(array $data): ?Rain
    {
        if (! isset($data['rain'])) {
            return null;
        }

        /** @var array<string, mixed> $rain */
        $rain = $data['rain'];

        return Rain::fromArray($rain);
    }
}
