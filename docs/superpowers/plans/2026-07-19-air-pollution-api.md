# Air Pollution API Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Add the OpenWeatherMap current and forecast Air Pollution endpoints as immutable, strongly-typed PHP 8.5 DTOs with two `Client` methods, following the repo's existing conventions.

**Architecture:** One `int`-backed `AirQualityIndex` enum, three `final readonly` DTOs (`AirComponents`, `AirPollutionItem`, `AirPollutionResponse`) with `fromArray()` factories, and two Saloon `Request` classes that both parse through `AirPollutionResponse::fromArray()`. The current request unwraps to a single `AirPollutionItem`; the forecast request returns the full envelope. Two thin `Client` methods delegate to the connector.

**Tech Stack:** PHP 8.5, Saloon 4 (HTTP), Pest 4 (tests), PHPStan 2 (level 8), Pint (PSR-12), Rector 2.

## Global Constraints

- PHP `>=8.5`; every PHP file starts with `declare(strict_types=1);`.
- PSR-4 autoload: `OpenWeatherMap\` → `src/`. DTOs in `src/Data` (`OpenWeatherMap\Data`), enums in `src/Enums` (`OpenWeatherMap\Enums`), requests in `src/Http/Requests` (`OpenWeatherMap\Http\Requests`).
- Every DTO: `final readonly class`, constructor property promotion, static `fromArray(array $data): self`, **explicit scalar cast on every value read from `$data`**, `/** @param array<string, mixed> $data */` on `fromArray`.
- Full-English property names bridge raw JSON keys inside `fromArray()`.
- Unix timestamps → `new DateTimeImmutable('@' . $unix)->setTimezone(new DateTimeZone('UTC'))` (PHP 8.5 no-parens `new` idiom).
- Tests: Pest 4, one file per DTO/enum, use `loadFixture(string): array` (NOT `fixture()`). `fromArray()` inputs use raw snake_case API keys; assertions use full property names.
- All four gates stay green: `vendor/bin/pest`, `vendor/bin/phpstan analyse`, `vendor/bin/pint --test`, `vendor/bin/rector process --dry-run`. **Never** lower PHPStan level, add a baseline, or add `@phpstan-ignore`.

---

### Task 1: `AirQualityIndex` enum

**Files:**
- Create: `src/Enums/AirQualityIndex.php`
- Test: `tests/Enums/AirQualityIndexTest.php`

**Interfaces:**
- Consumes: nothing.
- Produces: `enum AirQualityIndex: int` with cases `Good=1, Fair=2, Moderate=3, Poor=4, VeryPoor=5`. Hydrated elsewhere via `AirQualityIndex::from(int)`.

- [ ] **Step 1: Write the failing test**

Create `tests/Enums/AirQualityIndexTest.php`:

```php
<?php

declare(strict_types=1);

use OpenWeatherMap\Enums\AirQualityIndex;

it('maps the 1-5 air quality index to qualitative cases', function () {
    expect(AirQualityIndex::Good->value)->toBe(1)
        ->and(AirQualityIndex::Fair->value)->toBe(2)
        ->and(AirQualityIndex::Moderate->value)->toBe(3)
        ->and(AirQualityIndex::Poor->value)->toBe(4)
        ->and(AirQualityIndex::VeryPoor->value)->toBe(5)
        ->and(AirQualityIndex::from(1))->toBe(AirQualityIndex::Good)
        ->and(AirQualityIndex::from(5))->toBe(AirQualityIndex::VeryPoor);
});

