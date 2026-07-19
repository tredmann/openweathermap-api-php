# Forecast DTOs Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Model the OpenWeatherMap forecast response as a tree of immutable, strongly-typed PHP 8.5 DTOs under `src/Data`, with quality-tool configs and Pest tests.

**Architecture:** `final readonly` classes with promoted constructor properties and static `fromArray(array $data): self` factories that recurse into child DTOs. Light enrichment: Unix timestamps become `DateTimeImmutable` (UTC), `pod` becomes a `PartOfDay` enum. Every JSON value is explicitly cast so no `mixed` reaches a typed property (PHPStan level 8 clean). No HTTP/Saloon coupling.

**Tech Stack:** PHP 8.5, Pest 4, Laravel Pint (PSR-12), PHPStan 2 (level 8), Rector 2. Autoload PSR-4: `OpenWeatherMap\` → `src/`.

## Global Constraints

- PHP `>=8.5`; all classes `final readonly` with constructor property promotion.
- DTO namespace `OpenWeatherMap\Data` → `src/Data`. Enum namespace `OpenWeatherMap\Enums` → `src/Enums`.
- Every file starts with `declare(strict_types=1);`.
- All code must pass `vendor/bin/pint --test` (PSR-12) and `vendor/bin/phpstan analyse` at level 8.
- Timestamps (`dt`, `sunrise`, `sunset`) → `DateTimeImmutable` in UTC. `pod` → `PartOfDay`. `dt_txt` stays `string`.
- Nullable fields (null default): `rain`, `wind.gust`, `main.sea_level`, `main.grnd_level`, `visibility`, `main.dew_point`, `main.temp_kf`. All other fields required.
- Every value read from decoded JSON is explicitly cast (`(float)`, `(int)`, `(string)`).
- Commit after each task.

---

### Task 1: Quality-tool configs, Pest bootstrap, and fixture

**Files:**
- Create: `pint.json`
- Create: `phpstan.neon`
- Create: `rector.php`
- Create: `phpunit.xml`
- Create: `tests/Pest.php`
- Create: `tests/Fixtures/forecast.json`
- Modify: `composer.json` (add `scripts`)

**Interfaces:**
- Consumes: nothing (first task).
- Produces: a runnable Pest suite (`vendor/bin/pest`), `vendor/bin/pint`, `vendor/bin/phpstan analyse`, `vendor/bin/rector process --dry-run`; fixture readable at `tests/Fixtures/forecast.json`; helper `fixture(string $name): array` available in tests.

- [ ] **Step 1: Create `pint.json`**

```json
{
    "preset": "psr12"
}
```

- [ ] **Step 2: Create `phpstan.neon`**

```neon
parameters:
    level: 8
    paths:
        - src
        - tests
```

- [ ] **Step 3: Create `rector.php`**

```php
<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\Set\ValueObject\LevelSetList;
use Rector\Set\ValueObject\SetList;

return RectorConfig::configure()
    ->withPaths([
        __DIR__ . '/src',
        __DIR__ . '/tests',
    ])
    ->withSets([
        LevelSetList::UP_TO_PHP_84,
        SetList::CODE_QUALITY,
    ]);
```

Note: Rector ships `UP_TO_PHP_84` as its highest PHP level set in the 2.x line used here; it is forward-compatible with the 8.5 runtime. If `UP_TO_PHP_85` exists in the installed version, use it instead.

- [ ] **Step 4: Create `phpunit.xml`**

```xml
<?xml version="1.0" encoding="UTF-8"?>
<phpunit xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
         xsi:noNamespaceSchemaLocation="./vendor/phpunit/phpunit/phpunit.xsd"
         bootstrap="vendor/autoload.php"
         colors="true">
    <testsuites>
        <testsuite name="Test Suite">
            <directory>tests</directory>
        </testsuite>
    </testsuites>
    <source>
        <include>
            <directory>src</directory>
        </include>
    </source>
</phpunit>
```

- [ ] **Step 5: Create `tests/Pest.php`**

```php
<?php

declare(strict_types=1);

/**
 * Load a JSON fixture from tests/Fixtures and return it as an associative array.
 *
 * @return array<string, mixed>
 */
