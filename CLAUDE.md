# CLAUDE.md — Conventions for this repository

Guidance for AI agents (and humans) working on `tredmann/openweathermap-api-php`,
a PHP 8.5 client/library for the OpenWeatherMap forecast API. Follow these
conventions; they are already applied consistently across `src/` and `tests/`.

## Project shape

- **PHP `>=8.5`.** Use modern idioms (readonly classes, constructor property
  promotion, first-class callable syntax, `new X()->method()` without parens).
- PSR-4 autoload: `OpenWeatherMap\` → `src/`.
- DTOs live in `src/Data` (namespace `OpenWeatherMap\Data`). Enums live in
  `src/Enums` (namespace `OpenWeatherMap\Enums`).
- HTTP layer uses **Saloon 4**: the `OpenWeatherMapConnector` plus per-endpoint
  request classes in `src/Http/Requests` (forecast, current weather, geocoding).

## Quality tools — all must stay green

Run before committing. Config files live at the repo root.

| Tool | Command | Standard |
|---|---|---|
| Pest 4 (tests) | `vendor/bin/pest` (or `composer test`) | all green, output pristine |
| PHPStan 2 | `vendor/bin/phpstan analyse` (or `composer stan`) | **level 8**, `[OK] No errors` |
| Pint | `vendor/bin/pint --test` (fix: `vendor/bin/pint`, or `composer lint`) | PSR-12 |
| Rector 2 | `vendor/bin/rector process --dry-run` (apply: `... process`) | no regressions |

Rules:
- **Never** lower the PHPStan level, add a baseline, or add `@phpstan-ignore` /
  `ignoreErrors` to make analysis pass. Fix the cause at the source — usually a
  missing explicit cast or a more precise array-shape annotation.
- `rector.php` uses `LevelSetList::UP_TO_PHP_85` + `SetList::CODE_QUALITY`.
- Every PHP file starts with `declare(strict_types=1);`.

## DTO conventions

Every DTO follows the same shape — match it exactly when adding new ones:

- `final readonly class` with **constructor property promotion**.
- A static factory `public static function fromArray(array $data): self` that
  maps the decoded JSON and recurses into child DTOs.
- **Explicit cast on every scalar** read from `$data` (`(int)`, `(float)`,
  `(string)`) so no `mixed` leaks into a typed property — this is what keeps
  PHPStan level 8 clean.
- `fromArray` carries `/** @param array<string, mixed> $data */`. Before passing
  a nested array to a child factory, narrow it with a local
  `/** @var array<string, mixed> $x */` (or `list<array<string, mixed>>` for a
  collection). See `ForecastItem::fromArray()` and `City::fromArray()`.
- Collections use `array_map(Child::fromArray(...), $items)` and the property is
  typed `array` with a `/** @param list<Child> $prop */` on the constructor.

### JSON keys vs. property names (important)

**The `$data['...']` keys read inside `fromArray()` are the raw API keys and
must never change** (`lat`, `grnd_level`, `temp_kf`, `3h`, `dt`, `pod`, `cod`,
`cnt`, …). Only the **PHP property names** are our own — and they are spelled
out in full domain English (see next section). The factory bridges the two:

```php
latitude: (float) $data['lat'],          // property `latitude` ← JSON key `lat`
groundLevel: (int) $data['grnd_level'],  // property `groundLevel` ← JSON key `grnd_level`
```

### Nullability (pragmatic)

Fields OpenWeatherMap omits under some conditions are nullable with a `null`
default and an `isset()` guard in the factory; core fields are required.

- **Nullable:** `rain`, `snow`, `wind.gust`, `main.sea_level`, `main.grnd_level`,
  `visibility`, `main.dew_point`, `main.temp_kf`, `sys.type`, `sys.id`,
  `sys.country` (current weather).
- Pattern: `gust: isset($data['gust']) ? (float) $data['gust'] : null,` and a
  private helper for nullable object children (see `ForecastItem::rain()`).

### Light enrichment

- Unix timestamps (`dt`, `sunrise`, `sunset`) become `DateTimeImmutable` in
  **UTC**: `new DateTimeImmutable('@' . $unix)->setTimezone(new DateTimeZone('UTC'))`.
- `sys.pod` becomes the `OpenWeatherMap\Enums\PartOfDay` enum (`from()` —
  intentionally throws on an unexpected value).
- A rain/snow block's single key (`1h`/`3h`) becomes the
  `OpenWeatherMap\Enums\AccumulationPeriod` enum (`from()` — throws on an
  unexpected key), and its value becomes `volume` (mm).
- `main.aqi` becomes the `OpenWeatherMap\Enums\AirQualityIndex` enum (`from()` —
  intentionally throws on a value outside 1–5).
- `dt_txt` stays a plain `string` (`dateTimeText`).
- Everything else stays a scalar. No value objects for temperature/wind/etc.

## Doc comments

Every DTO and enum carries doc comments; keep this style when editing or adding:

- **Class docblock:** one-line purpose + `@see https://openweathermap.org/api/forecast5?collection=current_forecast`
  (the official endpoint docs — consult it when unsure what a field means).
