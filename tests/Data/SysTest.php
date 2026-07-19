<?php

declare(strict_types=1);

use OpenWeatherMap\Data\Sys;
use OpenWeatherMap\Enums\PartOfDay;

it('hydrates sys pod into an enum', function () {
    expect(Sys::fromArray(['pod' => 'd'])->partOfDay)->toBe(PartOfDay::Day)
        ->and(Sys::fromArray(['pod' => 'n'])->partOfDay)->toBe(PartOfDay::Night);
});
