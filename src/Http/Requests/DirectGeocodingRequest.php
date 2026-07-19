<?php

declare(strict_types=1);

namespace OpenWeatherMap\Http\Requests;

use OpenWeatherMap\Data\GeoLocation;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * GET geocoding results for a place-name query (direct geocoding).
 *
 * @see https://openweathermap.org/api/geocoding-api
 */
final class DirectGeocodingRequest extends Request
{
    #[\Override]
    protected Method $method = Method::GET;

    public function __construct(
        // Named $place, not $query: a promoted readonly $query collides with Saloon's HasQuery::$query.
        private readonly string $place,
        private readonly ?int $limit = null,
    ) {
    }

    public function resolveEndpoint(): string
    {
        return '/geo/1.0/direct';
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultQuery(): array
    {
        $query = [
            'q' => $this->place,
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
