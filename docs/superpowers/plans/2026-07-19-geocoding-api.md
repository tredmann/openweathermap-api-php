# Geocoding API Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Add full OpenWeatherMap Geocoding API support (direct, reverse, zip) — two DTOs, three Saloon requests, and three `Client` facade methods.

**Architecture:** Two `final readonly` DTOs (`GeoLocation` for direct/reverse, `ZipLocation` for zip) hydrated via `fromArray()`. Three `Saloon\Http\Request` classes on the existing `OpenWeatherMapConnector` (base URL and `appid` injection unchanged). Direct/reverse requests return `list<GeoLocation>` from `createDtoFromResponse()` (`[]` on non-2xx); zip returns `?ZipLocation` (`null` on non-2xx), mirroring `ForecastRequest`. The `Client` facade adds `geocode`, `reverseGeocode`, `geocodeZip`.

**Tech Stack:** PHP 8.5, Saloon 4, Pest 4, PHPStan 2 (level 8), Pint (PSR-12), Rector 2.

## Global Constraints

- PHP `>=8.5`; every new file starts with `declare(strict_types=1);`.
- PSR-4: `OpenWeatherMap\` → `src/`. DTOs in `src/Data` (`OpenWeatherMap\Data`); requests in `src/Http/Requests` (`OpenWeatherMap\Http\Requests`).
- DTOs are `final readonly class` with constructor property promotion, a static `fromArray(array $data): self`, an **explicit scalar cast on every field** read from `$data`, and per-`@param` docblocks with units/meaning. `fromArray` carries `/** @param array<string, mixed> $data */`.
- **JSON keys read inside `fromArray()` stay the raw API keys** (`lat`, `lon`, `local_names`, `state`, `zip`, `country`, `name`). Only PHP property names are our own (full-English).
- Nullable fields OpenWeatherMap may omit use a `null` default + `isset()` guard.
- Quality gate — all must stay green: `vendor/bin/pest` (pristine), `vendor/bin/phpstan analyse` (level 8, `[OK] No errors`), `vendor/bin/pint --test` (PSR-12), `vendor/bin/rector process --dry-run` (no regressions). **Never** lower the PHPStan level, add a baseline, or add `@phpstan-ignore`/`ignoreErrors` — fix the cause (explicit cast / precise array-shape or `@var` annotation).
- Tests: Pest 4 in `tests/`; DTO tests under `tests/Data/`, request tests under `tests/Http/`. Use `loadFixture(string): array` (not `fixture()`). DTO-test `fromArray` inputs use raw snake_case API keys; assertions use full property names.

---

### Task 1: `GeoLocation` DTO

**Files:**
- Create: `src/Data/GeoLocation.php`
- Test: `tests/Data/GeoLocationTest.php`

**Interfaces:**
- Consumes: nothing.
- Produces: `OpenWeatherMap\Data\GeoLocation` with public props `string $name`, `array<string,string> $localNames`, `float $latitude`, `float $longitude`, `string $country`, `?string $state`; and `GeoLocation::fromArray(array<string,mixed> $data): self`.

- [ ] **Step 1: Write the failing test**

Create `tests/Data/GeoLocationTest.php`:

```php
<?php

declare(strict_types=1);

use OpenWeatherMap\Data\GeoLocation;

it('hydrates a location with local names and a state', function () {
    $location = GeoLocation::fromArray([
        'name' => 'London',
        'local_names' => ['en' => 'London', 'fr' => 'Londres'],
        'lat' => 51.5085,
        'lon' => -0.1257,
        'country' => 'GB',
        'state' => 'England',
    ]);

    expect($location->name)->toBe('London')
        ->and($location->localNames)->toBe(['en' => 'London', 'fr' => 'Londres'])
        ->and($location->latitude)->toBe(51.5085)
        ->and($location->longitude)->toBe(-0.1257)
        ->and($location->country)->toBe('GB')
        ->and($location->state)->toBe('England');
});

