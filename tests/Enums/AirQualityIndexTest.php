<?php

declare(strict_types=1);

use OpenWeatherMap\Enums\AirQualityIndex;

it('maps the 1-5 air quality index to qualitative cases', function () {
    expect(AirQualityIndex::Good->value)->toBe(1)
        ->and(AirQualityIndex::Fair->value)->toBe(2)
        ->and(AirQualityIndex::Moderate->value)->toBe(3)
        ->and(AirQualityIndex::Poor->value)->toBe(4)
        ->and(AirQualityIndex::VeryPoor->value)->toBe(5)
        ->and(AirQualityIndex::from(1))->toBe(AirQualityIndex::Good)
        ->and(AirQualityIndex::from(5))->toBe(AirQualityIndex::VeryPoor);
});

it('throws on an index outside the documented 1-5 range', function () {
    expect(fn () => AirQualityIndex::from(0))->toThrow(ValueError::class);
});
