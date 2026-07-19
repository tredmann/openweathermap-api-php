<?php

declare(strict_types=1);

use OpenWeatherMap\Client;
use OpenWeatherMap\Data\AirPollutionItem;
use OpenWeatherMap\Data\AirPollutionResponse;
use OpenWeatherMap\Data\CurrentWeatherResponse;
use OpenWeatherMap\Data\ForecastResponse;
use OpenWeatherMap\Data\GeoLocation;
use OpenWeatherMap\Data\ZipLocation;
use OpenWeatherMap\Http\Requests\CurrentAirPollutionRequest;
use OpenWeatherMap\Http\Requests\CurrentWeatherRequest;
use OpenWeatherMap\Http\Requests\DirectGeocodingRequest;
use OpenWeatherMap\Http\Requests\ForecastAirPollutionRequest;
use OpenWeatherMap\Http\Requests\ForecastRequest;
use OpenWeatherMap\Http\Requests\ReverseGeocodingRequest;
use OpenWeatherMap\Http\Requests\ZipGeocodingRequest;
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

it('returns a list of GeoLocation on a successful direct geocode', function () {
    $client = new Client('test-key');
    $client->connector->withMockClient(new MockClient([
        DirectGeocodingRequest::class => MockResponse::make(loadFixture('geocoding-direct.json'), 200),
    ]));

    $matches = $client->geocode('London', 5);

    expect($matches)->toHaveCount(2)
        ->and($matches[0])->toBeInstanceOf(GeoLocation::class)
        ->and($matches[0]->name)->toBe('London')
        ->and($matches[0]->country)->toBe('GB')
        ->and($matches[0]->localNames)->toBe(['en' => 'London', 'fr' => 'Londres'])
        ->and($matches[0]->state)->toBe('England')
        ->and($matches[1]->state)->toBeNull();
});

it('returns an empty list when the API rejects a direct geocode', function () {
    $client = new Client('bad-key');
    $client->connector->withMockClient(new MockClient([
        DirectGeocodingRequest::class => MockResponse::make([], 401),
    ]));

    expect($client->geocode('London'))->toBe([]);
});

it('returns a list of GeoLocation on a successful reverse geocode', function () {
    $client = new Client('test-key');
    $client->connector->withMockClient(new MockClient([
        ReverseGeocodingRequest::class => MockResponse::make(loadFixture('geocoding-reverse.json'), 200),
    ]));

    $matches = $client->reverseGeocode(51.5098, -0.1180);

    expect($matches)->toHaveCount(1)
        ->and($matches[0])->toBeInstanceOf(GeoLocation::class)
        ->and($matches[0]->name)->toBe('London')
        ->and($matches[0]->latitude)->toBe(51.5098);
});

it('returns an empty list when the API rejects a reverse geocode', function () {
    $client = new Client('bad-key');
    $client->connector->withMockClient(new MockClient([
        ReverseGeocodingRequest::class => MockResponse::make([], 401),
    ]));

    expect($client->reverseGeocode(51.5098, -0.1180))->toBe([]);
});

it('returns a ZipLocation on a successful zip geocode', function () {
    $client = new Client('test-key');
    $client->connector->withMockClient(new MockClient([
        ZipGeocodingRequest::class => MockResponse::make(loadFixture('geocoding-zip.json'), 200),
    ]));

    $zip = $client->geocodeZip('90210,US');

    expect($zip)->toBeInstanceOf(ZipLocation::class)
        ->and($zip?->name)->toBe('Beverly Hills')
        ->and($zip?->country)->toBe('US');
});

it('returns null when the API rejects a zip geocode', function () {
    $client = new Client('bad-key');
    $client->connector->withMockClient(new MockClient([
        ZipGeocodingRequest::class => MockResponse::make([], 404),
    ]));

    expect($client->geocodeZip('00000,XX'))->toBeNull();
});

it('returns a hydrated CurrentWeatherResponse on success', function () {
    $client = new Client('test-key');
    $client->connector->withMockClient(new MockClient([
        CurrentWeatherRequest::class => MockResponse::make(loadFixture('current-weather.json'), 200),
    ]));

    $weather = $client->currentWeather(52.4124, 13.2731);

    if (! $weather instanceof CurrentWeatherResponse) {
        throw new RuntimeException('Expected a hydrated CurrentWeatherResponse.');
    }

    expect($weather)->toBeInstanceOf(CurrentWeatherResponse::class)
        ->and($weather->name)->toBe('Teltow')
        ->and($weather->main->temperature)->toBe(8.35);
});

it('returns null when the API rejects a current-weather call', function () {
    $client = new Client('bad-key');
    $client->connector->withMockClient(new MockClient([
        CurrentWeatherRequest::class => MockResponse::make(loadFixture('forecast-401.json'), 401),
    ]));

    expect($client->currentWeather(52.4124, 13.2731))->toBeNull();
});

it('returns a single AirPollutionItem on a successful current air-pollution call', function () {
    $client = new Client('test-key');
    $client->connector->withMockClient(new MockClient([
        CurrentAirPollutionRequest::class => MockResponse::make(loadFixture('air-pollution.json'), 200),
    ]));

    $pollution = $client->currentAirPollution(52.4124, 13.2731);

    if (! $pollution instanceof AirPollutionItem) {
        throw new RuntimeException('Expected a hydrated AirPollutionItem.');
    }

    expect($pollution)->toBeInstanceOf(AirPollutionItem::class)
        ->and($pollution->airQualityIndex->value)->toBe(2)
        ->and($pollution->components->ozone)->toBe(68.66);
});

it('returns null when the API rejects a current air-pollution call', function () {
    $client = new Client('bad-key');
    $client->connector->withMockClient(new MockClient([
        CurrentAirPollutionRequest::class => MockResponse::make(loadFixture('forecast-401.json'), 401),
    ]));

    expect($client->currentAirPollution(52.4124, 13.2731))->toBeNull();
});

it('returns null when a successful current air-pollution call has an empty reading list', function () {
    $client = new Client('test-key');
    $client->connector->withMockClient(new MockClient([
        CurrentAirPollutionRequest::class => MockResponse::make(loadFixture('air-pollution-empty.json'), 200),
    ]));

    expect($client->currentAirPollution(52.4124, 13.2731))->toBeNull();
});

it('returns a hydrated AirPollutionResponse on a successful forecast air-pollution call', function () {
    $client = new Client('test-key');
    $client->connector->withMockClient(new MockClient([
        ForecastAirPollutionRequest::class => MockResponse::make(loadFixture('air-pollution-forecast.json'), 200),
    ]));

    $forecast = $client->forecastAirPollution(52.4124, 13.2731);

    if (! $forecast instanceof AirPollutionResponse) {
        throw new RuntimeException('Expected a hydrated AirPollutionResponse.');
    }

    expect($forecast)->toBeInstanceOf(AirPollutionResponse::class)
        ->and($forecast->list)->toHaveCount(2)
        ->and($forecast->coordinates->latitude)->toBe(52.4124);
});

it('returns null when the API rejects a forecast air-pollution call', function () {
    $client = new Client('bad-key');
    $client->connector->withMockClient(new MockClient([
        ForecastAirPollutionRequest::class => MockResponse::make(loadFixture('forecast-401.json'), 401),
    ]));

    expect($client->forecastAirPollution(52.4124, 13.2731))->toBeNull();
});