it('throws on an index outside the documented 1-5 range', function () {
    expect(fn () => AirQualityIndex::from(0))->toThrow(ValueError::class);
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `vendor/bin/pest tests/Enums/AirQualityIndexTest.php`
Expected: FAIL — `Class "OpenWeatherMap\Enums\AirQualityIndex" not found`.

- [ ] **Step 3: Write minimal implementation**

Create `src/Enums/AirQualityIndex.php`:

```php
<?php

declare(strict_types=1);

namespace OpenWeatherMap\Enums;

/**
 * Air Quality Index (AQI) from the `main.aqi` field: a 1 (Good) to 5
 * (Very Poor) qualitative scale. Hydrated with `from()`, so an index outside
 * the documented range intentionally throws.
 *
 * @see https://openweathermap.org/api/air-pollution
 */
enum AirQualityIndex: int
{
    case Good = 1;
    case Fair = 2;
    case Moderate = 3;
    case Poor = 4;
    case VeryPoor = 5;
}
```

- [ ] **Step 4: Run test to verify it passes**

Run: `vendor/bin/pest tests/Enums/AirQualityIndexTest.php`
Expected: PASS (2 tests).

- [ ] **Step 5: Commit**

```bash
git add src/Enums/AirQualityIndex.php tests/Enums/AirQualityIndexTest.php
git commit -m "feat: add AirQualityIndex enum"
```

---

### Task 2: `AirComponents` DTO

**Files:**
- Create: `src/Data/AirComponents.php`
- Test: `tests/Data/AirComponentsTest.php`

**Interfaces:**
- Consumes: nothing.
- Produces: `AirComponents::fromArray(array<string, mixed>): self` with promoted `float` properties `carbonMonoxide, nitrogenMonoxide, nitrogenDioxide, ozone, sulphurDioxide, fineParticulateMatter, coarseParticulateMatter, ammonia`.

- [ ] **Step 1: Write the failing test**

Create `tests/Data/AirComponentsTest.php`:

```php
<?php

declare(strict_types=1);

use OpenWeatherMap\Data\AirComponents;

/**
 * @return array<string, mixed>
 */
function sampleComponents(): array
{
    return [
        'co' => 201.94,
        'no' => 0.01,
        'no2' => 0.77,
        'o3' => 68.66,
        'so2' => 0.64,
        'pm2_5' => 0.5,
        'pm10' => 0.54,
        'nh3' => 0.12,
    ];
}

it('hydrates all eight pollutant concentrations with full-English names', function () {
    $components = AirComponents::fromArray(sampleComponents());

    expect($components->carbonMonoxide)->toBe(201.94)
        ->and($components->nitrogenMonoxide)->toBe(0.01)
        ->and($components->nitrogenDioxide)->toBe(0.77)
        ->and($components->ozone)->toBe(68.66)
        ->and($components->sulphurDioxide)->toBe(0.64)
        ->and($components->fineParticulateMatter)->toBe(0.5)
        ->and($components->coarseParticulateMatter)->toBe(0.54)
        ->and($components->ammonia)->toBe(0.12);
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `vendor/bin/pest tests/Data/AirComponentsTest.php`
Expected: FAIL — `Class "OpenWeatherMap\Data\AirComponents" not found`.

- [ ] **Step 3: Write minimal implementation**

Create `src/Data/AirComponents.php`:

```php
<?php

declare(strict_types=1);

namespace OpenWeatherMap\Data;

/**
 * Pollutant concentrations from the `components` block of an air-pollution
 * reading. All values are in µg/m³.
 *
 * @see https://openweathermap.org/api/air-pollution
 */
final readonly class AirComponents
{
    /**
     * @param float $carbonMonoxide          Carbon monoxide (CO) concentration in µg/m³.
     * @param float $nitrogenMonoxide         Nitrogen monoxide (NO) concentration in µg/m³.
     * @param float $nitrogenDioxide          Nitrogen dioxide (NO2) concentration in µg/m³.
     * @param float $ozone                    Ozone (O3) concentration in µg/m³.
     * @param float $sulphurDioxide           Sulphur dioxide (SO2) concentration in µg/m³.
     * @param float $fineParticulateMatter    Fine particulate matter (PM2.5, ≤ 2.5 µm) in µg/m³.
     * @param float $coarseParticulateMatter  Coarse particulate matter (PM10, ≤ 10 µm) in µg/m³.
     * @param float $ammonia                  Ammonia (NH3) concentration in µg/m³.
     */
    public function __construct(
        public float $carbonMonoxide,
        public float $nitrogenMonoxide,
        public float $nitrogenDioxide,
        public float $ozone,
        public float $sulphurDioxide,
        public float $fineParticulateMatter,
        public float $coarseParticulateMatter,
        public float $ammonia,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            carbonMonoxide: (float) $data['co'],
            nitrogenMonoxide: (float) $data['no'],
            nitrogenDioxide: (float) $data['no2'],
            ozone: (float) $data['o3'],
            sulphurDioxide: (float) $data['so2'],
            fineParticulateMatter: (float) $data['pm2_5'],
            coarseParticulateMatter: (float) $data['pm10'],
            ammonia: (float) $data['nh3'],
        );
    }
}
```

- [ ] **Step 4: Run test to verify it passes**

Run: `vendor/bin/pest tests/Data/AirComponentsTest.php`
Expected: PASS (1 test).

- [ ] **Step 5: Commit**

```bash
git add src/Data/AirComponents.php tests/Data/AirComponentsTest.php
git commit -m "feat: add AirComponents DTO"
```

---

### Task 3: `AirPollutionItem` DTO

**Files:**
- Create: `src/Data/AirPollutionItem.php`
- Test: `tests/Data/AirPollutionItemTest.php`

**Interfaces:**
- Consumes: `AirQualityIndex::from(int)` (Task 1), `AirComponents::fromArray(array)` (Task 2).
- Produces: `AirPollutionItem::fromArray(array<string, mixed>): self` with promoted properties `AirQualityIndex $airQualityIndex`, `AirComponents $components`, `DateTimeImmutable $dateTime`.

- [ ] **Step 1: Write the failing test**

Create `tests/Data/AirPollutionItemTest.php`:

```php
<?php

declare(strict_types=1);

use OpenWeatherMap\Data\AirComponents;
use OpenWeatherMap\Data\AirPollutionItem;
use OpenWeatherMap\Enums\AirQualityIndex;

/**
 * @return array<string, mixed>
 */
function sampleAirPollutionItem(): array
{
    return [
        'main' => ['aqi' => 2],
        'components' => [
            'co' => 201.94,
            'no' => 0.01,
            'no2' => 0.77,
            'o3' => 68.66,
            'so2' => 0.64,
            'pm2_5' => 0.5,
            'pm10' => 0.54,
            'nh3' => 0.12,
        ],
        'dt' => 1605182400,
    ];
}

it('hydrates an air-pollution reading, enriching aqi and the timestamp', function () {
    $item = AirPollutionItem::fromArray(sampleAirPollutionItem());

    expect($item->airQualityIndex)->toBe(AirQualityIndex::Fair)
        ->and($item->components)->toBeInstanceOf(AirComponents::class)
        ->and($item->components->carbonMonoxide)->toBe(201.94)
        ->and($item->dateTime)->toBeInstanceOf(DateTimeImmutable::class)
        ->and($item->dateTime->getTimestamp())->toBe(1605182400)
        ->and($item->dateTime->getTimezone()->getName())->toBe('UTC');
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `vendor/bin/pest tests/Data/AirPollutionItemTest.php`
Expected: FAIL — `Class "OpenWeatherMap\Data\AirPollutionItem" not found`.

- [ ] **Step 3: Write minimal implementation**

Create `src/Data/AirPollutionItem.php`:

```php
<?php

declare(strict_types=1);

namespace OpenWeatherMap\Data;

use DateTimeImmutable;
use DateTimeZone;
use OpenWeatherMap\Enums\AirQualityIndex;

/**
 * A single air-pollution reading: the air quality index, the pollutant
 * concentrations, and the time the data was measured.
 *
 * The API's single-field `main` block (`{ "aqi": N }`) is flattened directly
 * into `airQualityIndex`.
 *
 * @see https://openweathermap.org/api/air-pollution
 */
final readonly class AirPollutionItem
{
    /**
     * @param AirQualityIndex   $airQualityIndex  Air Quality Index (1 Good – 5 Very Poor).
     * @param AirComponents     $components        Pollutant concentrations (µg/m³).
     * @param DateTimeImmutable $dateTime          Time of the measurement (UTC).
     */
    public function __construct(
        public AirQualityIndex $airQualityIndex,
        public AirComponents $components,
        public DateTimeImmutable $dateTime,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        /** @var array<string, mixed> $main */
        $main = $data['main'];
        /** @var array<string, mixed> $components */
        $components = $data['components'];

        return new self(
            airQualityIndex: AirQualityIndex::from((int) $main['aqi']),
            components: AirComponents::fromArray($components),
            dateTime: new DateTimeImmutable('@' . (int) $data['dt'])->setTimezone(new DateTimeZone('UTC')),
        );
    }
}
```

- [ ] **Step 4: Run test to verify it passes**

Run: `vendor/bin/pest tests/Data/AirPollutionItemTest.php`
Expected: PASS (1 test).

- [ ] **Step 5: Commit**

```bash
git add src/Data/AirPollutionItem.php tests/Data/AirPollutionItemTest.php
git commit -m "feat: add AirPollutionItem DTO"
```

---

### Task 4: `AirPollutionResponse` DTO + fixtures

**Files:**
- Create: `src/Data/AirPollutionResponse.php`
- Create: `tests/Fixtures/air-pollution.json`
- Create: `tests/Fixtures/air-pollution-forecast.json`
- Test: `tests/Data/AirPollutionResponseTest.php`

**Interfaces:**
- Consumes: `Coordinates::fromArray(array)` (existing DTO), `AirPollutionItem::fromArray(array)` (Task 3).
- Produces: `AirPollutionResponse::fromArray(array<string, mixed>): self` with promoted `Coordinates $coordinates` and `list<AirPollutionItem> $list`.

- [ ] **Step 1: Create the fixtures**

Create `tests/Fixtures/air-pollution.json`:

```json
{
    "coord": {
        "lon": 13.2731,
        "lat": 52.4124
    },
    "list": [
        {
            "main": {
                "aqi": 2
            },
            "components": {
                "co": 201.94,
                "no": 0.01,
                "no2": 0.77,
                "o3": 68.66,
                "so2": 0.64,
                "pm2_5": 0.5,
                "pm10": 0.54,
                "nh3": 0.12
            },
            "dt": 1605182400
        }
    ]
}
```

Create `tests/Fixtures/air-pollution-forecast.json`:

```json
{
    "coord": {
        "lon": 13.2731,
        "lat": 52.4124
    },
    "list": [
        {
            "main": {
                "aqi": 2
            },
            "components": {
                "co": 201.94,
                "no": 0.01,
                "no2": 0.77,
                "o3": 68.66,
                "so2": 0.64,
                "pm2_5": 0.5,
                "pm10": 0.54,
                "nh3": 0.12
            },
            "dt": 1605182400
        },
        {
            "main": {
                "aqi": 3
            },
            "components": {
                "co": 231.31,
                "no": 0.02,
                "no2": 0.9,
                "o3": 70.44,
                "so2": 0.71,
                "pm2_5": 0.63,
                "pm10": 0.69,
                "nh3": 0.14
            },
            "dt": 1605186000
        }
    ]
}
```

- [ ] **Step 2: Write the failing test**

Create `tests/Data/AirPollutionResponseTest.php`:

```php
<?php

declare(strict_types=1);

use OpenWeatherMap\Data\AirPollutionItem;
use OpenWeatherMap\Data\AirPollutionResponse;
use OpenWeatherMap\Enums\AirQualityIndex;

it('hydrates the full air-pollution envelope from a fixture', function () {
    $response = AirPollutionResponse::fromArray(loadFixture('air-pollution.json'));

    expect($response->coordinates->latitude)->toBe(52.4124)
        ->and($response->coordinates->longitude)->toBe(13.2731)
        ->and($response->list)->toHaveCount(1)
        ->and($response->list[0])->toBeInstanceOf(AirPollutionItem::class)
        ->and($response->list[0]->airQualityIndex)->toBe(AirQualityIndex::Fair)
        ->and($response->list[0]->components->ozone)->toBe(68.66);
});

it('hydrates every entry of a multi-item forecast envelope', function () {
    $response = AirPollutionResponse::fromArray(loadFixture('air-pollution-forecast.json'));

    expect($response->list)->toHaveCount(2)
        ->and($response->list[1]->airQualityIndex)->toBe(AirQualityIndex::Moderate)
        ->and($response->list[1]->dateTime->getTimestamp())->toBe(1605186000);
});
```

- [ ] **Step 3: Run test to verify it fails**

Run: `vendor/bin/pest tests/Data/AirPollutionResponseTest.php`
Expected: FAIL — `Class "OpenWeatherMap\Data\AirPollutionResponse" not found`.

- [ ] **Step 4: Write minimal implementation**

Create `src/Data/AirPollutionResponse.php`:

```php
<?php

declare(strict_types=1);

namespace OpenWeatherMap\Data;

/**
 * The envelope returned by both air-pollution endpoints (`/data/2.5/air_pollution`
 * and `/data/2.5/air_pollution/forecast`): the queried coordinates and a list of
 * readings. The current endpoint returns one entry; the forecast endpoint returns
 * many (hourly).
 *
 * @see https://openweathermap.org/api/air-pollution
 */
final readonly class AirPollutionResponse
{
    /**
     * @param Coordinates            $coordinates  Geographic coordinates of the location.
     * @param list<AirPollutionItem> $list         Air-pollution readings.
     */
    public function __construct(
        public Coordinates $coordinates,
        public array $list,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        /** @var array<string, mixed> $coord */
        $coord = $data['coord'];
        /** @var list<array<string, mixed>> $list */
        $list = $data['list'];

        return new self(
            coordinates: Coordinates::fromArray($coord),
            list: array_map(AirPollutionItem::fromArray(...), $list),
        );
    }
}
```

- [ ] **Step 5: Run test to verify it passes**

Run: `vendor/bin/pest tests/Data/AirPollutionResponseTest.php`
Expected: PASS (2 tests).

- [ ] **Step 6: Commit**

```bash
git add src/Data/AirPollutionResponse.php tests/Data/AirPollutionResponseTest.php tests/Fixtures/air-pollution.json tests/Fixtures/air-pollution-forecast.json
git commit -m "feat: add AirPollutionResponse DTO and fixtures"
```

---

### Task 5: `CurrentAirPollutionRequest`

**Files:**
- Create: `src/Http/Requests/CurrentAirPollutionRequest.php`
- Test: `tests/Http/CurrentAirPollutionRequestTest.php`

**Interfaces:**
- Consumes: `AirPollutionResponse::fromArray(array)` (Task 4), `AirPollutionItem` (Task 3).
- Produces: `new CurrentAirPollutionRequest(float $latitude, float $longitude)`; `resolveEndpoint(): '/data/2.5/air_pollution'`; `createDtoFromResponse(Response): ?AirPollutionItem`.

- [ ] **Step 1: Write the failing test**

Create `tests/Http/CurrentAirPollutionRequestTest.php`:

```php
<?php

declare(strict_types=1);

use OpenWeatherMap\Http\Requests\CurrentAirPollutionRequest;

it('targets the current air-pollution endpoint with only coordinates', function () {
    $request = new CurrentAirPollutionRequest(52.4124, 13.2731);

    expect($request->resolveEndpoint())->toBe('/data/2.5/air_pollution')
        ->and($request->query()->all())->toBe([
            'lat' => 52.4124,
            'lon' => 13.2731,
        ]);
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `vendor/bin/pest tests/Http/CurrentAirPollutionRequestTest.php`
Expected: FAIL — `Class "OpenWeatherMap\Http\Requests\CurrentAirPollutionRequest" not found`.

- [ ] **Step 3: Write minimal implementation**

Create `src/Http/Requests/CurrentAirPollutionRequest.php`:

```php
<?php

declare(strict_types=1);

namespace OpenWeatherMap\Http\Requests;

use OpenWeatherMap\Data\AirPollutionItem;
use OpenWeatherMap\Data\AirPollutionResponse;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * GET the current air pollution for a pair of coordinates.
 *
 * The endpoint returns an envelope whose `list` holds a single reading; this
 * request unwraps it to that one {@see AirPollutionItem}.
 *
 * @see https://openweathermap.org/api/air-pollution
 */
final class CurrentAirPollutionRequest extends Request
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
        return '/data/2.5/air_pollution';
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

    public function createDtoFromResponse(Response $response): ?AirPollutionItem
    {
        if (! $response->successful()) {
            return null;
        }

        /** @var array<string, mixed> $data */
        $data = $response->json();

        return AirPollutionResponse::fromArray($data)->list[0] ?? null;
    }
}
```

- [ ] **Step 4: Run test to verify it passes**

Run: `vendor/bin/pest tests/Http/CurrentAirPollutionRequestTest.php`
Expected: PASS (1 test).

- [ ] **Step 5: Commit**

```bash
git add src/Http/Requests/CurrentAirPollutionRequest.php tests/Http/CurrentAirPollutionRequestTest.php
git commit -m "feat: add CurrentAirPollutionRequest"
```

---

### Task 6: `ForecastAirPollutionRequest`

**Files:**
- Create: `src/Http/Requests/ForecastAirPollutionRequest.php`
- Test: `tests/Http/ForecastAirPollutionRequestTest.php`

**Interfaces:**
- Consumes: `AirPollutionResponse::fromArray(array)` (Task 4).
- Produces: `new ForecastAirPollutionRequest(float $latitude, float $longitude)`; `resolveEndpoint(): '/data/2.5/air_pollution/forecast'`; `createDtoFromResponse(Response): ?AirPollutionResponse`.

- [ ] **Step 1: Write the failing test**

Create `tests/Http/ForecastAirPollutionRequestTest.php`:

```php
<?php

declare(strict_types=1);

use OpenWeatherMap\Http\Requests\ForecastAirPollutionRequest;

it('targets the forecast air-pollution endpoint with only coordinates', function () {
    $request = new ForecastAirPollutionRequest(52.4124, 13.2731);

    expect($request->resolveEndpoint())->toBe('/data/2.5/air_pollution/forecast')
        ->and($request->query()->all())->toBe([
            'lat' => 52.4124,
            'lon' => 13.2731,
        ]);
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `vendor/bin/pest tests/Http/ForecastAirPollutionRequestTest.php`
Expected: FAIL — `Class "OpenWeatherMap\Http\Requests\ForecastAirPollutionRequest" not found`.

- [ ] **Step 3: Write minimal implementation**

Create `src/Http/Requests/ForecastAirPollutionRequest.php`:

```php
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
```

- [ ] **Step 4: Run test to verify it passes**

Run: `vendor/bin/pest tests/Http/ForecastAirPollutionRequestTest.php`
Expected: PASS (1 test).

- [ ] **Step 5: Commit**

```bash
git add src/Http/Requests/ForecastAirPollutionRequest.php tests/Http/ForecastAirPollutionRequestTest.php
git commit -m "feat: add ForecastAirPollutionRequest"
```

---

### Task 7: `Client` methods

**Files:**
- Modify: `src/Client.php`
- Test: `tests/ClientTest.php` (append)

**Interfaces:**
- Consumes: `CurrentAirPollutionRequest` (Task 5), `ForecastAirPollutionRequest` (Task 6), `AirPollutionItem` (Task 3), `AirPollutionResponse` (Task 4).
- Produces: `Client::currentAirPollution(float, float): ?AirPollutionItem`, `Client::forecastAirPollution(float, float): ?AirPollutionResponse`.

- [ ] **Step 1: Write the failing tests**

Append to `tests/ClientTest.php`. First add these imports after the existing `use OpenWeatherMap\Data\...;` lines:

```php
use OpenWeatherMap\Data\AirPollutionItem;
use OpenWeatherMap\Data\AirPollutionResponse;
use OpenWeatherMap\Http\Requests\CurrentAirPollutionRequest;
use OpenWeatherMap\Http\Requests\ForecastAirPollutionRequest;
```

Then append these tests at the end of the file:

```php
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
```

- [ ] **Step 2: Run tests to verify they fail**

Run: `vendor/bin/pest tests/ClientTest.php`
Expected: FAIL — `Call to undefined method OpenWeatherMap\Client::currentAirPollution()`.

- [ ] **Step 3: Write the implementation**

In `src/Client.php`, add these imports to the existing `use` block (keep alphabetical-ish grouping consistent with the file):

```php
use OpenWeatherMap\Data\AirPollutionItem;
use OpenWeatherMap\Data\AirPollutionResponse;
use OpenWeatherMap\Http\Requests\CurrentAirPollutionRequest;
use OpenWeatherMap\Http\Requests\ForecastAirPollutionRequest;
```

Then add these two methods to the `Client` class (place them after `currentWeather()`):

```php
    /**
     * Fetch the current air pollution for a pair of coordinates.
     *
     * The endpoint returns a single reading; this unwraps it to one
     * {@see AirPollutionItem}. Returns null on any non-2xx response; use the
     * `$connector` property to obtain the raw response when the failure reason
     * is needed.
     */
    public function currentAirPollution(float $latitude, float $longitude): ?AirPollutionItem
    {
        $dto = $this->connector
            ->send(new CurrentAirPollutionRequest($latitude, $longitude))
            ->dto();

        return $dto instanceof AirPollutionItem ? $dto : null;
    }

    /**
     * Fetch the hourly air-pollution forecast for a pair of coordinates.
     *
     * Returns null on any non-2xx response; use the `$connector` property to
     * obtain the raw response when the failure reason is needed.
     */
    public function forecastAirPollution(float $latitude, float $longitude): ?AirPollutionResponse
    {
        $dto = $this->connector
            ->send(new ForecastAirPollutionRequest($latitude, $longitude))
            ->dto();

        return $dto instanceof AirPollutionResponse ? $dto : null;
    }
```

- [ ] **Step 4: Run tests to verify they pass**

Run: `vendor/bin/pest tests/ClientTest.php`
Expected: PASS (all tests, including the 4 new ones).

- [ ] **Step 5: Commit**

```bash
git add src/Client.php tests/ClientTest.php
git commit -m "feat: add currentAirPollution() and forecastAirPollution() to Client"
```

---

### Task 8: Quality gates + documentation

**Files:**
- Modify: `CLAUDE.md`

**Interfaces:**
- Consumes: everything from Tasks 1–7.
- Produces: nothing (docs + verification only).

- [ ] **Step 1: Run the full test suite**

Run: `vendor/bin/pest`
Expected: all green, output pristine (no risky/skipped warnings).

- [ ] **Step 2: Run PHPStan**

Run: `vendor/bin/phpstan analyse`
Expected: `[OK] No errors`. If an error appears, fix the cause at the source (usually a missing cast or a too-loose array-shape annotation) — do NOT lower the level or add ignores.

- [ ] **Step 3: Run Pint and Rector**

Run: `vendor/bin/pint --test`
Expected: PASS. If it reports issues, run `vendor/bin/pint` to fix, then re-run `--test`.

Run: `vendor/bin/rector process --dry-run`
Expected: no changes suggested. If it suggests changes, run `vendor/bin/rector process`, review the diff, and re-run the dry run.

- [ ] **Step 4: Update `CLAUDE.md`**

Make three edits to `CLAUDE.md`:

1. In the **"Attribute naming"** rename table, add the four new pollutant renames (append rows to the existing table):

```markdown
| `co` | `carbonMonoxide` | | `so2` | `sulphurDioxide` |
| `no` | `nitrogenMonoxide` | | `pm2_5` | `fineParticulateMatter` |
| `no2` | `nitrogenDioxide` | | `pm10` | `coarseParticulateMatter` |
| `o3` | `ozone` | | `nh3` | `ammonia` |
```

2. In the **"Light enrichment"** list, add a bullet after the `AccumulationPeriod` one:

```markdown
- `main.aqi` becomes the `OpenWeatherMap\Enums\AirQualityIndex` enum (`from()` —
  intentionally throws on a value outside 1–5).
```

3. In the **Units reference** table, add two rows:

```markdown
| `co`, `no`, `no2`, `o3`, `so2`, `pm2_5`, `pm10`, `nh3` (pollutant concentrations) | µg/m³ |
| `airQualityIndex` | index 1 (Good) – 5 (Very Poor) |
```

- [ ] **Step 5: Final full-suite verification**

Run: `vendor/bin/pest && vendor/bin/phpstan analyse && vendor/bin/pint --test && vendor/bin/rector process --dry-run`
Expected: all four green.

- [ ] **Step 6: Commit**

```bash
git add CLAUDE.md
git commit -m "docs: document the Air Pollution API in CLAUDE.md"
```

---

## Notes for the implementer

- **The API takes no `units`/`lang` parameters** — the request classes deliberately have only `$latitude`/`$longitude`. Do not add options.
- **Nothing in the response is nullable** — no `isset()` guards or `null` defaults, unlike the weather DTOs.
- **`main.aqi` is flattened** into `AirPollutionItem::$airQualityIndex`; there is intentionally no `Main` DTO for air pollution.
- **The current request unwraps `list[0]`**, so `Client::currentAirPollution()` returns `?AirPollutionItem`; the forecast request/method returns the full `?AirPollutionResponse`.
- The `forecast-401.json` fixture already exists and is reused for the failure-path Client tests.
