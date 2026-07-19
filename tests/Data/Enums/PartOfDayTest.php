<?php

declare(strict_types=1);

use OpenWeatherMap\Enums\PartOfDay;

it('maps pod codes to cases', function () {
    expect(PartOfDay::from('d'))->toBe(PartOfDay::Day)
        ->and(PartOfDay::from('n'))->toBe(PartOfDay::Night)
        ->and(PartOfDay::Day->value)->toBe('d')
        ->and(PartOfDay::Night->value)->toBe('n');
});