function fixture(string $name): array
{
    $path = __DIR__ . '/Fixtures/' . $name;
    $contents = file_get_contents($path);

    if ($contents === false) {
        throw new RuntimeException("Fixture not found: {$path}");
    }

    /** @var array<string, mixed> $decoded */
    $decoded = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);

    return $decoded;
}
```

- [ ] **Step 6: Create `tests/Fixtures/forecast.json`**

Save the sample forecast response verbatim (the full JSON provided in the design brief — `cod: "200"`, 40 `list` entries, `city.name: "Teltow"`). Copy it exactly, including the item at index 0 (clear sky, no `rain`) and the `light rain` items that contain `rain."3h"`.

- [ ] **Step 7: Add composer scripts**

In `composer.json`, add a top-level `scripts` block:

```json
    "scripts": {
        "lint": "pint",
        "test": "pest",
        "stan": "phpstan analyse"
    }
```

- [ ] **Step 8: Verify the fixture loads**

Create a temporary check test `tests/BootstrapTest.php`:

```php
<?php

declare(strict_types=1);

it('loads the forecast fixture', function () {
    $data = fixture('forecast.json');

    expect($data['cod'])->toBe('200')
        ->and($data['list'])->toHaveCount(40)
        ->and($data['city']['name'])->toBe('Teltow');
});
```

- [ ] **Step 9: Run the bootstrap test**

Run: `vendor/bin/pest tests/BootstrapTest.php`
Expected: PASS (1 passed).

- [ ] **Step 10: Remove the temporary bootstrap test**

```bash
rm tests/BootstrapTest.php
```

- [ ] **Step 11: Commit**

```bash
git add pint.json phpstan.neon rector.php phpunit.xml tests/Pest.php tests/Fixtures/forecast.json composer.json
git commit -m "chore: add quality-tool configs, Pest bootstrap, and forecast fixture"
```

---

### Task 2: PartOfDay enum

**Files:**
- Create: `src/Enums/PartOfDay.php`
- Test: `tests/Data/Enums/PartOfDayTest.php`

**Interfaces:**
- Consumes: nothing.
- Produces: `OpenWeatherMap\Enums\PartOfDay` — string-backed enum with cases `Day = 'd'` and `Night = 'n'`. Hydrate elsewhere via `PartOfDay::from((string) $value)`.

- [ ] **Step 1: Write the failing test**

```php
<?php

declare(strict_types=1);

use OpenWeatherMap\Enums\PartOfDay;

