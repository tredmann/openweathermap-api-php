# Forecast HTTP Layer (Saloon) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Add a Saloon 4 HTTP layer (two request-parameter enums, a connector, a request, and a thin `Client` facade) that calls the OpenWeatherMap 5-day / 3-hour forecast endpoint and hydrates the existing `ForecastResponse` DTO tree.

**Architecture:** A Saloon `Connector` holds the API key and injects it as the `appid` query default; a Saloon `Request` builds the `/data/2.5/forecast` query from typed arguments and hydrates a `ForecastResponse` on success (returns `null` on any non-2xx). A `Client` facade wraps the connector with a one-line `forecast(...)` method and exposes the connector as an escape hatch for raw responses. No existing DTO changes.

**Tech Stack:** PHP 8.5, Saloon 4 (`saloonphp/saloon`), Pest 4, PHPStan 2 (level 8), Laravel Pint (PSR-12), Rector 2.

## Global Constraints

- **PHP `>=8.5`.** Use modern idioms (readonly, constructor property promotion, string-backed enums).
- Every PHP file starts with `declare(strict_types=1);`.
- PSR-4: `OpenWeatherMap\` → `src/`. Test namespace is global (no namespace in test files, matching existing tests).
- **PHPStan level 8 must stay green.** Never lower the level, add a baseline, or add `@phpstan-ignore` / `ignoreErrors`. Narrow `mixed` with an explicit cast or a local `/** @var array<string, mixed> $x */`.
- Every scalar read from decoded JSON is explicitly cast — but note the existing DTOs already do this; the HTTP layer only feeds `ForecastResponse::fromArray()`.
- Pint PSR-12 (`vendor/bin/pint --test` clean) and Rector (`vendor/bin/rector process --dry-run` clean).
- Enums are string-backed and match the `PartOfDay` style exactly (class docblock: one-line purpose + `@see https://openweathermap.org/api/forecast5?collection=current_forecast`).
- Tests load JSON via `loadFixture(string): array` (defined in `tests/Pest.php`), never Pest's built-in `fixture()`.
- Full quality gate after every task: `vendor/bin/pest && vendor/bin/phpstan analyse && vendor/bin/pint --test && vendor/bin/rector process --dry-run`.

## File Structure

- Create `src/Enums/Units.php` — `Units` enum (Task 1).
- Create `src/Enums/Language.php` — `Language` enum (Task 2).
- Create `src/Http/Requests/ForecastRequest.php` — the GET forecast request (Task 3).
- Create `src/Http/OpenWeatherMapConnector.php` — base URL + `appid` injection (Task 4).
- Create `src/Client.php` — the facade (Task 5).
- Create `tests/Enums/UnitsTest.php`, `tests/Enums/LanguageTest.php`, `tests/Http/ForecastRequestTest.php`, `tests/Http/OpenWeatherMapConnectorTest.php`, `tests/ClientTest.php`.
- Create `tests/Fixtures/forecast-401.json` — the error-body fixture (Task 4).

## Saloon reference (verified against the installed vendor code)

- `Connector` is abstract on `resolveBaseUrl(): string`; override `defaultQuery(): array` for query defaults.
- `Request` requires `protected Method $method = Method::GET;` and `resolveEndpoint(): string`; override `defaultQuery(): array` and `createDtoFromResponse(Response $response): mixed`.
- `Response`: `successful(): bool`, `status(): int`, `json(string|int|null $key = null): mixed`, `dto(): mixed`.
- Sending: `$connector->send(Request $request, ?MockClient $mockClient = null): Response`.
- Testing: `new MockClient([ForecastRequest::class => MockResponse::make(array $body, int $status)])`. A connector-level mock set via `$connector->withMockClient($mock)` is honored by `send()` (PendingRequest resolves `request → connector → global`). `$mock->getLastPendingRequest()->query()->all()` returns the **merged** query (connector defaults + request query).

---

### Task 1: `Units` enum

**Files:**
- Create: `src/Enums/Units.php`
- Test: `tests/Enums/UnitsTest.php`

**Interfaces:**
- Consumes: nothing.
- Produces: `OpenWeatherMap\Enums\Units` — string-backed enum, cases `Standard='standard'`, `Metric='metric'`, `Imperial='imperial'`.

