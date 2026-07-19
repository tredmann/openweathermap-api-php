<?php

declare(strict_types=1);

use OpenWeatherMap\Data\Clouds;
use OpenWeatherMap\Data\Coordinates;
use OpenWeatherMap\Data\CurrentSys;
use OpenWeatherMap\Data\CurrentWeatherResponse;
use OpenWeatherMap\Data\MainWeather;
use OpenWeatherMap\Data\Rain;
use OpenWeatherMap\Data\Snow;
use OpenWeatherMap\Data\Weather;
use OpenWeatherMap\Data\Wind;
use OpenWeatherMap\Enums\AccumulationPeriod;

it('hydrates the full current-weather tree from the fixture', function () {
    $response = CurrentWeatherResponse::fromArray(loadFixture('current-weather.json'));

    expect($response->coordinates)->toBeInstanceOf(Coordinates::class)
        ->and($response->coordinates->latitude)->toBe(52.4124)
        ->and($response->weather)->toHaveCount(1)
        ->and($response->weather[0])->toBeInstanceOf(Weather::class)
        ->and($response->weather[0]->description)->toBe('moderate rain')
        ->and($response->base)->toBe('stations')
        ->and($response->main)->toBeInstanceOf(MainWeather::class)
        ->and($response->main->temperature)->toBe(8.35)
        ->and($response->main->seaLevel)->toBe(1011)
        ->and($response->wind)->toBeInstanceOf(Wind::class)
        ->and($response->clouds)->toBeInstanceOf(Clouds::class)
        ->and($response->clouds->cloudiness)->toBe(90)
        ->and($response->dateTime)->toBeInstanceOf(DateTimeImmutable::class)
        ->and($response->dateTime->getTimestamp())->toBe(1661870592)
        ->and($response->dateTime->getTimezone()->getName())->toBe('UTC')
        ->and($response->sys)->toBeInstanceOf(CurrentSys::class)
        ->and($response->sys->country)->toBe('DE')
        ->and($response->timezone)->toBe(7200)
        ->and($response->id)->toBe(2643743)
        ->and($response->name)->toBe('Teltow')
        ->and($response->statusCode)->toBe('200')
        ->and($response->visibility)->toBe(10000)
        ->and($response->rain)->toBeInstanceOf(Rain::class)
        ->and($response->rain?->accumulationPeriod)->toBe(AccumulationPeriod::OneHour)
        ->and($response->rain?->volume)->toBe(3.16)
        ->and($response->snow)->toBeInstanceOf(Snow::class)
        ->and($response->snow?->volume)->toBe(0.21);
});

it('leaves visibility, rain and snow null when omitted', function () {
    $data = loadFixture('current-weather.json');
    unset($data['visibility'], $data['rain'], $data['snow']);

    $response = CurrentWeatherResponse::fromArray($data);

    expect($response->visibility)->toBeNull()
        ->and($response->rain)->toBeNull()
        ->and($response->snow)->toBeNull();
});
