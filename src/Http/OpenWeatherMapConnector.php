<?php

declare(strict_types=1);

namespace OpenWeatherMap\Http;

use Saloon\Http\Connector;

/**
 * Saloon connector for the OpenWeatherMap API. Injects the API key as the
 * `appid` query parameter on every request; does not throw on error responses.
 *
 * @see https://openweathermap.org/api/forecast5?collection=current_forecast
 */
final class OpenWeatherMapConnector extends Connector
{
    public function __construct(
        private readonly string $apiKey,
    ) {
    }

    public function resolveBaseUrl(): string
    {
        return 'https://api.openweathermap.org';
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultQuery(): array
    {
        return [
            'appid' => $this->apiKey,
        ];
    }
}