it('maps pod codes to cases', function () {
    expect(PartOfDay::from('d'))->toBe(PartOfDay::Day)
        ->and(PartOfDay::from('n'))->toBe(PartOfDay::Night)
        ->and(PartOfDay::Day->value)->toBe('d')
        ->and(PartOfDay::Night->value)->toBe('n');
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `vendor/bin/pest tests/Data/Enums/PartOfDayTest.php`
Expected: FAIL ("Class OpenWeatherMap\Enums\PartOfDay not found").

- [ ] **Step 3: Write the enum**

```php
<?php

declare(strict_types=1);

namespace OpenWeatherMap\Enums;

enum PartOfDay: string
{
    case Day = 'd';
    case Night = 'n';
}
```

- [ ] **Step 4: Run test to verify it passes**

Run: `vendor/bin/pest tests/Data/Enums/PartOfDayTest.php`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add src/Enums/PartOfDay.php tests/Data/Enums/PartOfDayTest.php
git commit -m "feat: add PartOfDay enum"
```

---

### Task 3: Leaf DTOs — Coordinates, Clouds, Weather, Wind, Rain, Sys

These six DTOs have no DTO children (Sys depends only on the `PartOfDay` enum from Task 2). Each follows the same pattern; full code is given for each — do not abbreviate.

**Files:**
- Create: `src/Data/Coordinates.php`, `src/Data/Clouds.php`, `src/Data/Weather.php`, `src/Data/Wind.php`, `src/Data/Rain.php`, `src/Data/Sys.php`
- Test: `tests/Data/CoordinatesTest.php`, `tests/Data/CloudsTest.php`, `tests/Data/WeatherTest.php`, `tests/Data/WindTest.php`, `tests/Data/RainTest.php`, `tests/Data/SysTest.php`

**Interfaces:**
- Consumes: `OpenWeatherMap\Enums\PartOfDay` (Task 2).
- Produces (all in namespace `OpenWeatherMap\Data`, each with `public static function fromArray(array $data): self`):
  - `Coordinates(public float $lat, public float $lon)`
  - `Clouds(public int $all)`
  - `Weather(public int $id, public string $main, public string $description, public string $icon)`
  - `Wind(public float $speed, public int $deg, public ?float $gust = null)`
  - `Rain(public float $threeHour)` — from JSON key `3h`
  - `Sys(public PartOfDay $pod)`

- [ ] **Step 1: Write failing tests**

`tests/Data/CoordinatesTest.php`:

```php
<?php

declare(strict_types=1);

use OpenWeatherMap\Data\Coordinates;

it('hydrates coordinates', function () {
    $c = Coordinates::fromArray(['lat' => 52.4124, 'lon' => 13.2552]);

    expect($c->lat)->toBe(52.4124)
        ->and($c->lon)->toBe(13.2552);
});
```

`tests/Data/CloudsTest.php`:

```php
<?php

declare(strict_types=1);

use OpenWeatherMap\Data\Clouds;

it('hydrates clouds', function () {
    expect(Clouds::fromArray(['all' => 10])->all)->toBe(10);
});
```

`tests/Data/WeatherTest.php`:

```php
<?php

declare(strict_types=1);

use OpenWeatherMap\Data\Weather;

it('hydrates weather', function () {
    $w = Weather::fromArray([
        'id' => 800,
        'main' => 'Clear',
        'description' => 'clear sky',
        'icon' => '01d',
    ]);

    expect($w->id)->toBe(800)
        ->and($w->main)->toBe('Clear')
        ->and($w->description)->toBe('clear sky')
        ->and($w->icon)->toBe('01d');
});
```

`tests/Data/WindTest.php`:

```php
<?php

declare(strict_types=1);

use OpenWeatherMap\Data\Wind;

it('hydrates wind with gust', function () {
    $w = Wind::fromArray(['speed' => 6.37, 'deg' => 278, 'gust' => 7.24]);

    expect($w->speed)->toBe(6.37)
        ->and($w->deg)->toBe(278)
        ->and($w->gust)->toBe(7.24);
});

it('hydrates wind without gust', function () {
    $w = Wind::fromArray(['speed' => 6.37, 'deg' => 278]);

    expect($w->gust)->toBeNull();
});
```

`tests/Data/RainTest.php`:

```php
<?php

declare(strict_types=1);

use OpenWeatherMap\Data\Rain;

it('hydrates rain from the 3h key', function () {
    expect(Rain::fromArray(['3h' => 0.48])->threeHour)->toBe(0.48);
});
```

`tests/Data/SysTest.php`:

```php
<?php

declare(strict_types=1);

use OpenWeatherMap\Data\Sys;
use OpenWeatherMap\Enums\PartOfDay;

it('hydrates sys pod into an enum', function () {
    expect(Sys::fromArray(['pod' => 'd'])->pod)->toBe(PartOfDay::Day)
        ->and(Sys::fromArray(['pod' => 'n'])->pod)->toBe(PartOfDay::Night);
});
```

- [ ] **Step 2: Run tests to verify they fail**

Run: `vendor/bin/pest tests/Data/CoordinatesTest.php tests/Data/CloudsTest.php tests/Data/WeatherTest.php tests/Data/WindTest.php tests/Data/RainTest.php tests/Data/SysTest.php`
Expected: FAIL (classes not found).

- [ ] **Step 3: Write the DTOs**

`src/Data/Coordinates.php`:

```php
<?php

declare(strict_types=1);

namespace OpenWeatherMap\Data;

final readonly class Coordinates
{
    public function __construct(
        public float $lat,
        public float $lon,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            lat: (float) $data['lat'],
            lon: (float) $data['lon'],
        );
    }
}
```

`src/Data/Clouds.php`:

```php
<?php

declare(strict_types=1);

namespace OpenWeatherMap\Data;

final readonly class Clouds
{
    public function __construct(
        public int $all,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            all: (int) $data['all'],
        );
    }
}
```

`src/Data/Weather.php`:

```php
<?php

declare(strict_types=1);

namespace OpenWeatherMap\Data;

final readonly class Weather
{
    public function __construct(
        public int $id,
        public string $main,
        public string $description,
        public string $icon,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (int) $data['id'],
            main: (string) $data['main'],
            description: (string) $data['description'],
            icon: (string) $data['icon'],
        );
    }
}
```

`src/Data/Wind.php`:

```php
<?php

