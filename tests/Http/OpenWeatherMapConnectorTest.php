<?php

declare(strict_types=1);

use OpenWeatherMap\Data\ForecastResponse;
use OpenWeatherMap\Http\OpenWeatherMapConnector;
use OpenWeatherMap\Http\Requests\ForecastRequest;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\PendingRequest;

it('injects the api key as the appid query parameter', function () {
    $mock = new MockClient([
        ForecastRequest::class => MockResponse::make(loadFixture('forecast.json'), 200),
    ]);

    $connector = new OpenWeatherMapConnector('test-key');
    $connector->send(new ForecastRequest(52.4124, 13.2731), $mock);

    $pendingRequest = $mock->getLastPendingRequest();

    if (! $pendingRequest instanceof PendingRequest) {
        throw new RuntimeException('Expected a pending request to have been recorded.');
    }

    // Order-insensitive: the merged query combines connector + request defaults.
    expect($pendingRequest->query()->all())
        ->toMatchArray([
            'appid' => 'test-key',
            'lat' => 52.4124,
            'lon' => 13.2731,
        ]);
});

it('hydrates a ForecastResponse from a successful response', function () {
    $mock = new MockClient([
        ForecastRequest::class => MockResponse::make(loadFixture('forecast.json'), 200),
    ]);

    $response = new OpenWeatherMapConnector('test-key')
        ->send(new ForecastRequest(52.4124, 13.2731), $mock);
    $dto = $response->dto();

    expect($dto)->toBeInstanceOf(ForecastResponse::class)
        ->and($dto->count)->toBe(40)
        ->and($dto->city->name)->toBe('Teltow');
});

it('returns a null dto and preserves the status on failure', function () {
    $mock = new MockClient([
        ForecastRequest::class => MockResponse::make(loadFixture('forecast-401.json'), 401),
    ]);

    $response = new OpenWeatherMapConnector('bad-key')
        ->send(new ForecastRequest(52.4124, 13.2731), $mock);

    expect($response->status())->toBe(401)
        ->and($response->successful())->toBeFalse()
        ->and($response->dto())->toBeNull();
});
