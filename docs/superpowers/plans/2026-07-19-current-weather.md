# Current Weather API Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Add `Client::currentWeather(lat, lon)` returning a typed `CurrentWeatherResponse` for the OpenWeatherMap `/data/2.5/weather` endpoint, and consolidate the forecast/current rain shapes behind one `AccumulationPeriod` enum.

**Architecture:** Mirror the existing forecast HTTP + DTO stack. A new Saloon `CurrentWeatherRequest` hits `/data/2.5/weather`; its `createDtoFromResponse()` builds `CurrentWeatherResponse::fromArray()`, which reuses the shared `Coordinates`/`Weather`/`MainWeather`/`Wind`/`Clouds` DTOs and adds `CurrentSys`, `Rain`, `Snow`. The forecast `Rain` DTO is reworked (pre-release breaking change) so `Rain`/`Snow` carry an `AccumulationPeriod` enum (`1h`/`3h`) plus a `volume` float, serving both endpoints.

**Tech Stack:** PHP 8.5, Saloon 4 (HTTP), Pest 4 (tests), PHPStan 2 (level 8), Pint (PSR-12), Rector 2.

## Global Constraints

- PHP `>=8.5`. Every PHP file starts with `declare(strict_types=1);`.
- PSR-4: `OpenWeatherMap\` → `src/`. DTOs in `src/Data` (`OpenWeatherMap\Data`), enums in `src/Enums` (`OpenWeatherMap\Enums`).
- DTOs are `final readonly class` with constructor property promotion and a static `fromArray(array $data): self`. **Explicit scalar cast on every value** read from `$data` (`(int)`, `(float)`, `(string)`). `fromArray` carries `/** @param array<string, mixed> $data */`; narrow nested arrays with a local `/** @var array<string, mixed> $x */` before passing to a child factory.
- JSON keys read inside `fromArray()` are the raw API keys and must not change. Only PHP property names use full domain English.
- Unix timestamps → `new DateTimeImmutable('@' . $unix)->setTimezone(new DateTimeZone('UTC'))`.
- Nullable fields the API omits: `null` default + `isset()` guard in the factory.
- Tests: Pest 4, use `loadFixture(string): array` (not `fixture()`). `fromArray` test inputs are JSON-shaped (raw snake_case keys); assertions use full property names.
- Quality gate — all must stay green, no lowering PHPStan level / baseline / `@phpstan-ignore`:
  - `vendor/bin/pest` → all green, output pristine
  - `vendor/bin/phpstan analyse` → `[OK] No errors` at level 8
  - `vendor/bin/pint --test` → PSR-12 clean
  - `vendor/bin/rector process --dry-run` → no changes

**Spec:** `docs/superpowers/specs/2026-07-19-current-weather-design.md`

---

### Task 1: `AccumulationPeriod` enum

**Files:**
- Create: `src/Enums/AccumulationPeriod.php`
- Test: `tests/Enums/AccumulationPeriodTest.php`

**Interfaces:**
- Produces: `OpenWeatherMap\Enums\AccumulationPeriod` (backed string enum), cases `OneHour = '1h'`, `ThreeHour = '3h'`. Consumed by `Rain` (Task 2) and `Snow` (Task 3).

- [ ] **Step 1: Write the failing test**

Create `tests/Enums/AccumulationPeriodTest.php`:

```php
<?php

declare(strict_types=1);

use OpenWeatherMap\Enums\AccumulationPeriod;

