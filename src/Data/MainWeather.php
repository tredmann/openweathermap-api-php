<?php

declare(strict_types=1);

namespace OpenWeatherMap\Data;

/**
 * Main weather measurements (temperature, pressure and humidity) for a forecast entry.
 *
 * Temperature units follow the request's `units` parameter
 * (default Kelvin, metric = Celsius, imperial = Fahrenheit).
 *
 * @see https://openweathermap.org/api/forecast5?collection=current_forecast
 */
final readonly class MainWeather
{
    /**
     * @param float      $temperature     Temperature.
     * @param float      $feelsLike       Human-perceived temperature.
     * @param float      $temperatureMin  Minimum temperature at the moment of calculation.
     * @param float      $temperatureMax  Maximum temperature at the moment of calculation.
     * @param int        $pressure        Atmospheric pressure at sea level, in hPa.
     * @param int        $humidity        Relative humidity as a percentage (0-100).
     * @param int|null   $seaLevel        Atmospheric pressure at sea level, in hPa, when reported.
     * @param int|null   $groundLevel     Atmospheric pressure at ground level, in hPa, when reported.
     * @param float|null $temperatureKf   Internal parameter used by OpenWeatherMap.
     * @param float|null $dewPoint        Dew point temperature, when reported.
     */
    public function __construct(
        public float $temperature,
        public float $feelsLike,
        public float $temperatureMin,
        public float $temperatureMax,
        public int $pressure,
        public int $humidity,
        public ?int $seaLevel = null,
        public ?int $groundLevel = null,
        public ?float $temperatureKf = null,
        public ?float $dewPoint = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            temperature: (float) $data['temp'],
            feelsLike: (float) $data['feels_like'],
            temperatureMin: (float) $data['temp_min'],
            temperatureMax: (float) $data['temp_max'],
            pressure: (int) $data['pressure'],
            humidity: (int) $data['humidity'],
            seaLevel: isset($data['sea_level']) ? (int) $data['sea_level'] : null,
            groundLevel: isset($data['grnd_level']) ? (int) $data['grnd_level'] : null,
            temperatureKf: isset($data['temp_kf']) ? (float) $data['temp_kf'] : null,
            dewPoint: isset($data['dew_point']) ? (float) $data['dew_point'] : null,
        );
    }
}