declare(strict_types=1);

namespace OpenWeatherMap\Data;

final readonly class Wind
{
    public function __construct(
        public float $speed,
        public int $deg,
        public ?float $gust = null,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            speed: (float) $data['speed'],
            deg: (int) $data['deg'],
            gust: isset($data['gust']) ? (float) $data['gust'] : null,
        );
    }
}
```

`src/Data/Rain.php`:

```php
<?php

declare(strict_types=1);

namespace OpenWeatherMap\Data;

final readonly class Rain
{
    public function __construct(
        public float $threeHour,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            threeHour: (float) $data['3h'],
        );
    }
}
```

`src/Data/Sys.php`:

```php
<?php

declare(strict_types=1);

namespace OpenWeatherMap\Data;

use OpenWeatherMap\Enums\PartOfDay;

final readonly class Sys
{
    public function __construct(
        public PartOfDay $pod,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            pod: PartOfDay::from((string) $data['pod']),
        );
    }
}
```

- [ ] **Step 4: Run tests to verify they pass**

Run: `vendor/bin/pest tests/Data/CoordinatesTest.php tests/Data/CloudsTest.php tests/Data/WeatherTest.php tests/Data/WindTest.php tests/Data/RainTest.php tests/Data/SysTest.php`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add src/Data/Coordinates.php src/Data/Clouds.php src/Data/Weather.php src/Data/Wind.php src/Data/Rain.php src/Data/Sys.php tests/Data/CoordinatesTest.php tests/Data/CloudsTest.php tests/Data/WeatherTest.php tests/Data/WindTest.php tests/Data/RainTest.php tests/Data/SysTest.php
git commit -m "feat: add leaf forecast DTOs"
```

---

### Task 4: MainWeather DTO

**Files:**
- Create: `src/Data/MainWeather.php`
- Test: `tests/Data/MainWeatherTest.php`

**Interfaces:**
- Consumes: nothing (scalars only).
- Produces: `OpenWeatherMap\Data\MainWeather` with `fromArray(array $data): self` and properties `temp, feelsLike, tempMin, tempMax` (float), `pressure, humidity` (int), `seaLevel, grndLevel` (?int), `tempKf, dewPoint` (?float).

- [ ] **Step 1: Write the failing test**

```php
<?php

declare(strict_types=1);

use OpenWeatherMap\Data\MainWeather;

it('hydrates full main weather', function () {
    $m = MainWeather::fromArray([
        'temp' => 24.4,
        'feels_like' => 24.2,
        'temp_min' => 24.4,
        'temp_max' => 25.59,
        'pressure' => 1010,
        'sea_level' => 1010,
        'grnd_level' => 1006,
        'humidity' => 50,
        'temp_kf' => -1.19,
        'dew_point' => 13.31,
    ]);

    expect($m->temp)->toBe(24.4)
        ->and($m->feelsLike)->toBe(24.2)
        ->and($m->tempMin)->toBe(24.4)
        ->and($m->tempMax)->toBe(25.59)
        ->and($m->pressure)->toBe(1010)
        ->and($m->seaLevel)->toBe(1010)
        ->and($m->grndLevel)->toBe(1006)
        ->and($m->humidity)->toBe(50)
        ->and($m->tempKf)->toBe(-1.19)
        ->and($m->dewPoint)->toBe(13.31);
});

it('hydrates main weather with optional fields absent', function () {
    $m = MainWeather::fromArray([
        'temp' => 24.4,
        'feels_like' => 24.2,
        'temp_min' => 24.4,
        'temp_max' => 25.59,
        'pressure' => 1010,
        'humidity' => 50,
    ]);

    expect($m->seaLevel)->toBeNull()
        ->and($m->grndLevel)->toBeNull()
        ->and($m->tempKf)->toBeNull()
        ->and($m->dewPoint)->toBeNull();
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `vendor/bin/pest tests/Data/MainWeatherTest.php`
Expected: FAIL ("Class ... MainWeather not found").

- [ ] **Step 3: Write the DTO**

```php
<?php

declare(strict_types=1);

namespace OpenWeatherMap\Data;

