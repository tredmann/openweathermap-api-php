<?php

declare(strict_types=1);

use OpenWeatherMap\Http\Requests\DirectGeocodingRequest;

it('sends only the query when no limit is given', function () {
    $request = new DirectGeocodingRequest('London,GB');

    expect($request->resolveEndpoint())->toBe('/geo/1.0/direct')
        ->and($request->query()->all())->toBe([
            'q' => 'London,GB',
        ]);
});

it('adds limit to the query when provided', function () {
    $request = new DirectGeocodingRequest('London,GB', 5);

    expect($request->query()->all())->toBe([
        'q' => 'London,GB',
        'limit' => 5,
    ]);
});