- [ ] **Step 1: Write the failing test**

Create `tests/Enums/UnitsTest.php`:

```php
<?php

declare(strict_types=1);

use OpenWeatherMap\Enums\Units;

it('maps unit systems to their query values', function () {
    expect(Units::Standard->value)->toBe('standard')
        ->and(Units::Metric->value)->toBe('metric')
        ->and(Units::Imperial->value)->toBe('imperial')
        ->and(Units::from('metric'))->toBe(Units::Metric);
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `vendor/bin/pest tests/Enums/UnitsTest.php`
Expected: FAIL — `Class "OpenWeatherMap\Enums\Units" not found`.

- [ ] **Step 3: Write minimal implementation**

Create `src/Enums/Units.php`:

```php
<?php

declare(strict_types=1);

namespace OpenWeatherMap\Enums;

/**
 * Measurement system for forecast values, sent as the `units` query parameter.
 *
 * @see https://openweathermap.org/api/forecast5?collection=current_forecast
 */
enum Units: string
{
    case Standard = 'standard';
    case Metric = 'metric';
    case Imperial = 'imperial';
}
```

- [ ] **Step 4: Run test to verify it passes**

Run: `vendor/bin/pest tests/Enums/UnitsTest.php`
Expected: PASS.

- [ ] **Step 5: Run the full gate and commit**

Run: `vendor/bin/pest && vendor/bin/phpstan analyse && vendor/bin/pint --test && vendor/bin/rector process --dry-run`
Expected: all green / `[OK] No errors`.

```bash
git add src/Enums/Units.php tests/Enums/UnitsTest.php
git commit -m "feat: add Units enum for forecast request"
```

---

### Task 2: `Language` enum

**Files:**
- Create: `src/Enums/Language.php`
- Test: `tests/Enums/LanguageTest.php`

**Interfaces:**
- Consumes: nothing.
- Produces: `OpenWeatherMap\Enums\Language` — string-backed enum. Case names are full English language names; values are the raw OWM codes. Non-ISO codes to note: `sp` (Spanish), `cz` (Czech), `kr` (Korean), `ua` (Ukrainian), `zh_cn`/`zh_tw` (Chinese), `pt_br` (Portuguese Brazil).

- [ ] **Step 1: Write the failing test**

Create `tests/Enums/LanguageTest.php`:

```php
<?php

declare(strict_types=1);

use OpenWeatherMap\Enums\Language;

