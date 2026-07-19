<?php

declare(strict_types=1);

use OpenWeatherMap\Data\Clouds;

it('hydrates clouds', function () {
    expect(Clouds::fromArray(['all' => 10])->all)->toBe(10);
});
