<?php

declare(strict_types=1);

use OpenWeatherMap\Data\ZipLocation;

it('hydrates a zip location', function () {
    $location = ZipLocation::fromArray([
        'zip' => '90210',
        'name' => 'Beverly Hills',
        'lat' => 34.0901,
        'lon' => -118.4065,
        'country' => 'US',
    ]);

    expect($location->zip)->toBe('90210')
        ->and($location->name)->toBe('Beverly Hills')
        ->and($location->latitude)->toBe(34.0901)
        ->and($location->longitude)->toBe(-118.4065)
        ->and($location->country)->toBe('US');
});
