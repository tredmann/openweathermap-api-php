<?php

declare(strict_types=1);

use OpenWeatherMap\Http\Requests\ForecastAirPollutionRequest;

it('targets the forecast air-pollution endpoint with only coordinates', function () {
    $request = new ForecastAirPollutionRequest(52.4124, 13.2731);

    expect($request->resolveEndpoint())->toBe('/data/2.5/air_pollution/forecast')
        ->and($request->query()->all())->toBe([
            'lat' => 52.4124,
            'lon' => 13.2731,
        ]);
});
