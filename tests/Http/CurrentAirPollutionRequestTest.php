<?php

declare(strict_types=1);

use OpenWeatherMap\Http\Requests\CurrentAirPollutionRequest;

it('targets the current air-pollution endpoint with only coordinates', function () {
    $request = new CurrentAirPollutionRequest(52.4124, 13.2731);

    expect($request->resolveEndpoint())->toBe('/data/2.5/air_pollution')
        ->and($request->query()->all())->toBe([
            'lat' => 52.4124,
            'lon' => 13.2731,
        ]);
});
