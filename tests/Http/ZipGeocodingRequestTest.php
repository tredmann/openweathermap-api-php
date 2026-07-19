<?php

declare(strict_types=1);

use OpenWeatherMap\Http\Requests\ZipGeocodingRequest;

it('sends the zip query', function () {
    $request = new ZipGeocodingRequest('90210,US');

    expect($request->resolveEndpoint())->toBe('/geo/1.0/zip')
        ->and($request->query()->all())->toBe([
            'zip' => '90210,US',
        ]);
});
