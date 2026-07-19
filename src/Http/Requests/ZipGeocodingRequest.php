<?php

declare(strict_types=1);

namespace OpenWeatherMap\Http\Requests;

use OpenWeatherMap\Data\ZipLocation;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * GET the geocoding result for a postal code (zip geocoding).
 *
 * @see https://openweathermap.org/api/geocoding-api
 */
final class ZipGeocodingRequest extends Request
{
    #[\Override]
    protected Method $method = Method::GET;

    public function __construct(
        private readonly string $zip,
    ) {
    }

    public function resolveEndpoint(): string
    {
        return '/geo/1.0/zip';
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultQuery(): array
    {
        return [
            'zip' => $this->zip,
        ];
    }

    public function createDtoFromResponse(Response $response): ?ZipLocation
    {
        if (! $response->successful()) {
            return null;
        }

        /** @var array<string, mixed> $data */
        $data = $response->json();

        return ZipLocation::fromArray($data);
    }
}
