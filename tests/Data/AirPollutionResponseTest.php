<?php

declare(strict_types=1);

use OpenWeatherMap\Data\AirPollutionItem;
use OpenWeatherMap\Data\AirPollutionResponse;
use OpenWeatherMap\Enums\AirQualityIndex;

it('hydrates the full air-pollution envelope from a fixture', function () {
    $response = AirPollutionResponse::fromArray(loadFixture('air-pollution.json'));

    expect($response->coordinates->latitude)->toBe(52.4124)
        ->and($response->coordinates->longitude)->toBe(13.2731)
        ->and($response->list)->toHaveCount(1)
        ->and($response->list[0])->toBeInstanceOf(AirPollutionItem::class)
        ->and($response->list[0]->airQualityIndex)->toBe(AirQualityIndex::Fair)
        ->and($response->list[0]->components->ozone)->toBe(68.66);
});

it('hydrates every entry of a multi-item forecast envelope', function () {
    $response = AirPollutionResponse::fromArray(loadFixture('air-pollution-forecast.json'));

    expect($response->list)->toHaveCount(2)
        ->and($response->list[1]->airQualityIndex)->toBe(AirQualityIndex::Moderate)
        ->and($response->list[1]->dateTime->getTimestamp())->toBe(1605186000);
});

it('also reads coord when the API renders it as a positional [lat, lon] array', function () {
    $data = loadFixture('air-pollution.json');
    $data['coord'] = [52.4124, 13.2731];

    $response = AirPollutionResponse::fromArray($data);

    expect($response->coordinates->latitude)->toBe(52.4124)
        ->and($response->coordinates->longitude)->toBe(13.2731)
        ->and($response->list)->toHaveCount(1);
});
