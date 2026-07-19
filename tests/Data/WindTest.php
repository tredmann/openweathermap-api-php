<?php

declare(strict_types=1);

use OpenWeatherMap\Data\Wind;

it('hydrates wind with gust', function () {
    $w = Wind::fromArray(['speed' => 6.37, 'deg' => 278, 'gust' => 7.24]);

    expect($w->speed)->toBe(6.37)
        ->and($w->degrees)->toBe(278)
        ->and($w->gust)->toBe(7.24);
});

it('hydrates wind without gust', function () {
    $w = Wind::fromArray(['speed' => 6.37, 'deg' => 278]);

    expect($w->gust)->toBeNull();
});
