<?php

declare(strict_types=1);

use OpenWeatherMap\Data\City;
use OpenWeatherMap\Data\ForecastItem;
use OpenWeatherMap\Data\ForecastResponse;
use OpenWeatherMap\Enums\PartOfDay;

it('hydrates the full forecast response from the fixture', function () {
    $response = ForecastResponse::fromArray(loadFixture('forecast.json'));

    expect($response->statusCode)->toBe('200')
        ->and($response->message)->toBe(0.0)
        ->and($response->count)->toBe(40)
        ->and($response->list)->toHaveCount(40)
        ->and($response->list[0])->toBeInstanceOf(ForecastItem::class)
        ->and($response->city)->toBeInstanceOf(City::class)
        ->and($response->city->name)->toBe('Teltow')
        ->and($response->city->coordinates->latitude)->toBe(52.4124);
});

it('preserves nullable rain across items', function () {
    $response = ForecastResponse::fromArray(loadFixture('forecast.json'));

    // Item 0 is clear sky — no rain.
    expect($response->list[0]->rain)->toBeNull();

    // Item 9 is the first "light rain" entry with 3h = 0.48.
    expect($response->list[9]->rain)->not->toBeNull()
        ->and($response->list[9]->rain?->threeHour)->toBe(0.48);
});

it('enriches part-of-day and timestamps from the fixture', function () {
    $response = ForecastResponse::fromArray(loadFixture('forecast.json'));

    expect($response->list[0]->sys->partOfDay)->toBe(PartOfDay::Day)
        ->and($response->list[2]->sys->partOfDay)->toBe(PartOfDay::Night)
        ->and($response->list[0]->dateTime->getTimestamp())->toBe(1784386800);
});
