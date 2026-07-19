<?php

declare(strict_types=1);

use OpenWeatherMap\Client;
use OpenWeatherMap\Data\ForecastResponse;
use OpenWeatherMap\Http\Requests\ForecastRequest;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

it('returns a hydrated ForecastResponse on success', function () {
    $client = new Client('test-key');
    $client->connector->withMockClient(new MockClient([
        ForecastRequest::class => MockResponse::make(loadFixture('forecast.json'), 200),
    ]));

    $forecast = $client->forecast(52.4124, 13.2731);

    if (! $forecast instanceof ForecastResponse) {
        throw new RuntimeException('Expected a hydrated ForecastResponse.');
    }

    expect($forecast)->toBeInstanceOf(ForecastResponse::class)
        ->and($forecast->count)->toBe(40)
        ->and($forecast->city->name)->toBe('Teltow');
});

it('returns null when the API rejects the call', function () {
    $client = new Client('bad-key');
    $client->connector->withMockClient(new MockClient([
        ForecastRequest::class => MockResponse::make(loadFixture('forecast-401.json'), 401),
    ]));

    expect($client->forecast(52.4124, 13.2731))->toBeNull();
});
