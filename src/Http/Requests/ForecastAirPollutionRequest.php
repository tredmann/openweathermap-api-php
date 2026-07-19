<?php

declare(strict_types=1);

namespace OpenWeatherMap\Http\Requests;

use OpenWeatherMap\Data\AirPollutionResponse;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * GET the hourly air-pollution forecast for a pair of coordinates.
 *
 * @see https://openweathermap.org/api/air-pollution
 */
final class ForecastAirPollutionRequest extends Request
{
    #[\Override]
    protected Method $method = Method::GET;

    public function __construct(
        private readonly float $latitude,
        private readonly float $longitude,
    ) {
    }

    public function resolveEndpoint(): string
    {
        return '/data/2.5/air_pollution/forecast';
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultQuery(): array
    {
        return [
            'lat' => $this->latitude,
            'lon' => $this->longitude,
        ];
    }

    public function createDtoFromResponse(Response $response): ?AirPollutionResponse
    {
        if (! $response->successful()) {
            return null;
        }

        /** @var array<string, mixed> $data */
        $data = $response->json();

        return AirPollutionResponse::fromArray($data);
    }
}
