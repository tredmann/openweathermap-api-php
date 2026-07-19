# OpenWeatherMap Current Weather API — Design

**Date:** 2026-07-19
**Status:** Approved
**Scope:** Support for the OpenWeatherMap Current Weather endpoint
(`/data/2.5/weather`), by coordinates. Adds one Saloon request, one response DTO
(`CurrentWeatherResponse`), one new nested DTO (`CurrentSys`), a `Snow` DTO, a
`Client::currentWeather()` facade method, and a shared `AccumulationPeriod` enum.
It **reworks the existing `Rain` DTO** (a pre-release breaking change) so that one
`Rain`/`Snow` shape serves both the forecast and current-weather endpoints.

## Goal

Fetch the current weather for a pair of coordinates in one line, receiving a typed
DTO, while keeping the quality gate green (Pest 4, PHPStan level 8, Pint PSR-12,
Rector 2).

```php
$client  = new OpenWeatherMap\Client($apiKey);
$weather = $client->currentWeather(52.4124, 13.2731); // ?CurrentWeatherResponse

$weather->main->temperature;              // float
$weather->sys->country;                   // ?string  "DE"
$weather->rain?->volume;                  // ?float    mm
$weather->rain?->accumulationPeriod;      // AccumulationPeriod::OneHour
```

## Decisions (from brainstorming)

- **Lookup scope:** coordinates only — `currentWeather(lat, lon, units?, lang?)`,
  mirroring `forecast()`. Name/zip lookups go through the existing geocoding
  methods. The endpoint's native `q`/`id`/`zip` params are **not** exposed.
- **`sys` block:** modeled as a new `CurrentSys` DTO, **not** reused from the
  forecast `Sys` (which holds only `partOfDay`). The two share a JSON key but have
  incompatible contents. Keeps the one-DTO-per-JSON-block convention.
- **Rain/Snow consolidation:** the forecast `3h` key and the current-weather `1h`
  key are collapsed into one shape — an `AccumulationPeriod` enum plus a `volume`
  float — rather than separate `oneHour`/`threeHour` fields or duplicate classes.
  This enriches the magic block key into an enum exactly as `pod` → `PartOfDay`.
  One `Rain` and one `Snow` DTO then serve both endpoints. This **changes the
  existing `Rain` public shape** (`->threeHour` → `->volume` + `->accumulationPeriod`),
  accepted because the library is pre-release.
- **Snow:** built now (previously "Not yet built"), structurally identical to
  `Rain`, since current-weather responses commonly include `snow.1h` in winter.
- **Field naming:** `accumulationPeriod` (enum) + `volume` (float, mm) — `volume`
  is OpenWeatherMap's own term for the value; `accumulationPeriod` spells out the
  window per the repo's full-domain-English bias.
- **Error handling:** Saloon default — the connector does **not** throw.
  `currentWeather()` returns `null` on non-2xx (mirrors `forecast()`); the public
  `$connector` property remains the escape hatch for the raw response.

## Endpoint reference

