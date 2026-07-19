<?php

declare(strict_types=1);

use OpenWeatherMap\Data\Snow;
use OpenWeatherMap\Enums\AccumulationPeriod;

it('hydrates snow from the 1h key', function () {
    $snow = Snow::fromArray(['1h' => 0.21]);

    expect($snow->accumulationPeriod)->toBe(AccumulationPeriod::OneHour)
        ->and($snow->volume)->toBe(0.21);
});

it('hydrates snow from the 3h key', function () {
    $snow = Snow::fromArray(['3h' => 0.9]);

    expect($snow->accumulationPeriod)->toBe(AccumulationPeriod::ThreeHour)
        ->and($snow->volume)->toBe(0.9);
});
