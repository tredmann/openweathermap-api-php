<?php

declare(strict_types=1);

use OpenWeatherMap\Enums\Language;
use OpenWeatherMap\Enums\Units;
use OpenWeatherMap\Http\Requests\CurrentWeatherRequest;

it('sends only the required coordinates when no options are given', function () {
    $request = new CurrentWeatherRequest(52.4124, 13.2731);

    expect($request->resolveEndpoint())->toBe('/data/2.5/weather')
        ->and($request->query()->all())->toBe([
            'lat' => 52.4124,
            'lon' => 13.2731,
        ]);
});

it('adds units and lang to the query when provided', function () {
    $request = new CurrentWeatherRequest(52.4124, 13.2731, Units::Metric, Language::German);

    expect($request->query()->all())->toBe([
        'lat' => 52.4124,
        'lon' => 13.2731,
        'units' => 'metric',
        'lang' => 'de',
    ]);
});
