<?php

declare(strict_types=1);

use OpenWeatherMap\Data\Clouds;
use OpenWeatherMap\Data\ForecastItem;
use OpenWeatherMap\Data\MainWeather;
use OpenWeatherMap\Data\Rain;
use OpenWeatherMap\Data\Snow;
use OpenWeatherMap\Data\Sys;
use OpenWeatherMap\Data\Weather;
use OpenWeatherMap\Data\Wind;
use OpenWeatherMap\Enums\AccumulationPeriod;
use OpenWeatherMap\Enums\PartOfDay;

/**
 * @return array<string, mixed>
 */
function sampleItem(): array
{
    return [
        'dt' => 1784386800,
        'main' => [
            'temp' => 24.4, 'feels_like' => 24.2, 'temp_min' => 24.4,
            'temp_max' => 25.59, 'pressure' => 1010, 'sea_level' => 1010,
            'grnd_level' => 1006, 'humidity' => 50, 'temp_kf' => -1.19,
            'dew_point' => 13.31,
        ],
        'weather' => [
            ['id' => 800, 'main' => 'Clear', 'description' => 'clear sky', 'icon' => '01d'],
        ],
        'clouds' => ['all' => 10],
        'wind' => ['speed' => 6.37, 'deg' => 278, 'gust' => 7.24],
        'visibility' => 10000,
        'pop' => 0,
        'sys' => ['pod' => 'd'],
        'dt_txt' => '2026-07-18 15:00:00',
    ];
}

it('hydrates a forecast item without rain', function () {
    $item = ForecastItem::fromArray(sampleItem());

    expect($item->dateTime)->toBeInstanceOf(DateTimeImmutable::class)
        ->and($item->dateTime->getTimestamp())->toBe(1784386800)
        ->and($item->dateTime->getTimezone()->getName())->toBe('UTC')
        ->and($item->main)->toBeInstanceOf(MainWeather::class)
        ->and($item->weather)->toHaveCount(1)
        ->and($item->weather[0])->toBeInstanceOf(Weather::class)
        ->and($item->clouds)->toBeInstanceOf(Clouds::class)
        ->and($item->wind)->toBeInstanceOf(Wind::class)
        ->and($item->visibility)->toBe(10000)
        ->and($item->probabilityOfPrecipitation)->toBe(0.0)
        ->and($item->sys)->toBeInstanceOf(Sys::class)
        ->and($item->sys->partOfDay)->toBe(PartOfDay::Day)
        ->and($item->dateTimeText)->toBe('2026-07-18 15:00:00')
        ->and($item->rain)->toBeNull()
        ->and($item->snow)->toBeNull();
});

it('hydrates a forecast item with snow', function () {
    $data = sampleItem();
    $data['snow'] = ['3h' => 1.37];

    $item = ForecastItem::fromArray($data);

    expect($item->snow)->toBeInstanceOf(Snow::class)
        ->and($item->snow?->accumulationPeriod)->toBe(AccumulationPeriod::ThreeHour)
        ->and($item->snow?->volume)->toBe(1.37);
});

it('hydrates a forecast item with rain', function () {
    $data = sampleItem();
    $data['rain'] = ['3h' => 0.48];

    $item = ForecastItem::fromArray($data);

    expect($item->rain)->toBeInstanceOf(Rain::class)
        ->and($item->rain?->accumulationPeriod)->toBe(AccumulationPeriod::ThreeHour)
        ->and($item->rain?->volume)->toBe(0.48);
});

it('hydrates a forecast item with visibility absent', function () {
    $data = sampleItem();
    unset($data['visibility']);

    expect(ForecastItem::fromArray($data)->visibility)->toBeNull();
});