it('defaults local names to an empty array and state to null when absent', function () {
    $location = GeoLocation::fromArray([
        'name' => 'Somewhere',
        'lat' => 10.0,
        'lon' => 20.0,
        'country' => 'XX',
    ]);

    expect($location->localNames)->toBe([])
        ->and($location->state)->toBeNull();
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `vendor/bin/pest tests/Data/GeoLocationTest.php`
Expected: FAIL — `Class "OpenWeatherMap\Data\GeoLocation" not found`.

- [ ] **Step 3: Write minimal implementation**

Create `src/Data/GeoLocation.php`:

```php
<?php

declare(strict_types=1);

namespace OpenWeatherMap\Data;

/**
 * A single location result from the Geocoding API's direct and reverse endpoints.
 *
 * @see https://openweathermap.org/api/geocoding-api
 */
final readonly class GeoLocation
{
    /**
     * @param string                $name        Location name.
     * @param array<string, string> $localNames  Localized names keyed by language code (e.g. "en", "fr").
     * @param float                 $latitude    Latitude of the location.
     * @param float                 $longitude   Longitude of the location.
     * @param string                $country     Country code (ISO 3166, e.g. "GB").
     * @param string|null           $state       State/region where applicable, otherwise null.
     */
    public function __construct(
        public string $name,
        public array $localNames,
        public float $latitude,
        public float $longitude,
        public string $country,
        public ?string $state = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $localNames = [];

        if (isset($data['local_names'])) {
            /** @var array<string, mixed> $rawLocalNames */
            $rawLocalNames = $data['local_names'];
            $localNames = array_map(strval(...), $rawLocalNames);
        }

        return new self(
            name: (string) $data['name'],
            localNames: $localNames,
            latitude: (float) $data['lat'],
            longitude: (float) $data['lon'],
            country: (string) $data['country'],
            state: isset($data['state']) ? (string) $data['state'] : null,
        );
    }
}
```

- [ ] **Step 4: Run test to verify it passes**

Run: `vendor/bin/pest tests/Data/GeoLocationTest.php`
Expected: PASS (2 passed).

- [ ] **Step 5: Verify quality gate for the new files**

Run: `vendor/bin/phpstan analyse && vendor/bin/pint --test && vendor/bin/rector process --dry-run`
Expected: PHPStan `[OK] No errors`; Pint no style issues; Rector no changes.

- [ ] **Step 6: Commit**

```bash
git add src/Data/GeoLocation.php tests/Data/GeoLocationTest.php
git commit -m "feat: add GeoLocation DTO for direct/reverse geocoding"
```

---

### Task 2: `ZipLocation` DTO

**Files:**
- Create: `src/Data/ZipLocation.php`
- Test: `tests/Data/ZipLocationTest.php`

**Interfaces:**
- Consumes: nothing.
- Produces: `OpenWeatherMap\Data\ZipLocation` with public props `string $zip`, `string $name`, `float $latitude`, `float $longitude`, `string $country`; and `ZipLocation::fromArray(array<string,mixed> $data): self`.

- [ ] **Step 1: Write the failing test**

Create `tests/Data/ZipLocationTest.php`:

```php
<?php

declare(strict_types=1);

use OpenWeatherMap\Data\ZipLocation;

it('hydrates a zip location', function () {
    $location = ZipLocation::fromArray([
        'zip' => '90210',
        'name' => 'Beverly Hills',
        'lat' => 34.0901,
        'lon' => -118.4065,
        'country' => 'US',
    ]);

    expect($location->zip)->toBe('90210')
        ->and($location->name)->toBe('Beverly Hills')
        ->and($location->latitude)->toBe(34.0901)
        ->and($location->longitude)->toBe(-118.4065)
        ->and($location->country)->toBe('US');
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `vendor/bin/pest tests/Data/ZipLocationTest.php`
Expected: FAIL — `Class "OpenWeatherMap\Data\ZipLocation" not found`.

- [ ] **Step 3: Write minimal implementation**

Create `src/Data/ZipLocation.php`:

```php
<?php

declare(strict_types=1);

namespace OpenWeatherMap\Data;

/**
 * A single location result from the Geocoding API's zip/postal-code endpoint.
 *
 * @see https://openweathermap.org/api/geocoding-api
 */
final readonly class ZipLocation
{
    /**
     * @param string $zip       The postal code that was queried.
     * @param string $name      Location name.
     * @param float  $latitude  Latitude of the postal-code centroid.
     * @param float  $longitude Longitude of the postal-code centroid.
     * @param string $country   Country code (ISO 3166, e.g. "US").
     */
    public function __construct(
        public string $zip,
        public string $name,
        public float $latitude,
        public float $longitude,
        public string $country,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            zip: (string) $data['zip'],
            name: (string) $data['name'],
            latitude: (float) $data['lat'],
            longitude: (float) $data['lon'],
            country: (string) $data['country'],
        );
    }
}
```

- [ ] **Step 4: Run test to verify it passes**

Run: `vendor/bin/pest tests/Data/ZipLocationTest.php`
Expected: PASS (1 passed).

- [ ] **Step 5: Verify quality gate**

Run: `vendor/bin/phpstan analyse && vendor/bin/pint --test && vendor/bin/rector process --dry-run`
Expected: PHPStan `[OK] No errors`; Pint clean; Rector no changes.

- [ ] **Step 6: Commit**

```bash
git add src/Data/ZipLocation.php tests/Data/ZipLocationTest.php
git commit -m "feat: add ZipLocation DTO for zip geocoding"
```

---

### Task 3: `DirectGeocodingRequest`

**Files:**
- Create: `src/Http/Requests/DirectGeocodingRequest.php`
- Test: `tests/Http/DirectGeocodingRequestTest.php`

**Interfaces:**
- Consumes: `OpenWeatherMap\Data\GeoLocation` (Task 1).
- Produces: `OpenWeatherMap\Http\Requests\DirectGeocodingRequest(string $query, ?int $limit = null)`; `resolveEndpoint()` → `/geo/1.0/direct`; `createDtoFromResponse(Response): list<GeoLocation>`.

- [ ] **Step 1: Write the failing test**

Create `tests/Http/DirectGeocodingRequestTest.php`:

```php
<?php

declare(strict_types=1);

use OpenWeatherMap\Http\Requests\DirectGeocodingRequest;

it('sends only the query when no limit is given', function () {
    $request = new DirectGeocodingRequest('London,GB');

    expect($request->resolveEndpoint())->toBe('/geo/1.0/direct')
        ->and($request->query()->all())->toBe([
            'q' => 'London,GB',
        ]);
});

it('adds limit to the query when provided', function () {
    $request = new DirectGeocodingRequest('London,GB', 5);

    expect($request->query()->all())->toBe([
        'q' => 'London,GB',
        'limit' => 5,
    ]);
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `vendor/bin/pest tests/Http/DirectGeocodingRequestTest.php`
Expected: FAIL — `Class "OpenWeatherMap\Http\Requests\DirectGeocodingRequest" not found`.

- [ ] **Step 3: Write minimal implementation**

Create `src/Http/Requests/DirectGeocodingRequest.php`:

```php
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
        private readonly string $query,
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
            'q' => $this->query,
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
```

- [ ] **Step 4: Run test to verify it passes**

Run: `vendor/bin/pest tests/Http/DirectGeocodingRequestTest.php`
Expected: PASS (2 passed).

- [ ] **Step 5: Verify quality gate**

Run: `vendor/bin/phpstan analyse && vendor/bin/pint --test && vendor/bin/rector process --dry-run`
Expected: PHPStan `[OK] No errors`; Pint clean; Rector no changes.

- [ ] **Step 6: Commit**

```bash
git add src/Http/Requests/DirectGeocodingRequest.php tests/Http/DirectGeocodingRequestTest.php
git commit -m "feat: add DirectGeocodingRequest"
```

---

### Task 4: `ReverseGeocodingRequest`

**Files:**
- Create: `src/Http/Requests/ReverseGeocodingRequest.php`
- Test: `tests/Http/ReverseGeocodingRequestTest.php`

**Interfaces:**
- Consumes: `OpenWeatherMap\Data\GeoLocation` (Task 1).
- Produces: `OpenWeatherMap\Http\Requests\ReverseGeocodingRequest(float $latitude, float $longitude, ?int $limit = null)`; `resolveEndpoint()` → `/geo/1.0/reverse`; `createDtoFromResponse(Response): list<GeoLocation>`.

- [ ] **Step 1: Write the failing test**

Create `tests/Http/ReverseGeocodingRequestTest.php`:

```php
<?php

declare(strict_types=1);

use OpenWeatherMap\Http\Requests\ReverseGeocodingRequest;

it('sends only the coordinates when no limit is given', function () {
    $request = new ReverseGeocodingRequest(51.5098, -0.1180);

    expect($request->resolveEndpoint())->toBe('/geo/1.0/reverse')
        ->and($request->query()->all())->toBe([
            'lat' => 51.5098,
            'lon' => -0.1180,
        ]);
});

it('adds limit to the query when provided', function () {
    $request = new ReverseGeocodingRequest(51.5098, -0.1180, 5);

    expect($request->query()->all())->toBe([
        'lat' => 51.5098,
        'lon' => -0.1180,
        'limit' => 5,
    ]);
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `vendor/bin/pest tests/Http/ReverseGeocodingRequestTest.php`
Expected: FAIL — `Class "OpenWeatherMap\Http\Requests\ReverseGeocodingRequest" not found`.

- [ ] **Step 3: Write minimal implementation**

Create `src/Http/Requests/ReverseGeocodingRequest.php`:

```php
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
```

- [ ] **Step 4: Run test to verify it passes**

Run: `vendor/bin/pest tests/Http/ReverseGeocodingRequestTest.php`
Expected: PASS (2 passed).

- [ ] **Step 5: Verify quality gate**

Run: `vendor/bin/phpstan analyse && vendor/bin/pint --test && vendor/bin/rector process --dry-run`
Expected: PHPStan `[OK] No errors`; Pint clean; Rector no changes.

- [ ] **Step 6: Commit**

```bash
git add src/Http/Requests/ReverseGeocodingRequest.php tests/Http/ReverseGeocodingRequestTest.php
git commit -m "feat: add ReverseGeocodingRequest"
```

---

### Task 5: `ZipGeocodingRequest`

**Files:**
- Create: `src/Http/Requests/ZipGeocodingRequest.php`
- Test: `tests/Http/ZipGeocodingRequestTest.php`

**Interfaces:**
- Consumes: `OpenWeatherMap\Data\ZipLocation` (Task 2).
- Produces: `OpenWeatherMap\Http\Requests\ZipGeocodingRequest(string $zip)`; `resolveEndpoint()` → `/geo/1.0/zip`; `createDtoFromResponse(Response): ?ZipLocation`.

- [ ] **Step 1: Write the failing test**

Create `tests/Http/ZipGeocodingRequestTest.php`:

```php
<?php

declare(strict_types=1);

use OpenWeatherMap\Http\Requests\ZipGeocodingRequest;

it('sends the zip query', function () {
    $request = new ZipGeocodingRequest('90210,US');

    expect($request->resolveEndpoint())->toBe('/geo/1.0/zip')
        ->and($request->query()->all())->toBe([
            'zip' => '90210,US',
        ]);
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `vendor/bin/pest tests/Http/ZipGeocodingRequestTest.php`
Expected: FAIL — `Class "OpenWeatherMap\Http\Requests\ZipGeocodingRequest" not found`.

- [ ] **Step 3: Write minimal implementation**

Create `src/Http/Requests/ZipGeocodingRequest.php`:

```php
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
```

- [ ] **Step 4: Run test to verify it passes**

Run: `vendor/bin/pest tests/Http/ZipGeocodingRequestTest.php`
Expected: PASS (1 passed).

- [ ] **Step 5: Verify quality gate**

Run: `vendor/bin/phpstan analyse && vendor/bin/pint --test && vendor/bin/rector process --dry-run`
Expected: PHPStan `[OK] No errors`; Pint clean; Rector no changes.

- [ ] **Step 6: Commit**

```bash
git add src/Http/Requests/ZipGeocodingRequest.php tests/Http/ZipGeocodingRequestTest.php
git commit -m "feat: add ZipGeocodingRequest"
```

---

### Task 6: `Client` facade methods + fixtures + client tests

**Files:**
- Modify: `src/Client.php`
- Create: `tests/Fixtures/geocoding-direct.json`
- Create: `tests/Fixtures/geocoding-reverse.json`
- Create: `tests/Fixtures/geocoding-zip.json`
- Test: `tests/ClientTest.php` (append)

**Interfaces:**
- Consumes: `GeoLocation`, `ZipLocation`, `DirectGeocodingRequest`, `ReverseGeocodingRequest`, `ZipGeocodingRequest` (Tasks 1–5).
- Produces: `Client::geocode(string $query, ?int $limit = null): array` (`list<GeoLocation>`); `Client::reverseGeocode(float $latitude, float $longitude, ?int $limit = null): array` (`list<GeoLocation>`); `Client::geocodeZip(string $zip): ?ZipLocation`.

- [ ] **Step 1: Create the fixtures**

Create `tests/Fixtures/geocoding-direct.json`:

```json
[
    {
        "name": "London",
        "local_names": {
            "en": "London",
            "fr": "Londres"
        },
        "lat": 51.5085,
        "lon": -0.1257,
        "country": "GB",
        "state": "England"
    },
    {
        "name": "London",
        "lat": 42.9834,
        "lon": -81.233,
        "country": "CA"
    }
]
```

Create `tests/Fixtures/geocoding-reverse.json`:

```json
[
    {
        "name": "London",
        "local_names": {
            "en": "London"
        },
        "lat": 51.5098,
        "lon": -0.1180,
        "country": "GB",
        "state": "England"
    }
]
```

Create `tests/Fixtures/geocoding-zip.json`:

```json
{
    "zip": "90210",
    "name": "Beverly Hills",
    "lat": 34.0901,
    "lon": -118.4065,
    "country": "US"
}
```

- [ ] **Step 2: Write the failing tests**

Append to `tests/ClientTest.php` (keep the existing `use` block; add `use` lines for the new symbols at the top with the others):

```php
use OpenWeatherMap\Data\GeoLocation;
use OpenWeatherMap\Data\ZipLocation;
use OpenWeatherMap\Http\Requests\DirectGeocodingRequest;
use OpenWeatherMap\Http\Requests\ReverseGeocodingRequest;
use OpenWeatherMap\Http\Requests\ZipGeocodingRequest;
```

Append these tests to the end of the file:

```php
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
```

- [ ] **Step 3: Run tests to verify they fail**

Run: `vendor/bin/pest tests/ClientTest.php`
Expected: FAIL — `Call to undefined method OpenWeatherMap\Client::geocode()`.

- [ ] **Step 4: Implement the Client methods**

In `src/Client.php`, add the new imports to the existing `use` block:

```php
use OpenWeatherMap\Data\GeoLocation;
use OpenWeatherMap\Data\ZipLocation;
use OpenWeatherMap\Http\Requests\DirectGeocodingRequest;
use OpenWeatherMap\Http\Requests\ReverseGeocodingRequest;
use OpenWeatherMap\Http\Requests\ZipGeocodingRequest;
```

Add these three methods inside the `Client` class, after `forecast()`:

```php
    /**
     * Look up coordinates for a place-name query (direct geocoding).
     *
     * Returns an empty list on any non-2xx response or when nothing matches;
     * use the `$connector` property to inspect the raw response when needed.
     *
     * @return list<GeoLocation>
     */
    public function geocode(string $query, ?int $limit = null): array
    {
        /** @var list<GeoLocation> $dto */
        $dto = $this->connector
            ->send(new DirectGeocodingRequest($query, $limit))
            ->dto();

        return $dto;
    }

    /**
     * Look up place names for a pair of coordinates (reverse geocoding).
     *
     * Returns an empty list on any non-2xx response or when nothing matches.
     *
     * @return list<GeoLocation>
     */
    public function reverseGeocode(float $latitude, float $longitude, ?int $limit = null): array
    {
        /** @var list<GeoLocation> $dto */
        $dto = $this->connector
            ->send(new ReverseGeocodingRequest($latitude, $longitude, $limit))
            ->dto();

        return $dto;
    }

    /**
     * Look up the location for a postal code (zip geocoding).
     *
     * Returns null on any non-2xx response; use the `$connector` property to
     * obtain the raw response when the failure reason is needed.
     */
    public function geocodeZip(string $zip): ?ZipLocation
    {
        $dto = $this->connector
            ->send(new ZipGeocodingRequest($zip))
            ->dto();

        return $dto instanceof ZipLocation ? $dto : null;
    }
```

- [ ] **Step 5: Run tests to verify they pass**

Run: `vendor/bin/pest tests/ClientTest.php`
Expected: PASS (all client tests green, including the pre-existing forecast tests).

- [ ] **Step 6: Run the full quality gate**

Run: `vendor/bin/pest && vendor/bin/phpstan analyse && vendor/bin/pint --test && vendor/bin/rector process --dry-run`
Expected: Pest all green (pristine); PHPStan `[OK] No errors`; Pint no style issues; Rector no changes.

- [ ] **Step 7: Commit**

```bash
git add src/Client.php tests/ClientTest.php tests/Fixtures/geocoding-direct.json tests/Fixtures/geocoding-reverse.json tests/Fixtures/geocoding-zip.json
git commit -m "feat: add geocode/reverseGeocode/geocodeZip to Client"
```

---

## Final verification

- [ ] Run the whole suite and gate one more time from a clean state:

Run: `vendor/bin/pest && vendor/bin/phpstan analyse && vendor/bin/pint --test && vendor/bin/rector process --dry-run`
Expected: all green — Pest pristine, PHPStan `[OK] No errors`, Pint clean, Rector no changes.