final readonly class MainWeather
{
    public function __construct(
        public float $temp,
        public float $feelsLike,
        public float $tempMin,
        public float $tempMax,
        public int $pressure,
        public int $humidity,
        public ?int $seaLevel = null,
        public ?int $grndLevel = null,
        public ?float $tempKf = null,
        public ?float $dewPoint = null,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            temp: (float) $data['temp'],
            feelsLike: (float) $data['feels_like'],
            tempMin: (float) $data['temp_min'],
            tempMax: (float) $data['temp_max'],
            pressure: (int) $data['pressure'],
            humidity: (int) $data['humidity'],
            seaLevel: isset($data['sea_level']) ? (int) $data['sea_level'] : null,
            grndLevel: isset($data['grnd_level']) ? (int) $data['grnd_level'] : null,
            tempKf: isset($data['temp_kf']) ? (float) $data['temp_kf'] : null,
            dewPoint: isset($data['dew_point']) ? (float) $data['dew_point'] : null,
        );
    }
}
```

- [ ] **Step 4: Run test to verify it passes**

Run: `vendor/bin/pest tests/Data/MainWeatherTest.php`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add src/Data/MainWeather.php tests/Data/MainWeatherTest.php
git commit -m "feat: add MainWeather DTO"
```

---

### Task 5: City DTO

**Files:**
- Create: `src/Data/City.php`
- Test: `tests/Data/CityTest.php`

**Interfaces:**
- Consumes: `OpenWeatherMap\Data\Coordinates` (Task 3).
- Produces: `OpenWeatherMap\Data\City` with `fromArray(array $data): self` and properties `id` (int), `name` (string), `coord` (Coordinates), `country` (string), `population` (int), `timezone` (int), `sunrise` (DateTimeImmutable), `sunset` (DateTimeImmutable). Timestamps are built with `(new DateTimeImmutable('@' . $ts))->setTimezone(new DateTimeZone('UTC'))`.

- [ ] **Step 1: Write the failing test**

```php
<?php

declare(strict_types=1);

use OpenWeatherMap\Data\City;
use OpenWeatherMap\Data\Coordinates;

it('hydrates the city with coordinates and UTC timestamps', function () {
    $city = City::fromArray([
        'id' => 2823567,
        'name' => 'Teltow',
        'coord' => ['lat' => 52.4124, 'lon' => 13.2552],
        'country' => 'DE',
        'population' => 19530,
        'timezone' => 7200,
        'sunrise' => 1784343974,
        'sunset' => 1784402384,
    ]);

    expect($city->id)->toBe(2823567)
        ->and($city->name)->toBe('Teltow')
        ->and($city->coord)->toBeInstanceOf(Coordinates::class)
        ->and($city->coord->lat)->toBe(52.4124)
        ->and($city->country)->toBe('DE')
        ->and($city->population)->toBe(19530)
        ->and($city->timezone)->toBe(7200)
        ->and($city->sunrise)->toBeInstanceOf(DateTimeImmutable::class)
        ->and($city->sunrise->getTimestamp())->toBe(1784343974)
        ->and($city->sunrise->getTimezone()->getName())->toBe('UTC')
        ->and($city->sunset->getTimestamp())->toBe(1784402384);
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `vendor/bin/pest tests/Data/CityTest.php`
Expected: FAIL ("Class ... City not found").

- [ ] **Step 3: Write the DTO**

```php
<?php

declare(strict_types=1);

namespace OpenWeatherMap\Data;

use DateTimeImmutable;
use DateTimeZone;

final readonly class City
{
    public function __construct(
        public int $id,
        public string $name,
        public Coordinates $coord,
        public string $country,
        public int $population,
        public int $timezone,
        public DateTimeImmutable $sunrise,
        public DateTimeImmutable $sunset,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        /** @var array<string, mixed> $coord */
        $coord = $data['coord'];

        return new self(
            id: (int) $data['id'],
            name: (string) $data['name'],
            coord: Coordinates::fromArray($coord),
            country: (string) $data['country'],
            population: (int) $data['population'],
            timezone: (int) $data['timezone'],
            sunrise: self::timestamp((int) $data['sunrise']),
            sunset: self::timestamp((int) $data['sunset']),
        );
    }

    private static function timestamp(int $unix): DateTimeImmutable
    {
        return (new DateTimeImmutable('@' . $unix))->setTimezone(new DateTimeZone('UTC'));
    }
}
```

- [ ] **Step 4: Run test to verify it passes**

Run: `vendor/bin/pest tests/Data/CityTest.php`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add src/Data/City.php tests/Data/CityTest.php
git commit -m "feat: add City DTO"
```

