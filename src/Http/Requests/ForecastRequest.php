<?php

declare(strict_types=1);

namespace OpenWeatherMap\Http\Requests;

use OpenWeatherMap\Data\ForecastResponse;
use OpenWeatherMap\Enums\Language;
use OpenWeatherMap\Enums\Units;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * GET the 5-day / 3-hour forecast for a pair of coordinates.
 *
 * @see https://openweathermap.org/api/forecast5?collection=current_forecast
 */
final class ForecastRequest extends Request
{
    #[\Override]
    protected Method $method = Method::GET;

    public function __construct(
        private readonly float $latitude,
        private readonly float $longitude,
        private readonly ?Units $units = null,
        private readonly ?Language $language = null,
        private readonly ?int $count = null,
    ) {
    }

    public function resolveEndpoint(): string
    {
        return '/data/2.5/forecast';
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

        if ($this->count !== null) {
            $query['cnt'] = $this->count;
        }

        return $query;
    }

    public function createDtoFromResponse(Response $response): ?ForecastResponse
    {
        if (! $response->successful()) {
            return null;
        }

        /** @var array<string, mixed> $data */
        $data = $response->json();

        return ForecastResponse::fromArray($data);
    }
}
