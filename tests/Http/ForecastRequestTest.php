<?php

declare(strict_types=1);

use OpenWeatherMap\Enums\Language;
use OpenWeatherMap\Enums\Units;
use OpenWeatherMap\Http\Requests\ForecastRequest;

it('sends only the required coordinates when no options are given', function () {
    $request = new ForecastRequest(52.4124, 13.2731);

    expect($request->resolveEndpoint())->toBe('/data/2.5/forecast')
        ->and($request->query()->all())->toBe([
            'lat' => 52.4124,
            'lon' => 13.2731,
        ]);
});

it('adds units, lang and cnt to the query when provided', function () {
    $request = new ForecastRequest(52.4124, 13.2731, Units::Metric, Language::German, 8);

    expect($request->query()->all())->toBe([
        'lat' => 52.4124,
        'lon' => 13.2731,
        'units' => 'metric',
        'lang' => 'de',
        'cnt' => 8,
    ]);
});
