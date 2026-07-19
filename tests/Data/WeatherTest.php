<?php

declare(strict_types=1);

use OpenWeatherMap\Data\Weather;

it('hydrates weather', function () {
    $w = Weather::fromArray([
        'id' => 800,
        'main' => 'Clear',
        'description' => 'clear sky',
        'icon' => '01d',
    ]);

    expect($w->id)->toBe(800)
        ->and($w->main)->toBe('Clear')
        ->and($w->description)->toBe('clear sky')
        ->and($w->icon)->toBe('01d');
});
