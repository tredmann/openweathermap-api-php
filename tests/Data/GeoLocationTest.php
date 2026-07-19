<?php

declare(strict_types=1);

use OpenWeatherMap\Data\GeoLocation;

it('hydrates a location with local names and a state', function () {
    $location = GeoLocation::fromArray([
        'name' => 'London',
        'local_names' => ['en' => 'London', 'fr' => 'Londres'],
        'lat' => 51.5085,
        'lon' => -0.1257,
        'country' => 'GB',
        'state' => 'England',
    ]);

    expect($location->name)->toBe('London')
        ->and($location->localNames)->toBe(['en' => 'London', 'fr' => 'Londres'])
        ->and($location->latitude)->toBe(51.5085)
        ->and($location->longitude)->toBe(-0.1257)
        ->and($location->country)->toBe('GB')
        ->and($location->state)->toBe('England');
});

it('defaults local names to an empty array and state to null when absent', function () {
    $location = GeoLocation::fromArray([
        'name' => 'Somewhere',
        'lat' => 10.0,
        'lon' => 20.0,
        'country' => 'XX',
    ]);

    expect($location->localNames)->toBe([])
        ->and($location->state)->toBeNull();
});
