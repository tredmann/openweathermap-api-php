<?php

declare(strict_types=1);

use OpenWeatherMap\Data\Rain;

it('hydrates rain from the 3h key', function () {
    expect(Rain::fromArray(['3h' => 0.48])->threeHour)->toBe(0.48);
});
