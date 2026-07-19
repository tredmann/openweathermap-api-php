<?php

declare(strict_types=1);

use OpenWeatherMap\Data\Coordinates;

it('hydrates coordinates', function () {
    $c = Coordinates::fromArray(['lat' => 52.4124, 'lon' => 13.2552]);

    expect($c->latitude)->toBe(52.4124)
        ->and($c->longitude)->toBe(13.2552);
});