it('maps representative languages to their OWM codes', function () {
    expect(Language::English->value)->toBe('en')
        ->and(Language::German->value)->toBe('de')
        ->and(Language::Spanish->value)->toBe('sp')
        ->and(Language::Czech->value)->toBe('cz')
        ->and(Language::Korean->value)->toBe('kr')
        ->and(Language::Ukrainian->value)->toBe('ua')
        ->and(Language::ChineseSimplified->value)->toBe('zh_cn')
        ->and(Language::PortugueseBrazil->value)->toBe('pt_br')
        ->and(Language::from('fr'))->toBe(Language::French);
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `vendor/bin/pest tests/Enums/LanguageTest.php`
Expected: FAIL — `Class "OpenWeatherMap\Enums\Language" not found`.

- [ ] **Step 3: Write minimal implementation**

Create `src/Enums/Language.php`:

```php
<?php

declare(strict_types=1);

namespace OpenWeatherMap\Enums;

/**
 * Output language for weather descriptions, sent as the `lang` query parameter.
 *
 * Case values are the exact codes OpenWeatherMap expects; several deviate from
 * ISO 639-1 (`sp`, `cz`, `kr`, `ua`).
 *
 * @see https://openweathermap.org/api/forecast5?collection=current_forecast
 */
enum Language: string
{
    case Afrikaans = 'af';
    case Albanian = 'al';
    case Arabic = 'ar';
    case Azerbaijani = 'az';
    case Basque = 'eu';
    case Bulgarian = 'bg';
    case Catalan = 'ca';
    case ChineseSimplified = 'zh_cn';
    case ChineseTraditional = 'zh_tw';
    case Croatian = 'hr';
    case Czech = 'cz';
    case Danish = 'da';
    case Dutch = 'nl';
    case English = 'en';
    case Finnish = 'fi';
    case French = 'fr';
    case Galician = 'gl';
    case German = 'de';
    case Greek = 'el';
    case Hebrew = 'he';
    case Hindi = 'hi';
    case Hungarian = 'hu';
    case Icelandic = 'is';
    case Indonesian = 'id';
    case Italian = 'it';
    case Japanese = 'ja';
    case Korean = 'kr';
    case Kurmanji = 'ku';
    case Latvian = 'la';
    case Lithuanian = 'lt';
    case Macedonian = 'mk';
    case Norwegian = 'no';
    case Persian = 'fa';
    case Polish = 'pl';
    case Portuguese = 'pt';
    case PortugueseBrazil = 'pt_br';
    case Romanian = 'ro';
    case Russian = 'ru';
    case Serbian = 'sr';
    case Slovak = 'sk';
    case Slovenian = 'sl';
    case Spanish = 'sp';
    case Swedish = 'sv';
    case Thai = 'th';
    case Turkish = 'tr';
    case Ukrainian = 'ua';
    case Vietnamese = 'vi';
    case Zulu = 'zu';
}
```

- [ ] **Step 4: Run test to verify it passes**

Run: `vendor/bin/pest tests/Enums/LanguageTest.php`
Expected: PASS.

- [ ] **Step 5: Run the full gate and commit**

Run: `vendor/bin/pest && vendor/bin/phpstan analyse && vendor/bin/pint --test && vendor/bin/rector process --dry-run`
Expected: all green.

```bash
git add src/Enums/Language.php tests/Enums/LanguageTest.php
git commit -m "feat: add Language enum for forecast request"
```

---

### Task 3: `ForecastRequest`

**Files:**
- Create: `src/Http/Requests/ForecastRequest.php`
- Test: `tests/Http/ForecastRequestTest.php`

**Interfaces:**
- Consumes: `OpenWeatherMap\Enums\Units`, `OpenWeatherMap\Enums\Language` (Tasks 1–2); `OpenWeatherMap\Data\ForecastResponse` (existing).
- Produces: `OpenWeatherMap\Http\Requests\ForecastRequest`
  - `__construct(float $latitude, float $longitude, ?Units $units = null, ?Language $language = null, ?int $count = null)`
  - `resolveEndpoint(): string` → `/data/2.5/forecast`
  - `defaultQuery(): array<string, mixed>` → always `lat`, `lon`; adds `units`, `lang`, `cnt` only when non-null.
  - `createDtoFromResponse(Response $response): ?ForecastResponse` → hydrates only on `successful()`, else `null`.

- [ ] **Step 1: Write the failing test**

Create `tests/Http/ForecastRequestTest.php`:

```php
<?php

declare(strict_types=1);

use OpenWeatherMap\Enums\Language;
use OpenWeatherMap\Enums\Units;
use OpenWeatherMap\Http\Requests\ForecastRequest;

it('sends only the required coordinates when no options are given', function () {
    $request = new ForecastRequest(52.4124, 13.2731);

    expect($request->resolveEndpoint())->toBe('/data/2.5/forecast')
        ->and($request->query()->all())->toBe([
            'lat' => 52.4124,
            'lon' => 13.2731,
        ]);
});

it('adds units, lang and cnt to the query when provided', function () {
    $request = new ForecastRequest(52.4124, 13.2731, Units::Metric, Language::German, 8);

    expect($request->query()->all())->toBe([
        'lat' => 52.4124,
        'lon' => 13.2731,
        'units' => 'metric',
        'lang' => 'de',
        'cnt' => 8,
    ]);
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `vendor/bin/pest tests/Http/ForecastRequestTest.php`
Expected: FAIL — `Class "OpenWeatherMap\Http\Requests\ForecastRequest" not found`.

- [ ] **Step 3: Write minimal implementation**

Create `src/Http/Requests/ForecastRequest.php`:

```php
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
```

- [ ] **Step 4: Run test to verify it passes**

Run: `vendor/bin/pest tests/Http/ForecastRequestTest.php`
Expected: PASS (both cases).

- [ ] **Step 5: Run the full gate and commit**

Run: `vendor/bin/pest && vendor/bin/phpstan analyse && vendor/bin/pint --test && vendor/bin/rector process --dry-run`
Expected: all green. (If Pint/Rector rewrite the file, re-run and stage the result.)

```bash
git add src/Http/Requests/ForecastRequest.php tests/Http/ForecastRequestTest.php
git commit -m "feat: add ForecastRequest with typed query building"
```

---

### Task 4: `OpenWeatherMapConnector`

**Files:**
- Create: `src/Http/OpenWeatherMapConnector.php`
- Create: `tests/Fixtures/forecast-401.json`
- Test: `tests/Http/OpenWeatherMapConnectorTest.php`

**Interfaces:**
- Consumes: `OpenWeatherMap\Http\Requests\ForecastRequest` (Task 3); `OpenWeatherMap\Data\ForecastResponse` (existing).
- Produces: `OpenWeatherMap\Http\OpenWeatherMapConnector`
  - `__construct(string $apiKey)`
  - `resolveBaseUrl(): string` → `https://api.openweathermap.org`
  - `defaultQuery(): array<string, mixed>` → `['appid' => $apiKey]`.

- [ ] **Step 1: Create the error fixture**

Create `tests/Fixtures/forecast-401.json`:

```json
{
  "cod": 401,
  "message": "Invalid API key. Please see https://openweathermap.org/faq#error401 for more info."
}
```

- [ ] **Step 2: Write the failing test**

Create `tests/Http/OpenWeatherMapConnectorTest.php`:

```php
<?php

declare(strict_types=1);

use OpenWeatherMap\Data\ForecastResponse;
use OpenWeatherMap\Http\OpenWeatherMapConnector;
use OpenWeatherMap\Http\Requests\ForecastRequest;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

it('injects the api key as the appid query parameter', function () {
    $mock = new MockClient([
        ForecastRequest::class => MockResponse::make(loadFixture('forecast.json'), 200),
    ]);

    $connector = new OpenWeatherMapConnector('test-key');
    $connector->send(new ForecastRequest(52.4124, 13.2731), $mock);

    // Order-insensitive: the merged query combines connector + request defaults.
    expect($mock->getLastPendingRequest()->query()->all())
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
```

- [ ] **Step 3: Run test to verify it fails**

Run: `vendor/bin/pest tests/Http/OpenWeatherMapConnectorTest.php`
Expected: FAIL — `Class "OpenWeatherMap\Http\OpenWeatherMapConnector" not found`.

- [ ] **Step 4: Write minimal implementation**

Create `src/Http/OpenWeatherMapConnector.php`:

```php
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
```

- [ ] **Step 5: Run test to verify it passes**

Run: `vendor/bin/pest tests/Http/OpenWeatherMapConnectorTest.php`
Expected: PASS (all three cases).

- [ ] **Step 6: Run the full gate and commit**

Run: `vendor/bin/pest && vendor/bin/phpstan analyse && vendor/bin/pint --test && vendor/bin/rector process --dry-run`
Expected: all green.

```bash
git add src/Http/OpenWeatherMapConnector.php tests/Http/OpenWeatherMapConnectorTest.php tests/Fixtures/forecast-401.json
git commit -m "feat: add OpenWeatherMapConnector with appid injection"
```

---

### Task 5: `Client` facade

**Files:**
- Create: `src/Client.php`
- Test: `tests/ClientTest.php`

**Interfaces:**
- Consumes: `OpenWeatherMap\Http\OpenWeatherMapConnector` (Task 4), `OpenWeatherMap\Http\Requests\ForecastRequest` (Task 3), `OpenWeatherMap\Data\ForecastResponse` (existing), `Units`/`Language` (Tasks 1–2).
- Produces: `OpenWeatherMap\Client`
  - `__construct(string $apiKey)` → sets `public readonly OpenWeatherMapConnector $connector`.
  - `forecast(float $latitude, float $longitude, ?Units $units = null, ?Language $language = null, ?int $count = null): ?ForecastResponse`.

- [ ] **Step 1: Write the failing test**

Create `tests/ClientTest.php`:

```php
<?php

declare(strict_types=1);

use OpenWeatherMap\Client;
use OpenWeatherMap\Data\ForecastResponse;
use OpenWeatherMap\Http\Requests\ForecastRequest;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

it('returns a hydrated ForecastResponse on success', function () {
    $client = new Client('test-key');
    $client->connector->withMockClient(new MockClient([
        ForecastRequest::class => MockResponse::make(loadFixture('forecast.json'), 200),
    ]));

    $forecast = $client->forecast(52.4124, 13.2731);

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
```

- [ ] **Step 2: Run test to verify it fails**

Run: `vendor/bin/pest tests/ClientTest.php`
Expected: FAIL — `Class "OpenWeatherMap\Client" not found`.

- [ ] **Step 3: Write minimal implementation**

Create `src/Client.php`:

```php
<?php

declare(strict_types=1);

namespace OpenWeatherMap;

use OpenWeatherMap\Data\ForecastResponse;
use OpenWeatherMap\Enums\Language;
use OpenWeatherMap\Enums\Units;
use OpenWeatherMap\Http\OpenWeatherMapConnector;
use OpenWeatherMap\Http\Requests\ForecastRequest;

/**
 * Thin entry point to the OpenWeatherMap API.
 *
 * The underlying {@see OpenWeatherMapConnector} is exposed via the readonly
 * `$connector` property for callers who need the raw Saloon response (for
 * example to inspect the HTTP status when `forecast()` returns null).
 *
 * @see https://openweathermap.org/api/forecast5?collection=current_forecast
 */
final class Client
{
    public readonly OpenWeatherMapConnector $connector;

    public function __construct(string $apiKey)
    {
        $this->connector = new OpenWeatherMapConnector($apiKey);
    }

    /**
     * Fetch the 5-day / 3-hour forecast for a pair of coordinates.
     *
     * Returns null on any non-2xx response; use the `$connector` property to
     * obtain the raw response when the failure reason is needed.
     */
    public function forecast(
        float $latitude,
        float $longitude,
        ?Units $units = null,
        ?Language $language = null,
        ?int $count = null,
    ): ?ForecastResponse {
        $dto = $this->connector
            ->send(new ForecastRequest($latitude, $longitude, $units, $language, $count))
            ->dto();

        return $dto instanceof ForecastResponse ? $dto : null;
    }
}
```

- [ ] **Step 4: Run test to verify it passes**

Run: `vendor/bin/pest tests/ClientTest.php`
Expected: PASS (both cases).

- [ ] **Step 5: Run the full gate and commit**

Run: `vendor/bin/pest && vendor/bin/phpstan analyse && vendor/bin/pint --test && vendor/bin/rector process --dry-run`
Expected: all green, entire suite included.

```bash
git add src/Client.php tests/ClientTest.php
git commit -m "feat: add Client facade with forecast() method"
```

---

## Self-Review notes

- **Spec coverage:** `Units` enum → Task 1; `Language` enum → Task 2; `ForecastRequest` (query building + success-only DTO hydration) → Task 3; `OpenWeatherMapConnector` (base URL + `appid`) → Task 4; `Client` facade + escape hatch → Task 5; success/query/failure tests and `forecast-401.json` → Tasks 3–5. No existing DTO changes (spec confirms none). `mode` intentionally not exposed. All spec-listed files covered.
- **Type consistency:** `forecast(float, float, ?Units, ?Language, ?int): ?ForecastResponse` and `ForecastRequest::__construct(float, float, ?Units, ?Language, ?int)` match across Tasks 3 and 5. `createDtoFromResponse(): ?ForecastResponse` narrows the base `mixed` (covariant, legal) and is the source of the `dto()` value the facade narrows with `instanceof`.
- **PHPStan L8:** every `mixed` from `$response->json()` / `$response->dto()` is narrowed (local `@var` cast; `instanceof` guard). `defaultQuery()` methods are annotated `array<string, mixed>`.
- **Note on the 401 fixture:** OWM returns `cod` as the number `401` in the error body (kept as JSON number in the fixture); the assertions read the transport status via `$response->status()`, not the body, so this is consistent.
```