- **Constructor docblock:** one `@param` line per property with a short
  description **and its unit**. Keep the generic annotations PHPStan needs
  (`@param list<Weather> $weather`) in the same block.

Units reference (metric assumed; the actual unit follows the request's `units`
parameter — default Kelvin, metric = °C, imperial = °F for temperatures):

| Field | Unit / meaning |
|---|---|
| temperatures (`temperature`, `feelsLike`, `temperatureMin/Max`, `dewPoint`) | °C / K / °F per `units` |
| `pressure`, `seaLevel`, `groundLevel` | hPa |
| `humidity`, `cloudiness` | percent (0–100) |
| `visibility` | metres (max 10000) |
| `wind.speed`, `wind.gust` | m/s (metric) or mph (imperial) |
| `wind.degrees` | meteorological wind direction (0–360) |
| `rain.volume`, `snow.volume` | mm over the accumulation window (`accumulationPeriod`) |
| `probabilityOfPrecipitation` | 0..1 |
| `temperatureKf`, `message`, `statusCode` | OpenWeatherMap internal fields |
| `co`, `no`, `no2`, `o3`, `so2`, `pm2_5`, `pm10`, `nh3` (pollutant concentrations) | µg/m³ |
| `airQualityIndex` | index 1 (Good) – 5 (Very Poor) |

## Attribute naming — full names, no abbreviations

Public property names are spelled out in full domain English. When you add a new
field, expand any API shorthand rather than mirroring the JSON key. Established
renames (JSON key → property):

| JSON | Property | | JSON | Property |
|---|---|---|---|---|
| `lat` | `latitude` | | `dt` | `dateTime` |
| `lon` | `longitude` | | `dt_txt` | `dateTimeText` |
| `all` | `cloudiness` | | `pop` | `probabilityOfPrecipitation` |
| `deg` | `degrees` | | `cod` | `statusCode` |
| `temp` | `temperature` | | `cnt` | `count` |
| `temp_min` | `temperatureMin` | | `pod` | `partOfDay` |
| `temp_max` | `temperatureMax` | | `coord` | `coordinates` |
| `grnd_level` | `groundLevel` | | `temp_kf` | `temperatureKf` |
| `co` | `carbonMonoxide` | | `so2` | `sulphurDioxide` |
| `no` | `nitrogenMonoxide` | | `pm2_5` | `fineParticulateMatter` |
| `no2` | `nitrogenDioxide` | | `pm10` | `coarseParticulateMatter` |
| `o3` | `ozone` | | `nh3` | `ammonia` |

Style: noun-first for min/max (`temperatureMin`, not `minTemperature`). Names
already full words are kept as-is (`seaLevel`, `dewPoint`, `feelsLike`,
`threeHour`, `pressure`, `humidity`, `speed`, `gust`, `visibility`, `sunrise`,
`sunset`, `population`, `timezone`, `country`, `id`, `name`, `description`,
`icon`, `message`). Structural block names are kept (`main`, `weather`,
`clouds`, `wind`, `sys`, `list`, `city`). Class and enum-case names are not
abbreviations and are unchanged.

## Testing conventions

- Pest 4. Tests live in `tests/`, one file per DTO under `tests/Data/`.
- **Use `loadFixture(string): array`** (defined in `tests/Pest.php`) to load a
  decoded JSON fixture — **not** `fixture()`, which is Pest's built-in that
  returns a file *path*. This clash is why our helper is named `loadFixture`.
- The full sample response lives at `tests/Fixtures/forecast.json`; the
  integration test hydrates the whole tree from it.
- In unit tests, `fromArray()` **inputs are JSON-shaped**, so their array keys
  stay the raw snake_case API keys (`temp_max`, `feels_like`, `dt_txt`). Only
  the **assertions** use the full property names (`$item->main->temperatureMax`).
- Cover nullable fields both ways (present and absent) and enrichment
  (enum both cases, UTC timestamps).

## Not yet built (intended next steps)

- `toArray()` / serialization back to JSON.

## Docs

- Design spec: `docs/superpowers/specs/2026-07-19-forecast-dtos-design.md`
  (keep its DTO field tables in sync when property names change).
- Implementation plan: `docs/superpowers/plans/2026-07-19-forecast-dtos.md`.
