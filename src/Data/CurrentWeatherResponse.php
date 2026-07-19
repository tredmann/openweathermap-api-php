<?php

declare(strict_types=1);

namespace OpenWeatherMap\Data;

use DateTimeImmutable;
use DateTimeZone;

/**
 * The full response of the current-weather endpoint (`/data/2.5/weather`).
 *
 * @see https://openweathermap.org/api/current?collection=current_forecast
 */
final readonly class CurrentWeatherResponse
{
    /**
     * @param Coordinates       $coordinates  Geographic coordinates of the location.
     * @param list<Weather>     $weather      Weather condition(s) at this location.
     * @param string            $base         Internal parameter used by OpenWeatherMap (e.g. "stations").
     * @param MainWeather       $main         Temperature, pressure and humidity measurements.
     * @param Wind              $wind         Wind conditions.
     * @param Clouds            $clouds       Cloud coverage.
     * @param DateTimeImmutable $dateTime     Time of data calculation (UTC).
     * @param CurrentSys        $sys          System (internal) fields: station metadata and sunrise/sunset.
     * @param int               $timezone     Shift in seconds from UTC.
     * @param int               $id           OpenWeatherMap city id.
     * @param string            $name         City name.
     * @param string            $statusCode   Internal response status code (e.g. "200").
     * @param int|null          $visibility   Average visibility in metres (max 10000), when reported.
     * @param Rain|null         $rain         Rain volume, present only when precipitation is reported.
     * @param Snow|null         $snow         Snow volume, present only when precipitation is reported.
     */
    public function __construct(
        public Coordinates $coordinates,
        public array $weather,
        public string $base,
        public MainWeather $main,
        public Wind $wind,
        public Clouds $clouds,
        public DateTimeImmutable $dateTime,
        public CurrentSys $sys,
        public int $timezone,
        public int $id,
        public string $name,
        public string $statusCode,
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
        /** @var array<string, mixed> $coord */
        $coord = $data['coord'];
        /** @var list<array<string, mixed>> $weatherData */
        $weatherData = $data['weather'];
        /** @var array<string, mixed> $main */
        $main = $data['main'];
        /** @var array<string, mixed> $wind */
        $wind = $data['wind'];
        /** @var array<string, mixed> $clouds */
        $clouds = $data['clouds'];
        /** @var array<string, mixed> $sys */
        $sys = $data['sys'];

        return new self(
            coordinates: Coordinates::fromArray($coord),
            weather: array_map(
                Weather::fromArray(...),
                $weatherData,
            ),
            base: (string) $data['base'],
            main: MainWeather::fromArray($main),
            wind: Wind::fromArray($wind),
            clouds: Clouds::fromArray($clouds),
            dateTime: new DateTimeImmutable('@' . (int) $data['dt'])->setTimezone(new DateTimeZone('UTC')),
            sys: CurrentSys::fromArray($sys),
            timezone: (int) $data['timezone'],
            id: (int) $data['id'],
            name: (string) $data['name'],
            statusCode: (string) $data['cod'],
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
