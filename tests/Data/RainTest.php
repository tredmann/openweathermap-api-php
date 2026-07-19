<?php

declare(strict_types=1);

use OpenWeatherMap\Data\Rain;
use OpenWeatherMap\Enums\AccumulationPeriod;

it('hydrates rain from the 3h key', function () {
    $rain = Rain::fromArray(['3h' => 0.48]);

    expect($rain->accumulationPeriod)->toBe(AccumulationPeriod::ThreeHour)
        ->and($rain->volume)->toBe(0.48);
});

it('hydrates rain from the 1h key', function () {
    $rain = Rain::fromArray(['1h' => 3.16]);

    expect($rain->accumulationPeriod)->toBe(AccumulationPeriod::OneHour)
        ->and($rain->volume)->toBe(3.16);
});
