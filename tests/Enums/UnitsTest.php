<?php

declare(strict_types=1);

use OpenWeatherMap\Enums\Units;

it('maps unit systems to their query values', function () {
    expect(Units::Standard->value)->toBe('standard')
        ->and(Units::Metric->value)->toBe('metric')
        ->and(Units::Imperial->value)->toBe('imperial')
        ->and(Units::from('metric'))->toBe(Units::Metric);
});
