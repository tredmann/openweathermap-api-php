<?php

declare(strict_types=1);

use OpenWeatherMap\Enums\AccumulationPeriod;

it('maps rain/snow block keys to their accumulation window', function () {
    expect(AccumulationPeriod::OneHour->value)->toBe('1h')
        ->and(AccumulationPeriod::ThreeHour->value)->toBe('3h')
        ->and(AccumulationPeriod::from('1h'))->toBe(AccumulationPeriod::OneHour)
        ->and(AccumulationPeriod::from('3h'))->toBe(AccumulationPeriod::ThreeHour);
});