---

### Task 6: ForecastItem DTO

**Files:**
- Create: `src/Data/ForecastItem.php`
- Test: `tests/Data/ForecastItemTest.php`

**Interfaces:**
- Consumes: `MainWeather` (Task 4), `Weather`, `Clouds`, `Wind`, `Rain`, `Sys` (Task 3).
- Produces: `OpenWeatherMap\Data\ForecastItem` with `fromArray(array $data): self` and properties `dt` (DateTimeImmutable, UTC), `main` (MainWeather), `weather` (`list<Weather>`), `clouds` (Clouds), `wind` (Wind), `visibility` (?int), `pop` (float), `sys` (Sys), `dtTxt` (string), `rain` (?Rain). Timestamp helper identical to City's.

- [ ] **Step 1: Write the failing test**

```php
<?php

declare(strict_types=1);

use OpenWeatherMap\Data\Clouds;
use OpenWeatherMap\Data\ForecastItem;
use OpenWeatherMap\Data\MainWeather;
use OpenWeatherMap\Data\Rain;
use OpenWeatherMap\Data\Sys;
use OpenWeatherMap\Data\Weather;
use OpenWeatherMap\Data\Wind;
use OpenWeatherMap\Enums\PartOfDay;

function sampleItem(): array
{
    return [
        'dt' => 1784386800,
        'main' => [
            'temp' => 24.4, 'feels_like' => 24.2, 'temp_min' => 24.4,
            'temp_max' => 25.59, 'pressure' => 1010, 'sea_level' => 1010,
            'grnd_level' => 1006, 'humidity' => 50, 'temp_kf' => -1.19,
            'dew_point' => 13.31,
        ],
        'weather' => [
            ['id' => 800, 'main' => 'Clear', 'description' => 'clear sky', 'icon' => '01d'],
        ],
        'clouds' => ['all' => 10],
        'wind' => ['speed' => 6.37, 'deg' => 278, 'gust' => 7.24],
        'visibility' => 10000,
        'pop' => 0,
        'sys' => ['pod' => 'd'],
        'dt_txt' => '2026-07-18 15:00:00',
    ];
}

it('hydrates a forecast item without rain', function () {
    $item = ForecastItem::fromArray(sampleItem());

    expect($item->dt)->toBeInstanceOf(DateTimeImmutable::class)
        ->and($item->dt->getTimestamp())->toBe(1784386800)
        ->and($item->dt->getTimezone()->getName())->toBe('UTC')
        ->and($item->main)->toBeInstanceOf(MainWeather::class)
        ->and($item->weather)->toHaveCount(1)
        ->and($item->weather[0])->toBeInstanceOf(Weather::class)
        ->and($item->clouds)->toBeInstanceOf(Clouds::class)
        ->and($item->wind)->toBeInstanceOf(Wind::class)
        ->and($item->visibility)->toBe(10000)
        ->and($item->pop)->toBe(0.0)
        ->and($item->sys)->toBeInstanceOf(Sys::class)
        ->and($item->sys->pod)->toBe(PartOfDay::Day)
        ->and($item->dtTxt)->toBe('2026-07-18 15:00:00')
        ->and($item->rain)->toBeNull();
});

it('hydrates a forecast item with rain', function () {
    $data = sampleItem();
    $data['rain'] = ['3h' => 0.48];

    $item = ForecastItem::fromArray($data);

    expect($item->rain)->toBeInstanceOf(Rain::class)
        ->and($item->rain->threeHour)->toBe(0.48);
});

it('hydrates a forecast item with visibility absent', function () {
    $data = sampleItem();
    unset($data['visibility']);

    expect(ForecastItem::fromArray($data)->visibility)->toBeNull();
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `vendor/bin/pest tests/Data/ForecastItemTest.php`
Expected: FAIL ("Class ... ForecastItem not found").

- [ ] **Step 3: Write the DTO**

```php
<?php

declare(strict_types=1);

namespace OpenWeatherMap\Data;

use DateTimeImmutable;
use DateTimeZone;

