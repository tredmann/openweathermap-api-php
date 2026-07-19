# OpenWeatherMap Geocoding API — Design

**Date:** 2026-07-19
**Status:** Approved
**Scope:** Full support for the OpenWeatherMap Geocoding API — direct (by name),
reverse (by coordinates), and zip (by postal code). Adds two response DTOs, three
Saloon requests on the existing connector, and three client facade methods. The
existing forecast layer and its DTOs are **not** changed by this work.

## Goal

Let a caller resolve place names ⇄ coordinates in one line, receiving typed DTOs,
while keeping the quality gate green (Pest 4, PHPStan level 8, Pint PSR-12,
Rector 2).

```php
$client = new OpenWeatherMap\Client($apiKey);

$matches = $client->geocode('London,GB', limit: 5);   // list<GeoLocation>
$here    = $client->reverseGeocode(51.5098, -0.1180); // list<GeoLocation>
$zip     = $client->geocodeZip('90210,US');           // ?ZipLocation
```

## Decisions (from brainstorming)

- **Scope:** all three endpoints (`direct`, `reverse`, `zip`) shipped together as
  one cohesive feature.
- **DTO structure:** two precise DTOs rather than one unified nullable DTO.
  `GeoLocation` serves `direct` + `reverse`; `ZipLocation` serves `zip`. Neither
  carries a field that is always-null for its endpoint — this keeps PHPStan
  level 8 clean with the established explicit-cast pattern.
- **`local_names`:** modeled as `array<string, string> $localNames`, defaulting to
  `[]` when the API omits it. It is a flat map of language-code → localized name;
  per the repo's "no value objects, keep scalars" convention a typed array beats a
  wrapper class.
- **Coordinates:** exposed as flat `float $latitude` / `float $longitude` directly
  on each DTO, **not** nested in the existing `Coordinates` DTO. The geocoding JSON
  returns `lat`/`lon` flat (no `coord` wrapper), so reusing `Coordinates` would
  invent structure the API does not have.
- **Client method names:** verb-style — `geocode`, `reverseGeocode`, `geocodeZip`.
- **Error handling:** Saloon default — the connector does **not** throw. Array
  endpoints return `[]` on non-2xx or empty result; `geocodeZip` returns `null` on
  non-2xx (mirrors `forecast()`). The public `$connector` property remains the
  escape hatch to distinguish "no match" from an HTTP error.

## Endpoint reference

