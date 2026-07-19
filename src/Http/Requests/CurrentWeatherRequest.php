<?php

declare(strict_types=1);

namespace OpenWeatherMap\Http\Requests;

use OpenWeatherMap\Data\CurrentWeatherResponse;
use OpenWeatherMap\Enums\Language;
use OpenWeatherMap\Enums\Units;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * GET the current weather for a pair of coordinates.
 *
 * @see https://openweathermap.org/api/current?collection=current_forecast
 */
final class CurrentWeatherRequest extends Request
{
    #[\Override]
    protected Method $method = Method::GET;

    public function __construct(
        private readonly float $latitude,
        private readonly float $longitude,
        private readonly ?Units $units = null,
        private readonly ?Language $language = null,
    ) {
    }

    public function resolveEndpoint(): string
    {
        return '/data/2.5/weather';
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultQuery(): array
    {
        $query = [
            'lat' => $this->latitude,
            'lon' => $this->longitude,
        ];

        if ($this->units instanceof Units) {
            $query['units'] = $this->units->value;
        }

        if ($this->language instanceof Language) {
            $query['lang'] = $this->language->value;
        }

        return $query;
    }

    public function createDtoFromResponse(Response $response): ?CurrentWeatherResponse
    {
        if (! $response->successful()) {
            return null;
        }

        /** @var array<string, mixed> $data */
        $data = $response->json();

        return CurrentWeatherResponse::fromArray($data);
    }
}