final readonly class ForecastItem
{
    /**
     * @param list<Weather> $weather
     */
    public function __construct(
        public DateTimeImmutable $dt,
        public MainWeather $main,
        public array $weather,
        public Clouds $clouds,
        public Wind $wind,
        public float $pop,
        public Sys $sys,
        public string $dtTxt,
        public ?int $visibility = null,
        public ?Rain $rain = null,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        /** @var array<int, array<string, mixed>> $weatherData */
        $weatherData = $data['weather'];

        /** @var array<string, mixed> $main */
        $main = $data['main'];
        /** @var array<string, mixed> $clouds */
        $clouds = $data['clouds'];
        /** @var array<string, mixed> $wind */
        $wind = $data['wind'];
        /** @var array<string, mixed> $sys */
        $sys = $data['sys'];

        return new self(
            dt: (new DateTimeImmutable('@' . (int) $data['dt']))->setTimezone(new DateTimeZone('UTC')),
            main: MainWeather::fromArray($main),
            weather: array_map(
                static fn (array $w): Weather => Weather::fromArray($w),
                $weatherData,
            ),
            clouds: Clouds::fromArray($clouds),
            wind: Wind::fromArray($wind),
            pop: (float) $data['pop'],
            sys: Sys::fromArray($sys),
            dtTxt: (string) $data['dt_txt'],
            visibility: isset($data['visibility']) ? (int) $data['visibility'] : null,
            rain: self::rain($data),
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
}
```

- [ ] **Step 4: Run test to verify it passes**

Run: `vendor/bin/pest tests/Data/ForecastItemTest.php`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add src/Data/ForecastItem.php tests/Data/ForecastItemTest.php
git commit -m "feat: add ForecastItem DTO"
```

---

### Task 7: ForecastResponse DTO + full fixture integration test

**Files:**
- Create: `src/Data/ForecastResponse.php`
- Test: `tests/Data/ForecastResponseTest.php`

**Interfaces:**
- Consumes: `ForecastItem` (Task 6), `City` (Task 5).
- Produces: `OpenWeatherMap\Data\ForecastResponse` with `fromArray(array $data): self` and properties `cod` (string), `message` (float), `cnt` (int), `list` (`list<ForecastItem>`), `city` (City).

- [ ] **Step 1: Write the failing test**

```php
<?php

declare(strict_types=1);

use OpenWeatherMap\Data\City;
use OpenWeatherMap\Data\ForecastItem;
use OpenWeatherMap\Data\ForecastResponse;
use OpenWeatherMap\Enums\PartOfDay;

it('hydrates the full forecast response from the fixture', function () {
    $response = ForecastResponse::fromArray(fixture('forecast.json'));

    expect($response->cod)->toBe('200')
        ->and($response->message)->toBe(0.0)
        ->and($response->cnt)->toBe(40)
        ->and($response->list)->toHaveCount(40)
        ->and($response->list[0])->toBeInstanceOf(ForecastItem::class)
        ->and($response->city)->toBeInstanceOf(City::class)
        ->and($response->city->name)->toBe('Teltow')
        ->and($response->city->coord->lat)->toBe(52.4124);
});

it('preserves nullable rain across items', function () {
    $response = ForecastResponse::fromArray(fixture('forecast.json'));

    // Item 0 is clear sky — no rain.
    expect($response->list[0]->rain)->toBeNull();

    // Item 9 is the first "light rain" entry with 3h = 0.48.
    expect($response->list[9]->rain)->not->toBeNull()
        ->and($response->list[9]->rain->threeHour)->toBe(0.48);
});

it('enriches part-of-day and timestamps from the fixture', function () {
    $response = ForecastResponse::fromArray(fixture('forecast.json'));

    expect($response->list[0]->sys->pod)->toBe(PartOfDay::Day)
        ->and($response->list[2]->sys->pod)->toBe(PartOfDay::Night)
        ->and($response->list[0]->dt->getTimestamp())->toBe(1784386800);
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `vendor/bin/pest tests/Data/ForecastResponseTest.php`
Expected: FAIL ("Class ... ForecastResponse not found").

- [ ] **Step 3: Write the DTO**

```php
<?php

declare(strict_types=1);

namespace OpenWeatherMap\Data;

final readonly class ForecastResponse
{
    /**
     * @param list<ForecastItem> $list
     */
    public function __construct(
        public string $cod,
        public float $message,
        public int $cnt,
        public array $list,
        public City $city,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        /** @var array<int, array<string, mixed>> $listData */
        $listData = $data['list'];

        /** @var array<string, mixed> $city */
        $city = $data['city'];

        return new self(
            cod: (string) $data['cod'],
            message: (float) $data['message'],
            cnt: (int) $data['cnt'],
            list: array_map(
                static fn (array $item): ForecastItem => ForecastItem::fromArray($item),
                $listData,
            ),
            city: City::fromArray($city),
        );
    }
}
```

- [ ] **Step 4: Run test to verify it passes**

Run: `vendor/bin/pest tests/Data/ForecastResponseTest.php`
Expected: PASS.

- [ ] **Step 5: Verify the "first light rain" index assumption**

The test at Step 1 asserts `list[9]` is the first item with `rain.3h == 0.48`. If it fails on the index, inspect the fixture and correct the index to the first item whose `weather[0].main === 'Rain'` with `rain."3h" === 0.48` (in the provided sample this is the 10th entry, index 9). Re-run Step 4.

- [ ] **Step 6: Commit**

```bash
git add src/Data/ForecastResponse.php tests/Data/ForecastResponseTest.php
git commit -m "feat: add ForecastResponse DTO with fixture integration test"
```

---

### Task 8: Full quality-gate pass

**Files:** none created; this task runs the toolchain across everything built in Tasks 1–7 and fixes any violations.

**Interfaces:**
- Consumes: all `src/` and `tests/` files.
- Produces: a green `pest`, `pint --test`, and `phpstan analyse` run.

- [ ] **Step 1: Run the full test suite**

Run: `vendor/bin/pest`
Expected: PASS (all tests green).

- [ ] **Step 2: Run PHPStan at level 8**

Run: `vendor/bin/phpstan analyse`
Expected: `[OK] No errors`.

If errors appear, fix them at the source (most likely a missing cast or an imprecise `@var` array-shape annotation) and re-run. Do not lower the level or add baseline entries.

- [ ] **Step 3: Check formatting**

Run: `vendor/bin/pint --test`
Expected: all files PASS PSR-12.

- [ ] **Step 4: Apply formatting if needed**

If Step 3 reports style issues:

```bash
vendor/bin/pint
```

Then re-run `vendor/bin/pint --test` and confirm it passes.

- [ ] **Step 5: Run Rector in dry-run mode**

Run: `vendor/bin/rector process --dry-run`
Expected: no changes suggested. If Rector suggests safe improvements, apply them with `vendor/bin/rector process`, then re-run `vendor/bin/pest`, `vendor/bin/phpstan analyse`, and `vendor/bin/pint --test` to confirm all still pass.

- [ ] **Step 6: Commit any fixes**

```bash
git add -A
git commit -m "chore: pass full quality gate (pest, phpstan L8, pint, rector)"
```

If nothing changed in Steps 1–5, skip the commit.

---

## Self-Review Notes

- **Spec coverage:** All 13 types mapped (Tasks 2–7). Configs (pint, phpstan L8, rector, phpunit, Pest.php) in Task 1. Fixture + integration/nullable/enrichment/unit tests spread across Tasks 2–7. Quality gate in Task 8. ✅
- **Nullability:** `rain`, `gust`, `sea_level`, `grnd_level`, `visibility`, `dew_point`, `temp_kf` are `?T = null`; all covered by "absent" tests (Tasks 3, 4, 6). ✅
- **Enrichment:** `DateTimeImmutable` (UTC) for `dt`/`sunrise`/`sunset` (Tasks 5, 6); `PartOfDay` for `pod` (Tasks 2, 3, 7); `dt_txt` stays string (Task 6). ✅
- **Type consistency:** property names (`feelsLike`, `tempMin`, `grndLevel`, `dewPoint`, `threeHour`, `dtTxt`) identical across DTO definitions, `Produces` interfaces, and tests. ✅
- **`pop` casting:** JSON `0`/`1` decode as int; cast to float, tests assert `0.0`/`toBe(0.48)`. ✅
- **Fixture index risk:** the one runtime assumption (first-rain at index 9) has an explicit verification/correction step (Task 7, Step 5). ✅
