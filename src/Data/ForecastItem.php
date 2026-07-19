<?php

declare(strict_types=1);

namespace OpenWeatherMap\Data;

use DateTimeImmutable;
use DateTimeZone;

/**
 * A single forecast entry (one 3-hour time slot) from the 5-day / 3-hour forecast.
 *
 * @see https://openweathermap.org/api/forecast5?collection=current_forecast
 */
final readonly class ForecastItem
{
    /**
     * @param DateTimeImmutable $dateTime                    Forecast time (UTC).
     * @param MainWeather       $main                        Temperature, pressure and humidity measurements.
     * @param list<Weather>     $weather                     Weather condition(s) for this time slot.
     * @param Clouds            $clouds                      Cloud coverage.
     * @param Wind              $wind                        Wind conditions.
     * @param float             $probabilityOfPrecipitation  Probability of precipitation, from 0 to 1.
     * @param Sys               $sys                         System (internal) fields such as part of day.
     * @param string            $dateTimeText                Forecast time as a UTC text string ("Y-m-d H:i:s").
     * @param int|null          $visibility                  Average visibility in metres (max 10000), when reported.
     * @param Rain|null         $rain                        Rain volume, present only when rainfall is forecast.
     * @param Snow|null         $snow                        Snow volume, present only when snowfall is forecast.
     */
    public function __construct(
        public DateTimeImmutable $dateTime,
        public MainWeather $main,
        public array $weather,
        public Clouds $clouds,
        public Wind $wind,
        public float $probabilityOfPrecipitation,
        public Sys $sys,
        public string $dateTimeText,
        public ?int $visibility = null,
        public ?Rain $rain = null,
        public ?Snow $snow = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        /** @var list<array<string, mixed>> $weatherData */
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
            dateTime: new DateTimeImmutable('@' . (int) $data['dt'])->setTimezone(new DateTimeZone('UTC')),
            main: MainWeather::fromArray($main),
            weather: array_map(
                Weather::fromArray(...),
                $weatherData,
            ),
            clouds: Clouds::fromArray($clouds),
            wind: Wind::fromArray($wind),
            probabilityOfPrecipitation: (float) $data['pop'],
            sys: Sys::fromArray($sys),
            dateTimeText: (string) $data['dt_txt'],
            visibility: isset($data['visibility']) ? (int) $data['visibility'] : null,
            rain: self::rain($data),
            snow: self::snow($data),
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

    /**
     * @param array<string, mixed> $data
     */
    private static function snow(array $data): ?Snow
    {
        if (! isset($data['snow'])) {
            return null;
        }

        /** @var array<string, mixed> $snow */
        $snow = $data['snow'];

        return Snow::fromArray($snow);
    }
}
