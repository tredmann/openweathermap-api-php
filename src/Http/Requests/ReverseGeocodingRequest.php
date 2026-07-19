<?php

declare(strict_types=1);

namespace OpenWeatherMap\Http\Requests;

use OpenWeatherMap\Data\GeoLocation;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * GET geocoding results for a pair of coordinates (reverse geocoding).
 *
 * @see https://openweathermap.org/api/geocoding-api
 */
final class ReverseGeocodingRequest extends Request
{
    #[\Override]
    protected Method $method = Method::GET;

    public function __construct(
        private readonly float $latitude,
        private readonly float $longitude,
        private readonly ?int $limit = null,
    ) {
    }

    public function resolveEndpoint(): string
    {
        return '/geo/1.0/reverse';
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

        if ($this->limit !== null) {
            $query['limit'] = $this->limit;
        }

        return $query;
    }

    /**
     * @return list<GeoLocation>
     */
    public function createDtoFromResponse(Response $response): array
    {
        if (! $response->successful()) {
            return [];
        }

        /** @var list<array<string, mixed>> $data */
        $data = $response->json();

        return array_map(GeoLocation::fromArray(...), $data);
    }
}
