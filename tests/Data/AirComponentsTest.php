<?php

declare(strict_types=1);

use OpenWeatherMap\Data\AirComponents;

/**
 * @return array<string, mixed>
 */
function sampleComponents(): array
{
    return [
        'co' => 201.94,
        'no' => 0.01,
        'no2' => 0.77,
        'o3' => 68.66,
        'so2' => 0.64,
        'pm2_5' => 0.5,
        'pm10' => 0.54,
        'nh3' => 0.12,
    ];
}

it('hydrates all eight pollutant concentrations with full-English names', function () {
    $components = AirComponents::fromArray(sampleComponents());

    expect($components->carbonMonoxide)->toBe(201.94)
        ->and($components->nitrogenMonoxide)->toBe(0.01)
        ->and($components->nitrogenDioxide)->toBe(0.77)
        ->and($components->ozone)->toBe(68.66)
        ->and($components->sulphurDioxide)->toBe(0.64)
        ->and($components->fineParticulateMatter)->toBe(0.5)
        ->and($components->coarseParticulateMatter)->toBe(0.54)
        ->and($components->ammonia)->toBe(0.12);
});
