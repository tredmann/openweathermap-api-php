<?php

declare(strict_types=1);

use OpenWeatherMap\Data\Clouds;

it('hydrates clouds', function () {
    expect(Clouds::fromArray(['all' => 10])->cloudiness)->toBe(10);
});