it('maps rain/snow block keys to their accumulation window', function () {
    expect(AccumulationPeriod::OneHour->value)->toBe('1h')
        ->and(AccumulationPeriod::ThreeHour->value)->toBe('3h')
        ->and(AccumulationPeriod::from('1h'))->toBe(AccumulationPeriod::OneHour)
        ->and(AccumulationPeriod::from('3h'))->toBe(AccumulationPeriod::ThreeHour);
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `vendor/bin/pest tests/Enums/AccumulationPeriodTest.php`
Expected: FAIL — `Class "OpenWeatherMap\Enums\AccumulationPeriod" not found`.

- [ ] **Step 3: Write the enum**

Create `src/Enums/AccumulationPeriod.php`:

```php
<?php

declare(strict_types=1);

namespace OpenWeatherMap\Enums;

/**
 * The accumulation window a precipitation volume (rain/snow) is measured over.
 *
 * The forecast endpoint reports the `3h` window; the current-weather endpoint
 * reports the `1h` window. The enum bridges the raw block key to a typed value.
 *
 * @see https://openweathermap.org/api/current?collection=current_forecast
 */
enum AccumulationPeriod: string
{
    case OneHour = '1h';
    case ThreeHour = '3h';
}
```

- [ ] **Step 4: Run test to verify it passes**

Run: `vendor/bin/pest tests/Enums/AccumulationPeriodTest.php`
Expected: PASS.

- [ ] **Step 5: Run the full quality gate**

Run: `vendor/bin/pest && vendor/bin/phpstan analyse && vendor/bin/pint --test && vendor/bin/rector process --dry-run`
Expected: all green; PHPStan `[OK] No errors`.

- [ ] **Step 6: Commit**

```bash
git add src/Enums/AccumulationPeriod.php tests/Enums/AccumulationPeriodTest.php
git commit -m "feat: add AccumulationPeriod enum"
```

---

### Task 2: Rework `Rain` DTO onto `AccumulationPeriod`

Reworks the existing `Rain` DTO from `float $threeHour` to `{ AccumulationPeriod $accumulationPeriod, float $volume }`. This breaks the three existing tests that read `->threeHour`; all are updated in this same commit so the suite stays green.

**Files:**
- Modify: `src/Data/Rain.php` (full rewrite)
- Modify: `tests/Data/RainTest.php`
- Modify: `tests/Data/ForecastItemTest.php:64-65`
- Modify: `tests/Data/ForecastResponseTest.php:30-31`

**Interfaces:**
- Consumes: `OpenWeatherMap\Enums\AccumulationPeriod` (Task 1).
- Produces: `OpenWeatherMap\Data\Rain` with public `AccumulationPeriod $accumulationPeriod`, `float $volume`; static `Rain::fromArray(array $data): self` reading a single-key block (`1h`/`3h`). Consumed by `ForecastItem` (unchanged code) and `CurrentWeatherResponse` (Task 5).

- [ ] **Step 1: Update `RainTest` to the new shape (failing test)**

Replace the body of `tests/Data/RainTest.php`:

```php
<?php

declare(strict_types=1);

use OpenWeatherMap\Data\Rain;
use OpenWeatherMap\Enums\AccumulationPeriod;

it('hydrates rain from the 3h key', function () {
    $rain = Rain::fromArray(['3h' => 0.48]);

    expect($rain->accumulationPeriod)->toBe(AccumulationPeriod::ThreeHour)
        ->and($rain->volume)->toBe(0.48);
});

it('hydrates rain from the 1h key', function () {
    $rain = Rain::fromArray(['1h' => 3.16]);

    expect($rain->accumulationPeriod)->toBe(AccumulationPeriod::OneHour)
        ->and($rain->volume)->toBe(3.16);
});
```

- [ ] **Step 2: Run the test to verify it fails**

Run: `vendor/bin/pest tests/Data/RainTest.php`
Expected: FAIL — `Rain::$accumulationPeriod` / `$volume` do not exist (or a type error on the old constructor).

- [ ] **Step 3: Rewrite the `Rain` DTO**

Replace `src/Data/Rain.php` entirely:

```php
<?php

declare(strict_types=1);

namespace OpenWeatherMap\Data;

use OpenWeatherMap\Enums\AccumulationPeriod;

/**
 * Precipitation (rain) volume over a fixed accumulation window.
 *
 * The single block key (`1h` or `3h`) becomes the {@see AccumulationPeriod};
 * the value under it becomes the volume in millimetres.
 *
 * @see https://openweathermap.org/api/current?collection=current_forecast
 */
final readonly class Rain
{
    /**
     * @param AccumulationPeriod $accumulationPeriod  The window the volume is measured over (1h or 3h).
     * @param float              $volume              Rain volume over the window, in millimetres.
     */
    public function __construct(
        public AccumulationPeriod $accumulationPeriod,
        public float $volume,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $key = (string) array_key_first($data);

        return new self(
            accumulationPeriod: AccumulationPeriod::from($key),
            volume: (float) $data[$key],
        );
    }
}
```

- [ ] **Step 4: Update the two forecast tests that read `->threeHour`**

In `tests/Data/ForecastItemTest.php`, replace lines 64-65 (the `with rain` assertion):

```php
    expect($item->rain)->toBeInstanceOf(Rain::class)
        ->and($item->rain?->accumulationPeriod)->toBe(AccumulationPeriod::ThreeHour)
        ->and($item->rain?->volume)->toBe(0.48);
```

Add the enum import near the other `use` lines at the top of `tests/Data/ForecastItemTest.php`:

```php
use OpenWeatherMap\Enums\AccumulationPeriod;
```

In `tests/Data/ForecastResponseTest.php`, replace lines 30-31 (the rain assertion on `list[9]`):

```php
    expect($response->list[9]->rain)->not->toBeNull()
        ->and($response->list[9]->rain?->volume)->toBe(0.48);
```

- [ ] **Step 5: Run the affected tests to verify they pass**

Run: `vendor/bin/pest tests/Data/RainTest.php tests/Data/ForecastItemTest.php tests/Data/ForecastResponseTest.php`
Expected: PASS. (`ForecastItem` source code is unchanged — its `rain()` helper still returns `Rain::fromArray(...)`.)

- [ ] **Step 6: Run the full quality gate**

Run: `vendor/bin/pest && vendor/bin/phpstan analyse && vendor/bin/pint --test && vendor/bin/rector process --dry-run`
Expected: all green; PHPStan `[OK] No errors`.

- [ ] **Step 7: Commit**

```bash
git add src/Data/Rain.php tests/Data/RainTest.php tests/Data/ForecastItemTest.php tests/Data/ForecastResponseTest.php
git commit -m "refactor!: rework Rain onto AccumulationPeriod + volume"
```

---

### Task 3: `Snow` DTO

**Files:**
- Create: `src/Data/Snow.php`
- Test: `tests/Data/SnowTest.php`

**Interfaces:**
- Consumes: `OpenWeatherMap\Enums\AccumulationPeriod` (Task 1).
- Produces: `OpenWeatherMap\Data\Snow` with public `AccumulationPeriod $accumulationPeriod`, `float $volume`; static `Snow::fromArray(array $data): self`. Consumed by `CurrentWeatherResponse` (Task 5).

- [ ] **Step 1: Write the failing test**

Create `tests/Data/SnowTest.php`:

```php
<?php

declare(strict_types=1);

use OpenWeatherMap\Data\Snow;
use OpenWeatherMap\Enums\AccumulationPeriod;

it('hydrates snow from the 1h key', function () {
    $snow = Snow::fromArray(['1h' => 0.21]);

    expect($snow->accumulationPeriod)->toBe(AccumulationPeriod::OneHour)
        ->and($snow->volume)->toBe(0.21);
});

it('hydrates snow from the 3h key', function () {
    $snow = Snow::fromArray(['3h' => 0.9]);

    expect($snow->accumulationPeriod)->toBe(AccumulationPeriod::ThreeHour)
        ->and($snow->volume)->toBe(0.9);
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `vendor/bin/pest tests/Data/SnowTest.php`
Expected: FAIL — `Class "OpenWeatherMap\Data\Snow" not found`.

- [ ] **Step 3: Write the `Snow` DTO**

Create `src/Data/Snow.php`:

```php
<?php

declare(strict_types=1);

namespace OpenWeatherMap\Data;

use OpenWeatherMap\Enums\AccumulationPeriod;

/**
 * Precipitation (snow) volume over a fixed accumulation window.
 *
 * The single block key (`1h` or `3h`) becomes the {@see AccumulationPeriod};
 * the value under it becomes the volume in millimetres.
 *
 * @see https://openweathermap.org/api/current?collection=current_forecast
 */
final readonly class Snow
{
    /**
     * @param AccumulationPeriod $accumulationPeriod  The window the volume is measured over (1h or 3h).
     * @param float              $volume              Snow volume over the window, in millimetres.
     */
    public function __construct(
        public AccumulationPeriod $accumulationPeriod,
        public float $volume,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $key = (string) array_key_first($data);

        return new self(
            accumulationPeriod: AccumulationPeriod::from($key),
            volume: (float) $data[$key],
        );
    }
}
```

- [ ] **Step 4: Run test to verify it passes**

Run: `vendor/bin/pest tests/Data/SnowTest.php`
Expected: PASS.

- [ ] **Step 5: Run the full quality gate**

Run: `vendor/bin/pest && vendor/bin/phpstan analyse && vendor/bin/pint --test && vendor/bin/rector process --dry-run`
Expected: all green.

- [ ] **Step 6: Commit**

```bash
git add src/Data/Snow.php tests/Data/SnowTest.php
git commit -m "feat: add Snow DTO"
```

---

### Task 4: `CurrentSys` DTO

**Files:**
- Create: `src/Data/CurrentSys.php`
- Test: `tests/Data/CurrentSysTest.php`

**Interfaces:**
- Produces: `OpenWeatherMap\Data\CurrentSys` with public `?int $type`, `?int $id`, `?string $country`, `DateTimeImmutable $sunrise`, `DateTimeImmutable $sunset`; static `CurrentSys::fromArray(array $data): self`. Consumed by `CurrentWeatherResponse` (Task 5).

- [ ] **Step 1: Write the failing test**

Create `tests/Data/CurrentSysTest.php`:

```php
<?php

declare(strict_types=1);

use OpenWeatherMap\Data\CurrentSys;

/**
 * @return array<string, mixed>
 */
function sampleSys(): array
{
    return [
        'type' => 2,
        'id' => 2011538,
        'country' => 'DE',
        'sunrise' => 1661834187,
        'sunset' => 1661882248,
    ];
}

it('hydrates a full current-weather sys block', function () {
    $sys = CurrentSys::fromArray(sampleSys());

    expect($sys->type)->toBe(2)
        ->and($sys->id)->toBe(2011538)
        ->and($sys->country)->toBe('DE')
        ->and($sys->sunrise)->toBeInstanceOf(DateTimeImmutable::class)
        ->and($sys->sunrise->getTimestamp())->toBe(1661834187)
        ->and($sys->sunrise->getTimezone()->getName())->toBe('UTC')
        ->and($sys->sunset->getTimestamp())->toBe(1661882248);
});

it('leaves type, id and country null when the station omits them', function () {
    $data = sampleSys();
    unset($data['type'], $data['id'], $data['country']);

    $sys = CurrentSys::fromArray($data);

    expect($sys->type)->toBeNull()
        ->and($sys->id)->toBeNull()
        ->and($sys->country)->toBeNull()
        ->and($sys->sunset->getTimestamp())->toBe(1661882248);
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `vendor/bin/pest tests/Data/CurrentSysTest.php`
Expected: FAIL — `Class "OpenWeatherMap\Data\CurrentSys" not found`.

- [ ] **Step 3: Write the `CurrentSys` DTO**

Create `src/Data/CurrentSys.php`:

```php
<?php

declare(strict_types=1);

namespace OpenWeatherMap\Data;

use DateTimeImmutable;
use DateTimeZone;

/**
 * System (internal) fields for a current-weather response.
 *
 * Distinct from the forecast {@see Sys} (which carries only the part of day):
 * the current-weather `sys` block reports station metadata plus sunrise/sunset.
 *
 * @see https://openweathermap.org/api/current?collection=current_forecast
 */
final readonly class CurrentSys
{
    /**
     * @param int|null          $type     Internal parameter used by OpenWeatherMap, when reported.
     * @param int|null          $id       Internal station id used by OpenWeatherMap, when reported.
     * @param string|null       $country  Country code (ISO 3166, e.g. "DE"), when reported.
     * @param DateTimeImmutable $sunrise  Sunrise time (UTC).
     * @param DateTimeImmutable $sunset   Sunset time (UTC).
     */
    public function __construct(
        public ?int $type,
        public ?int $id,
        public ?string $country,
        public DateTimeImmutable $sunrise,
        public DateTimeImmutable $sunset,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            type: isset($data['type']) ? (int) $data['type'] : null,
            id: isset($data['id']) ? (int) $data['id'] : null,
            country: isset($data['country']) ? (string) $data['country'] : null,
            sunrise: self::timestamp((int) $data['sunrise']),
            sunset: self::timestamp((int) $data['sunset']),
        );
    }

    private static function timestamp(int $unix): DateTimeImmutable
    {
        return new DateTimeImmutable('@' . $unix)->setTimezone(new DateTimeZone('UTC'));
    }
}
```

- [ ] **Step 4: Run test to verify it passes**

Run: `vendor/bin/pest tests/Data/CurrentSysTest.php`
Expected: PASS.

- [ ] **Step 5: Run the full quality gate**

Run: `vendor/bin/pest && vendor/bin/phpstan analyse && vendor/bin/pint --test && vendor/bin/rector process --dry-run`
Expected: all green.

- [ ] **Step 6: Commit**

```bash
git add src/Data/CurrentSys.php tests/Data/CurrentSysTest.php
git commit -m "feat: add CurrentSys DTO"
```

---

### Task 5: `CurrentWeatherResponse` DTO + fixture

**Files:**
- Create: `src/Data/CurrentWeatherResponse.php`
- Create: `tests/Fixtures/current-weather.json`
- Test: `tests/Data/CurrentWeatherResponseTest.php`

**Interfaces:**
- Consumes: `Coordinates`, `Weather`, `MainWeather`, `Wind`, `Clouds` (existing), `CurrentSys` (Task 4), `Rain` (Task 2), `Snow` (Task 3).
- Produces: `OpenWeatherMap\Data\CurrentWeatherResponse` with public `Coordinates $coordinates`, `list<Weather> $weather`, `string $base`, `MainWeather $main`, `Wind $wind`, `Clouds $clouds`, `DateTimeImmutable $dateTime`, `CurrentSys $sys`, `int $timezone`, `int $id`, `string $name`, `string $statusCode`, `?int $visibility`, `?Rain $rain`, `?Snow $snow`; static `CurrentWeatherResponse::fromArray(array $data): self`. Consumed by `CurrentWeatherRequest` (Task 6) and `Client` (Task 7).

- [ ] **Step 1: Create the fixture**

Create `tests/Fixtures/current-weather.json`:

```json
{
  "coord": { "lon": 13.2731, "lat": 52.4124 },
  "weather": [
    { "id": 501, "main": "Rain", "description": "moderate rain", "icon": "10d" }
  ],
  "base": "stations",
  "main": {
    "temp": 8.35,
    "feels_like": 7.12,
    "temp_min": 7.22,
    "temp_max": 9.44,
    "pressure": 1011,
    "humidity": 87,
    "sea_level": 1011,
    "grnd_level": 1006
  },
  "visibility": 10000,
  "wind": { "speed": 4.12, "deg": 240, "gust": 8.23 },
  "rain": { "1h": 3.16 },
  "snow": { "1h": 0.21 },
  "clouds": { "all": 90 },
  "dt": 1661870592,
  "sys": {
    "type": 2,
    "id": 2011538,
    "country": "DE",
    "sunrise": 1661834187,
    "sunset": 1661882248
  },
  "timezone": 7200,
  "id": 2643743,
  "name": "Teltow",
  "cod": 200
}
```

- [ ] **Step 2: Write the failing integration test**

Create `tests/Data/CurrentWeatherResponseTest.php`:

```php
<?php

declare(strict_types=1);

use OpenWeatherMap\Data\Clouds;
use OpenWeatherMap\Data\Coordinates;
use OpenWeatherMap\Data\CurrentSys;
use OpenWeatherMap\Data\CurrentWeatherResponse;
use OpenWeatherMap\Data\MainWeather;
use OpenWeatherMap\Data\Rain;
use OpenWeatherMap\Data\Snow;
use OpenWeatherMap\Data\Weather;
use OpenWeatherMap\Data\Wind;
use OpenWeatherMap\Enums\AccumulationPeriod;

it('hydrates the full current-weather tree from the fixture', function () {
    $response = CurrentWeatherResponse::fromArray(loadFixture('current-weather.json'));

    expect($response->coordinates)->toBeInstanceOf(Coordinates::class)
        ->and($response->coordinates->latitude)->toBe(52.4124)
        ->and($response->weather)->toHaveCount(1)
        ->and($response->weather[0])->toBeInstanceOf(Weather::class)
        ->and($response->weather[0]->description)->toBe('moderate rain')
        ->and($response->base)->toBe('stations')
        ->and($response->main)->toBeInstanceOf(MainWeather::class)
        ->and($response->main->temperature)->toBe(8.35)
        ->and($response->main->seaLevel)->toBe(1011)
        ->and($response->wind)->toBeInstanceOf(Wind::class)
        ->and($response->clouds)->toBeInstanceOf(Clouds::class)
        ->and($response->clouds->cloudiness)->toBe(90)
        ->and($response->dateTime)->toBeInstanceOf(DateTimeImmutable::class)
        ->and($response->dateTime->getTimestamp())->toBe(1661870592)
        ->and($response->dateTime->getTimezone()->getName())->toBe('UTC')
        ->and($response->sys)->toBeInstanceOf(CurrentSys::class)
        ->and($response->sys->country)->toBe('DE')
        ->and($response->timezone)->toBe(7200)
        ->and($response->id)->toBe(2643743)
        ->and($response->name)->toBe('Teltow')
        ->and($response->statusCode)->toBe('200')
        ->and($response->visibility)->toBe(10000)
        ->and($response->rain)->toBeInstanceOf(Rain::class)
        ->and($response->rain?->accumulationPeriod)->toBe(AccumulationPeriod::OneHour)
        ->and($response->rain?->volume)->toBe(3.16)
        ->and($response->snow)->toBeInstanceOf(Snow::class)
        ->and($response->snow?->volume)->toBe(0.21);
});

it('leaves visibility, rain and snow null when omitted', function () {
    $data = loadFixture('current-weather.json');
    unset($data['visibility'], $data['rain'], $data['snow']);

    $response = CurrentWeatherResponse::fromArray($data);

    expect($response->visibility)->toBeNull()
        ->and($response->rain)->toBeNull()
        ->and($response->snow)->toBeNull();
});
```

- [ ] **Step 3: Run test to verify it fails**

Run: `vendor/bin/pest tests/Data/CurrentWeatherResponseTest.php`
Expected: FAIL — `Class "OpenWeatherMap\Data\CurrentWeatherResponse" not found`.

- [ ] **Step 4: Write the `CurrentWeatherResponse` DTO**

Create `src/Data/CurrentWeatherResponse.php`:

```php
<?php

declare(strict_types=1);

namespace OpenWeatherMap\Data;

use DateTimeImmutable;
use DateTimeZone;

/**
 * The full response of the current-weather endpoint (`/data/2.5/weather`).
 *
 * @see https://openweathermap.org/api/current?collection=current_forecast
 */
final readonly class CurrentWeatherResponse
{
    /**
     * @param Coordinates       $coordinates  Geographic coordinates of the location.
     * @param list<Weather>     $weather      Weather condition(s) at this location.
     * @param string            $base         Internal parameter used by OpenWeatherMap (e.g. "stations").
     * @param MainWeather       $main         Temperature, pressure and humidity measurements.
     * @param Wind              $wind         Wind conditions.
     * @param Clouds            $clouds       Cloud coverage.
     * @param DateTimeImmutable $dateTime     Time of data calculation (UTC).
     * @param CurrentSys        $sys          System (internal) fields: station metadata and sunrise/sunset.
     * @param int               $timezone     Shift in seconds from UTC.
     * @param int               $id           OpenWeatherMap city id.
     * @param string            $name         City name.
     * @param string            $statusCode   Internal response status code (e.g. "200").
     * @param int|null          $visibility   Average visibility in metres (max 10000), when reported.
     * @param Rain|null         $rain         Rain volume, present only when precipitation is reported.
     * @param Snow|null         $snow         Snow volume, present only when precipitation is reported.
     */
    public function __construct(
        public Coordinates $coordinates,
        public array $weather,
        public string $base,
        public MainWeather $main,
        public Wind $wind,
        public Clouds $clouds,
        public DateTimeImmutable $dateTime,
        public CurrentSys $sys,
        public int $timezone,
        public int $id,
        public string $name,
        public string $statusCode,
        public ?int $visibility = null,
        public ?Rain $rain = null,
        public ?Snow $snow = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        /** @var array<string, mixed> $coord */
        $coord = $data['coord'];
        /** @var list<array<string, mixed>> $weatherData */
        $weatherData = $data['weather'];
        /** @var array<string, mixed> $main */
        $main = $data['main'];
        /** @var array<string, mixed> $wind */
        $wind = $data['wind'];
        /** @var array<string, mixed> $clouds */
        $clouds = $data['clouds'];
        /** @var array<string, mixed> $sys */
        $sys = $data['sys'];

        return new self(
            coordinates: Coordinates::fromArray($coord),
            weather: array_map(
                Weather::fromArray(...),
                $weatherData,
            ),
            base: (string) $data['base'],
            main: MainWeather::fromArray($main),
            wind: Wind::fromArray($wind),
            clouds: Clouds::fromArray($clouds),
            dateTime: new DateTimeImmutable('@' . (int) $data['dt'])->setTimezone(new DateTimeZone('UTC')),
            sys: CurrentSys::fromArray($sys),
            timezone: (int) $data['timezone'],
            id: (int) $data['id'],
            name: (string) $data['name'],
            statusCode: (string) $data['cod'],
            visibility: isset($data['visibility']) ? (int) $data['visibility'] : null,
            rain: self::rain($data),
            snow: self::snow($data),
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function rain(array $data): ?Rain
    {
        if (! isset($data['rain'])) {
            return null;
        }

        /** @var array<string, mixed> $rain */
        $rain = $data['rain'];

        return Rain::fromArray($rain);
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function snow(array $data): ?Snow
    {
        if (! isset($data['snow'])) {
            return null;
        }

        /** @var array<string, mixed> $snow */
        $snow = $data['snow'];

        return Snow::fromArray($snow);
    }
}
```

- [ ] **Step 5: Run test to verify it passes**

Run: `vendor/bin/pest tests/Data/CurrentWeatherResponseTest.php`
Expected: PASS (both cases).

- [ ] **Step 6: Run the full quality gate**

Run: `vendor/bin/pest && vendor/bin/phpstan analyse && vendor/bin/pint --test && vendor/bin/rector process --dry-run`
Expected: all green.

- [ ] **Step 7: Commit**

```bash
git add src/Data/CurrentWeatherResponse.php tests/Data/CurrentWeatherResponseTest.php tests/Fixtures/current-weather.json
git commit -m "feat: add CurrentWeatherResponse DTO"
```

---

### Task 6: `CurrentWeatherRequest`

**Files:**
- Create: `src/Http/Requests/CurrentWeatherRequest.php`
- Test: `tests/Http/CurrentWeatherRequestTest.php`

**Interfaces:**
- Consumes: `CurrentWeatherResponse` (Task 5), `OpenWeatherMap\Enums\Units`, `OpenWeatherMap\Enums\Language` (existing).
- Produces: `OpenWeatherMap\Http\Requests\CurrentWeatherRequest(float $latitude, float $longitude, ?Units $units = null, ?Language $language = null)`; endpoint `/data/2.5/weather`; `createDtoFromResponse(): ?CurrentWeatherResponse`. Consumed by `Client` (Task 7).

- [ ] **Step 1: Write the failing test**

Create `tests/Http/CurrentWeatherRequestTest.php`:

```php
<?php

declare(strict_types=1);

use OpenWeatherMap\Enums\Language;
use OpenWeatherMap\Enums\Units;
use OpenWeatherMap\Http\Requests\CurrentWeatherRequest;

it('sends only the required coordinates when no options are given', function () {
    $request = new CurrentWeatherRequest(52.4124, 13.2731);

    expect($request->resolveEndpoint())->toBe('/data/2.5/weather')
        ->and($request->query()->all())->toBe([
            'lat' => 52.4124,
            'lon' => 13.2731,
        ]);
});

it('adds units and lang to the query when provided', function () {
    $request = new CurrentWeatherRequest(52.4124, 13.2731, Units::Metric, Language::German);

    expect($request->query()->all())->toBe([
        'lat' => 52.4124,
        'lon' => 13.2731,
        'units' => 'metric',
        'lang' => 'de',
    ]);
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `vendor/bin/pest tests/Http/CurrentWeatherRequestTest.php`
Expected: FAIL — `Class "OpenWeatherMap\Http\Requests\CurrentWeatherRequest" not found`.

- [ ] **Step 3: Write the request**

Create `src/Http/Requests/CurrentWeatherRequest.php`:

```php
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
```

- [ ] **Step 4: Run test to verify it passes**

Run: `vendor/bin/pest tests/Http/CurrentWeatherRequestTest.php`
Expected: PASS.

- [ ] **Step 5: Run the full quality gate**

Run: `vendor/bin/pest && vendor/bin/phpstan analyse && vendor/bin/pint --test && vendor/bin/rector process --dry-run`
Expected: all green.

- [ ] **Step 6: Commit**

```bash
git add src/Http/Requests/CurrentWeatherRequest.php tests/Http/CurrentWeatherRequestTest.php
git commit -m "feat: add CurrentWeatherRequest"
```

---

### Task 7: `Client::currentWeather()`

**Files:**
- Modify: `src/Client.php`
- Modify: `tests/ClientTest.php`

**Interfaces:**
- Consumes: `CurrentWeatherRequest` (Task 6), `CurrentWeatherResponse` (Task 5).
- Produces: `Client::currentWeather(float $latitude, float $longitude, ?Units $units = null, ?Language $language = null): ?CurrentWeatherResponse`.

- [ ] **Step 1: Add the failing client tests**

Add the `use` import for `CurrentWeatherRequest` alongside the other request imports at the top of `tests/ClientTest.php`:

```php
use OpenWeatherMap\Data\CurrentWeatherResponse;
use OpenWeatherMap\Http\Requests\CurrentWeatherRequest;
```

Append these two tests to `tests/ClientTest.php`:

```php
it('returns a hydrated CurrentWeatherResponse on success', function () {
    $client = new Client('test-key');
    $client->connector->withMockClient(new MockClient([
        CurrentWeatherRequest::class => MockResponse::make(loadFixture('current-weather.json'), 200),
    ]));

    $weather = $client->currentWeather(52.4124, 13.2731);

    if (! $weather instanceof CurrentWeatherResponse) {
        throw new RuntimeException('Expected a hydrated CurrentWeatherResponse.');
    }

    expect($weather)->toBeInstanceOf(CurrentWeatherResponse::class)
        ->and($weather->name)->toBe('Teltow')
        ->and($weather->main->temperature)->toBe(8.35);
});

it('returns null when the API rejects a current-weather call', function () {
    $client = new Client('bad-key');
    $client->connector->withMockClient(new MockClient([
        CurrentWeatherRequest::class => MockResponse::make(loadFixture('forecast-401.json'), 401),
    ]));

    expect($client->currentWeather(52.4124, 13.2731))->toBeNull();
});
```

- [ ] **Step 2: Run tests to verify they fail**

Run: `vendor/bin/pest tests/ClientTest.php`
Expected: FAIL — `Call to undefined method OpenWeatherMap\Client::currentWeather()`.

- [ ] **Step 3: Add the `currentWeather()` method**

In `src/Client.php`, add the import alongside the other request imports:

```php
use OpenWeatherMap\Data\CurrentWeatherResponse;
use OpenWeatherMap\Http\Requests\CurrentWeatherRequest;
```

Add this method to the `Client` class (after `forecast()`):

```php
    /**
     * Fetch the current weather for a pair of coordinates.
     *
     * Returns null on any non-2xx response; use the `$connector` property to
     * obtain the raw response when the failure reason is needed.
     */
    public function currentWeather(
        float $latitude,
        float $longitude,
        ?Units $units = null,
        ?Language $language = null,
    ): ?CurrentWeatherResponse {
        $dto = $this->connector
            ->send(new CurrentWeatherRequest($latitude, $longitude, $units, $language))
            ->dto();

        return $dto instanceof CurrentWeatherResponse ? $dto : null;
    }
```

- [ ] **Step 4: Run tests to verify they pass**

Run: `vendor/bin/pest tests/ClientTest.php`
Expected: PASS.

- [ ] **Step 5: Run the full quality gate**

Run: `vendor/bin/pest && vendor/bin/phpstan analyse && vendor/bin/pint --test && vendor/bin/rector process --dry-run`
Expected: all green; PHPStan `[OK] No errors`.

- [ ] **Step 6: Commit**

```bash
git add src/Client.php tests/ClientTest.php
git commit -m "feat: add Client::currentWeather()"
```

---

### Task 8: Documentation

**Files:**
- Modify: `CLAUDE.md`
- Modify: `README.md`

**Interfaces:** none (docs only).

- [ ] **Step 1: Update `CLAUDE.md` — units table**

In the "Units reference" table, replace the `rain.threeHour` row:

```
| `rain.volume`, `snow.volume` | mm over the accumulation window (`accumulationPeriod`) |
```

- [ ] **Step 2: Update `CLAUDE.md` — nullability list**

In the "Nullability (pragmatic)" section's **Nullable** list, replace the existing line with:

```
- **Nullable:** `rain`, `snow`, `wind.gust`, `main.sea_level`, `main.grnd_level`,
  `visibility`, `main.dew_point`, `main.temp_kf`, `sys.type`, `sys.id`,
  `sys.country` (current weather).
```

- [ ] **Step 3: Update `CLAUDE.md` — enrichment section**

In the "Light enrichment" list, add a bullet after the `sys.pod` bullet:

```
- A rain/snow block's single key (`1h`/`3h`) becomes the
  `OpenWeatherMap\Enums\AccumulationPeriod` enum (`from()` — throws on an
  unexpected key), and its value becomes `volume` (mm).
```

- [ ] **Step 4: Update `CLAUDE.md` — "Not yet built"**

Replace the entire "Not yet built" section body. The current text is:

```
## Not yet built (intended next steps)

- The Saloon connector + forecast request returning `ForecastResponse`.
- `toArray()` / serialization back to JSON.
- A `Snow` DTO (structurally mirrors `Rain`, `snow.3h`) for winter responses.
```

Replace it with (the Saloon connector/request and the `Snow` DTO now exist, so only serialization remains):

```
## Not yet built (intended next steps)

- `toArray()` / serialization back to JSON.
```

- [ ] **Step 5: Update `README.md` — document `currentWeather()`**

Read `README.md` and find the section documenting `forecast()` / the geocoding methods. Add a current-weather subsection in the same style as the existing method docs, for example:

```markdown
### Current weather

```php
$weather = $client->currentWeather(52.4124, 13.2731);

$weather?->main->temperature;          // float (units per the `units` arg)
$weather?->weather[0]->description;    // "moderate rain"
$weather?->sys->country;               // "DE"
$weather?->rain?->volume;              // mm over $weather->rain->accumulationPeriod
```

`currentWeather(float $latitude, float $longitude, ?Units $units = null, ?Language $language = null)`
returns a `?CurrentWeatherResponse` — `null` on any non-2xx response (inspect
`$client->connector` for the raw response). Look place names up first with
`geocode()` to obtain coordinates.
```

Match the heading level and prose style of the surrounding README sections rather than copying the above verbatim.

- [ ] **Step 6: Verify docs formatting and the suite is still green**

Run: `vendor/bin/pest && vendor/bin/phpstan analyse && vendor/bin/pint --test && vendor/bin/rector process --dry-run`
Expected: all green (docs changes do not affect these, but confirm nothing else drifted).

- [ ] **Step 7: Commit**

```bash
git add CLAUDE.md README.md
git commit -m "docs: document currentWeather and the rain/snow rework"
```

---

## Final verification

- [ ] **Run the entire quality gate once more from a clean state**

Run: `vendor/bin/pest && vendor/bin/phpstan analyse && vendor/bin/pint --test && vendor/bin/rector process --dry-run`
Expected: Pest all green (output pristine), PHPStan `[OK] No errors` at level 8, Pint clean, Rector no changes.

- [ ] **Confirm the public surface**

Verify `git log --oneline` shows the eight feature/refactor/docs commits and that `Client::currentWeather()` returns a `CurrentWeatherResponse` hydrating `coordinates`, `weather`, `main`, `wind`, `clouds`, `sys` (`CurrentSys`), `rain`/`snow` (with `AccumulationPeriod` + `volume`), `visibility`, `timezone`, `id`, `name`, `statusCode`, and `base`.