- Base URL: `https://api.openweathermap.org` (unchanged; `appid` injected by the
  connector's `defaultQuery()`).

| Endpoint | Path | Required query | Optional query | Response |
|---|---|---|---|---|
| Current weather | `/data/2.5/weather` | `lat`, `lon` | `units`, `lang` | single JSON weather object |

No `cnt` — the current-weather endpoint does not support it. `units`/`lang` are
added to the query only when non-null, same pattern as `ForecastRequest`.

## Enum (`src/Enums/`)

```php
enum AccumulationPeriod: string
{
    case OneHour = '1h';
    case ThreeHour = '3h';
}
```

Used by both `Rain` and `Snow`. `from()` is used in the factory (intentionally
throws on an unexpected key, matching the `PartOfDay` convention).

## Request (`src/Http/Requests/CurrentWeatherRequest.php`)

`final class CurrentWeatherRequest extends Saloon\Http\Request`, structured exactly
like `ForecastRequest`:

- `CurrentWeatherRequest(float $latitude, float $longitude, ?Units $units = null, ?Language $language = null)`
- `resolveEndpoint(): '/data/2.5/weather'`
- `defaultQuery()`: `lat`, `lon` always; `units`/`lang` appended only when set.
- `createDtoFromResponse()`: return `null` on a non-successful response; otherwise
  `CurrentWeatherResponse::fromArray($response->json())`.

## DTOs (`src/Data/`)

All `final readonly class` with constructor property promotion, a static
`fromArray(array $data): self`, explicit scalar casts, and per-`@param` docblocks
with units/meaning — matching every existing DTO. Unix timestamps become UTC
`DateTimeImmutable` via the `new DateTimeImmutable('@' . $unix)->setTimezone(new DateTimeZone('UTC'))`
pattern (the `City::timestamp()` private helper).

### `Rain` (reworked) and `Snow` (new)

Both read a single-key block (`rain`/`snow`) whose only key is `1h` or `3h`:

| JSON block | Property | Type | Notes |
|---|---|---|---|
| `1h` / `3h` (the key) | `accumulationPeriod` | `AccumulationPeriod` | Enum from the block key |
| value under that key | `volume` | `float` | Precipitation volume, mm |

Factory reads the block key with `array_key_first($data)` → `AccumulationPeriod::from((string) $key)`,
and the value → `(float) $data[$key]`. `Snow` is byte-for-byte identical to `Rain`
apart from class name and docblocks.

`ForecastItem::rain()` (the private nullable-child helper) is structurally
unchanged — it still returns `Rain::fromArray($data['rain'])`; only `Rain`'s
internals change.

### `CurrentSys` (block `sys`)

| JSON key | Property | Type | Notes |
|---|---|---|---|
| `type` | `type` | `?int` | OWM internal; omitted for some stations → `null` (isset guard) |
| `id` | `id` | `?int` | OWM internal station id; omitted for some stations → `null` |
| `country` | `country` | `?string` | ISO 3166 country code (e.g. `"DE"`); `null` when omitted |
| `sunrise` | `sunrise` | `DateTimeImmutable` | UTC |
| `sunset` | `sunset` | `DateTimeImmutable` | UTC |

`type`, `id`, `country` are nullable with `isset` guards; `sunrise`/`sunset` are
required (always present in a current-weather `sys`).

### `CurrentWeatherResponse` (mirrors `ForecastResponse`)

| JSON key | Property | Type | Notes |
|---|---|---|---|
| `coord` | `coordinates` | `Coordinates` | Reused DTO |
| `weather` | `weather` | `list<Weather>` | Reused DTO; `array_map(Weather::fromArray(...), …)` |
| `base` | `base` | `string` | OWM internal (e.g. `"stations"`) |
| `main` | `main` | `MainWeather` | Reused DTO |
| `wind` | `wind` | `Wind` | Reused DTO |
| `clouds` | `clouds` | `Clouds` | Reused DTO |
| `dt` | `dateTime` | `DateTimeImmutable` | UTC |
| `sys` | `sys` | `CurrentSys` | New DTO |
| `timezone` | `timezone` | `int` | Shift in seconds from UTC |
| `id` | `id` | `int` | City id |
| `name` | `name` | `string` | City name |
| `cod` | `statusCode` | `string` | Cast to string, matching `ForecastResponse` |
| `visibility` | `visibility` | `?int` | Metres (max 10000); `null` when omitted |
| `rain` | `rain` | `?Rain` | Present only when reported (isset guard + private helper) |
| `snow` | `snow` | `?Snow` | Present only when reported (isset guard + private helper) |

Constructor orders required fields first, then the three nullable fields
(`visibility`, `rain`, `snow`) with `null` defaults — matching `ForecastItem`.
`rain`/`snow` use a private helper each (mirroring `ForecastItem::rain()`) that
narrows the nested array with a local `/** @var array<string, mixed> */` before
calling the child factory.

## Client facade (`src/Client.php`)

One method added to the existing `final readonly class Client`:

```php
public function currentWeather(
    float $latitude,
    float $longitude,
    ?Units $units = null,
    ?Language $language = null,
): ?CurrentWeatherResponse;
```

Sends `CurrentWeatherRequest` through `$this->connector` and follows the
`forecast()` shape: `return $dto instanceof CurrentWeatherResponse ? $dto : null;`.

## Tests & fixtures (`tests/`)

Fixture (`tests/Fixtures/`):
- `current-weather.json` — a realistic response including a full `sys` block
  (`type`, `id`, `country`, `sunrise`, `sunset`), `rain.1h`, and `snow.1h`, so the
  integration test hydrates the whole tree in one pass. The existing
  `forecast-401.json` is reused for the client rejection test.

Tests, following existing conventions (`loadFixture`, JSON-shaped `fromArray`
inputs, full-property-name assertions):
- `tests/Data/CurrentWeatherResponseTest.php` — integration hydrate from the
  fixture; assert nested DTOs, `statusCode` is a string, `dateTime` is UTC, and
  `rain`/`snow`/`visibility` hydrate.
- `tests/Data/CurrentSysTest.php` — all fields; `type`/`id`/`country` present and
  absent (nullable both ways); `sunrise`/`sunset` UTC.
- `tests/Data/SnowTest.php` — `1h` and `3h` keys both map to the correct
  `AccumulationPeriod` and `volume`.
- `tests/Data/RainTest.php` (updated) — new `accumulationPeriod`/`volume` shape,
  both `1h` and `3h` keys.
- `tests/Data/ForecastItemTest.php` (updated) — rain assertions move to
  `->accumulationPeriod` / `->volume`.
- `tests/Enums/AccumulationPeriodTest.php` — both cases resolve from `'1h'`/`'3h'`.
- `tests/Http/CurrentWeatherRequestTest.php` — endpoint path and query building,
  with and without `units`/`lang`.
- `tests/ClientTest.php` additions — `currentWeather` returns a hydrated
  `CurrentWeatherResponse` on 200 and `null` on a non-2xx (Saloon `MockClient`,
  matching the existing client tests).

## Docs

- `CLAUDE.md`: update the units table (`rain.threeHour` → `volume` +
  `accumulationPeriod`); update the nullability list (`rain` block now yields a
  `Rain`; add `snow`, `sys.type`, `sys.id`, `sys.country`, `visibility` for current
  weather); note `AccumulationPeriod` in the enrichment section alongside
  `PartOfDay`; drop `Snow` from "Not yet built"; note the current-weather request
  now exists.
- `README`: document `currentWeather()`.

## Quality gates

Pest green (output pristine) · PHPStan level 8 `[OK] No errors` · Pint PSR-12 ·
Rector `process --dry-run` clean. Every new file starts with
`declare(strict_types=1);`.

## Out of scope

- `toArray()` / serialization back to JSON.
- The endpoint's native `q` / `id` / `zip` lookup params (geocoding covers these).
- One Call / air-pollution / other endpoints.
