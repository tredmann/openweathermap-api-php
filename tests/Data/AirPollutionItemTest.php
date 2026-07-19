<?php

declare(strict_types=1);

use OpenWeatherMap\Data\AirComponents;
use OpenWeatherMap\Data\AirPollutionItem;
use OpenWeatherMap\Enums\AirQualityIndex;

/**
 * @return array<string, mixed>
 */
function sampleAirPollutionItem(): array
{
    return [
        'main' => ['aqi' => 2],
        'components' => [
            'co' => 201.94,
            'no' => 0.01,
            'no2' => 0.77,
            'o3' => 68.66,
            'so2' => 0.64,
            'pm2_5' => 0.5,
            'pm10' => 0.54,
            'nh3' => 0.12,
        ],
        'dt' => 1605182400,
    ];
}

it('hydrates an air-pollution reading, enriching aqi and the timestamp', function () {
    $item = AirPollutionItem::fromArray(sampleAirPollutionItem());

    expect($item->airQualityIndex)->toBe(AirQualityIndex::Fair)
        ->and($item->components)->toBeInstanceOf(AirComponents::class)
        ->and($item->components->carbonMonoxide)->toBe(201.94)
        ->and($item->dateTime)->toBeInstanceOf(DateTimeImmutable::class)
        ->and($item->dateTime->getTimestamp())->toBe(1605182400)
        ->and($item->dateTime->getTimezone()->getName())->toBe('UTC');
});