- Base URL: `https://api.openweathermap.org` (unchanged; `appid` injected by the
  connector's `defaultQuery()`).

| Endpoint | Path | Required query | Optional query | Response |
|---|---|---|---|---|
| Direct | `/geo/1.0/direct` | `q` | `limit` | JSON array of location objects |
| Reverse | `/geo/1.0/reverse` | `lat`, `lon` | `limit` | JSON array of location objects |
| Zip | `/geo/1.0/zip` | `zip` | — | single JSON location object |

`q` is the raw OpenWeatherMap query string ("city name, state code (US only),
country code", comma-separated). `zip` is "postal code, country code",
comma-separated. `limit` is added to the query only when non-null (same pattern as
`cnt` in `ForecastRequest`). `limit` maxes at 5 per the API; we do not clamp it —
we forward whatever the caller passes.

## Requests (`src/Http/Requests/`)

Three `final class ... extends Saloon\Http\Request`, structured exactly like
`ForecastRequest`:

- `DirectGeocodingRequest(string $query, ?int $limit = null)`
- `ReverseGeocodingRequest(float $latitude, float $longitude, ?int $limit = null)`
- `ZipGeocodingRequest(string $zip)`

`createDtoFromResponse()`:

- Direct / reverse: return `list<GeoLocation>`. On a non-successful response return
  `[]`; otherwise `array_map(GeoLocation::fromArray(...), $data)` over the decoded
  array (each element narrowed with a local `/** @var array<string, mixed> */`).
- Zip: return `?ZipLocation`. On a non-successful response return `null`; otherwise
  `ZipLocation::fromArray($data)`.

## DTOs (`src/Data/`)

Both `final readonly class` with constructor property promotion, a static
`fromArray(array $data): self`, explicit scalar casts, and per-`@param`
docblocks with units/meaning — matching every existing DTO.

### `GeoLocation` (direct + reverse)

| JSON key | Property | Type | Notes |
|---|---|---|---|
| `name` | `name` | `string` | Location name |
| `local_names` | `localNames` | `array<string, string>` | Language-code → localized name; absent → `[]` |
| `lat` | `latitude` | `float` | |
| `lon` | `longitude` | `float` | |
| `country` | `country` | `string` | ISO 3166 country code (e.g. `"GB"`) |
| `state` | `state` | `?string` | Present where applicable; absent → `null` (isset guard) |

`localNames` factory: when `local_names` is present, narrow it with a local
`/** @var array<string, mixed> */`, then cast each value `(string)` (drops any
non-string entries into strings) to satisfy `array<string, string>`; when absent,
`[]`.

### `ZipLocation` (zip)

| JSON key | Property | Type | Notes |
|---|---|---|---|
| `zip` | `zip` | `string` | The postal code queried |
| `name` | `name` | `string` | Location name |
| `lat` | `latitude` | `float` | Postal-code centroid |
| `lon` | `longitude` | `float` | Postal-code centroid |
| `country` | `country` | `string` | ISO 3166 country code |

No `local_names`, no `state` — the zip endpoint returns neither.

## Client facade (`src/Client.php`)

Three methods added to the existing `final readonly class Client`:

```php
/** @return list<GeoLocation> */
public function geocode(string $query, ?int $limit = null): array;

/** @return list<GeoLocation> */
public function reverseGeocode(float $latitude, float $longitude, ?int $limit = null): array;

public function geocodeZip(string $zip): ?ZipLocation;
```

Each sends the matching request through `$this->connector` and returns
`->dto()`. For the array methods, `dto()` already yields `list<GeoLocation>` (or
`[]`) from `createDtoFromResponse`; the method annotates and returns it. For zip,
follow the `forecast()` shape: `return $dto instanceof ZipLocation ? $dto : null;`.

## Tests & fixtures (`tests/`)

Fixtures (`tests/Fixtures/`):
- `geocoding-direct.json` — array; include a London entry with `local_names` and
  `state`, plus one entry without `state`.
- `geocoding-reverse.json` — array of location objects.
- `geocoding-zip.json` — single object (`90210,US` → Beverly Hills).

Tests, following existing conventions (`loadFixture`, JSON-shaped `fromArray`
inputs, full-property-name assertions):
- `tests/Data/GeoLocationTest.php` — `localNames` present and absent, `state`
  present and absent, flat lat/lon floats, country code.
- `tests/Data/ZipLocationTest.php` — all fields hydrate; lat/lon floats.
- `tests/Http/DirectGeocodingRequestTest.php`,
  `tests/Http/ReverseGeocodingRequestTest.php`,
  `tests/Http/ZipGeocodingRequestTest.php` — endpoint path and query building,
  `limit` present and absent.
- `tests/ClientTest.php` additions — `geocode` returns a `list<GeoLocation>`,
  empty list on non-2xx, `reverseGeocode` list, `geocodeZip` returns a
  `ZipLocation` and `null` on non-2xx (Saloon `MockClient`, matching the existing
  client tests).

## Quality gates

Pest green (output pristine) · PHPStan level 8 `[OK] No errors` · Pint PSR-12 ·
Rector `process --dry-run` clean. Every new file starts with
`declare(strict_types=1);`. No new enums.

## Out of scope

- `toArray()` / serialization back to JSON.
- Clamping or validating `limit` / `q` / `zip` shapes beyond forwarding them.
- The deprecated built-in geocoding on the weather/forecast endpoints (`q`, `id`,
  `zip` as forecast params) — unrelated to this dedicated Geocoding API.
