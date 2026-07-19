<?php

declare(strict_types=1);

use OpenWeatherMap\Http\Requests\ReverseGeocodingRequest;

it('sends only the coordinates when no limit is given', function () {
    $request = new ReverseGeocodingRequest(51.5098, -0.1180);

    expect($request->resolveEndpoint())->toBe('/geo/1.0/reverse')
        ->and($request->query()->all())->toBe([
            'lat' => 51.5098,
            'lon' => -0.1180,
        ]);
});

it('adds limit to the query when provided', function () {
    $request = new ReverseGeocodingRequest(51.5098, -0.1180, 5);

    expect($request->query()->all())->toBe([
        'lat' => 51.5098,
        'lon' => -0.1180,
        'limit' => 5,
    ]);
});
