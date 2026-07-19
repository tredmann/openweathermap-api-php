<?php

declare(strict_types=1);

use OpenWeatherMap\Data\City;
use OpenWeatherMap\Data\Coordinates;

it('hydrates the city with coordinates and UTC timestamps', function () {
    $city = City::fromArray([
        'id' => 2823567,
        'name' => 'Teltow',
        'coord' => ['lat' => 52.4124, 'lon' => 13.2552],
        'country' => 'DE',
        'population' => 19530,
        'timezone' => 7200,
        'sunrise' => 1784343974,
        'sunset' => 1784402384,
    ]);

    expect($city->id)->toBe(2823567)
        ->and($city->name)->toBe('Teltow')
        ->and($city->coordinates)->toBeInstanceOf(Coordinates::class)
        ->and($city->coordinates->latitude)->toBe(52.4124)
        ->and($city->country)->toBe('DE')
        ->and($city->population)->toBe(19530)
        ->and($city->timezone)->toBe(7200)
        ->and($city->sunrise)->toBeInstanceOf(DateTimeImmutable::class)
        ->and($city->sunrise->getTimestamp())->toBe(1784343974)
        ->and($city->sunrise->getTimezone()->getName())->toBe('UTC')
        ->and($city->sunset->getTimestamp())->toBe(1784402384);
});
