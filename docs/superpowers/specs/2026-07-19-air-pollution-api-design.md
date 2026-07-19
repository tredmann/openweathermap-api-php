# OpenWeatherMap Air Pollution API — Design

**Date:** 2026-07-19
**Status:** Approved
**Scope:** The current and forecast Air Pollution endpoints — response DTOs, an `AirQualityIndex` enum, two Saloon request classes, two `Client` methods, and Pest tests with fixtures. The **history** endpoint (which additionally requires `start`/`end` timestamps) is explicitly out of scope for this iteration but the DTOs are designed to be reused by it later.

## Goal

Let a caller fetch air-quality data for a coordinate as immutable, strongly-typed PHP 8.5 objects, following the same conventions already applied across `src/Data`, `src/Enums`, and `src/Http/Requests`. All four quality gates (Pest, PHPStan level 8, Pint/PSR-12, Rector) must stay green.

## The API

Both endpoints return the **identical envelope** — the current endpoint's `list` holds exactly one entry; the forecast endpoint's holds many (hourly).

```json
{
  "coord": { "lon": 50, "lat": 50 },
  "list": [
    {
      "main": { "aqi": 1 },
      "components": {
        "co": 201.94, "no": 0.01, "no2": 0.77, "o3": 68.66,
        "so2": 0.64, "pm2_5": 0.5, "pm10": 0.54, "nh3": 0.12
      },
      "dt": 1605182400
    }
  ]
}
```

Key differences from the weather endpoints:

- **No `units` or `lang` query parameters** — the API accepts only `lat`/`lon`.
- **Nothing is nullable.** `coord`, `main.aqi`, all eight `components`, and `dt` are always present. This makes these DTOs simpler than the weather DTOs — no `isset()` guards, no `null` defaults.

Endpoints:

| Purpose | Endpoint |
|---|---|
| Current | `/data/2.5/air_pollution` |
| Forecast | `/data/2.5/air_pollution/forecast` |

## Architecture

- Response modelled as a tree of `final readonly` DTOs under `src/Data` (namespace `OpenWeatherMap\Data`), each with a static `fromArray(array $data): self` factory that recurses into child factories and applies an explicit scalar cast on every value read from the decoded JSON (keeps PHPStan level 8 clean).
- One `int`-backed enum under `src/Enums`.
- Two per-endpoint Saloon `Request` classes under `src/Http/Requests`, both parsing through `AirPollutionResponse::fromArray()`.
- Two thin `Client` methods delegating to the connector, guarding the returned DTO with `instanceof` like the existing methods.

## Enum — `src/Enums/AirQualityIndex.php`

`int`-backed enum for the `main.aqi` 1–5 scale, using OpenWeatherMap's qualitative labels. Follows the `PartOfDay` pattern: hydrated with `from()`, which **intentionally throws** on a value outside 1–5.

```php
enum AirQualityIndex: int
{
    case Good = 1;
    case Fair = 2;
    case Moderate = 3;
    case Poor = 4;
    case VeryPoor = 5;
}
```

## DTO tree

All DTOs live in `src/Data` (namespace `OpenWeatherMap\Data`). All fields are required and non-null.

### `AirPollutionResponse`
The shared envelope for both endpoints.

| JSON | Property | Type |
|---|---|---|
| `coord` | `coordinates` | `Coordinates` (existing DTO, reused) |
| `list` | `list` | `list<AirPollutionItem>` |

### `AirPollutionItem`
One reading. The API's single-field `main` block (`{ "aqi": N }`) is **flattened** directly into this item as `airQualityIndex` — a one-field `Main` DTO would be over-engineering.

| JSON | Property | Type |
|---|---|---|
| `main.aqi` | `airQualityIndex` | `AirQualityIndex` |
| `components` | `components` | `AirComponents` |
| `dt` | `dateTime` | `DateTimeImmutable` (UTC, from the Unix timestamp) |

### `AirComponents`
The eight pollutant concentrations, all `float`, all in **µg/m³**. Full-English property names (per the repo's "expand all shorthand" convention) bridge the raw chemical-shorthand keys.

| JSON | Property | Meaning |
|---|---|---|
| `co` | `carbonMonoxide` | Carbon monoxide |
| `no` | `nitrogenMonoxide` | Nitrogen monoxide |
| `no2` | `nitrogenDioxide` | Nitrogen dioxide |
| `o3` | `ozone` | Ozone |
| `so2` | `sulphurDioxide` | Sulphur dioxide |
| `pm2_5` | `fineParticulateMatter` | Fine particulate matter (≤ 2.5 µm) |
| `pm10` | `coarseParticulateMatter` | Coarse particulate matter (≤ 10 µm) |
| `nh3` | `ammonia` | Ammonia |

## Enrichment rules

- `dt` → `DateTimeImmutable` constructed from the Unix timestamp in UTC (`new DateTimeImmutable('@' . $unix)->setTimezone(new DateTimeZone('UTC'))`), matching the weather DTOs.
- `main.aqi` → `AirQualityIndex` enum via `from()`.
- Everything else stays a scalar `float`.

## Request classes — `src/Http/Requests`

Both are `GET`, take `lat`/`lon` only, and parse via `AirPollutionResponse::fromArray()`.

### `CurrentAirPollutionRequest`
- `resolveEndpoint()` → `/data/2.5/air_pollution`
- `defaultQuery()` → `['lat' => $latitude, 'lon' => $longitude]`
- `createDtoFromResponse()` → **`?AirPollutionItem`**: returns `null` on a non-2xx response or an empty `list`; otherwise unwraps `list[0]`.

### `ForecastAirPollutionRequest`
- `resolveEndpoint()` → `/data/2.5/air_pollution/forecast`
- `defaultQuery()` → `['lat' => $latitude, 'lon' => $longitude]`
- `createDtoFromResponse()` → **`?AirPollutionResponse`**: returns `null` on a non-2xx response; otherwise the full envelope.

## Client methods — `src/Client.php`

```php
public function currentAirPollution(float $latitude, float $longitude): ?AirPollutionItem
public function forecastAirPollution(float $latitude, float $longitude): ?AirPollutionResponse
```

Both delegate to `$this->connector->send(...)->dto()` and apply the same `instanceof` guard as the existing methods (returning the DTO or `null`).

## Error handling

Consistent with the rest of the client: any non-2xx response yields `null` (both methods), and the raw Saloon response remains reachable through the public `$connector` property when the caller needs the failure reason. The `AirQualityIndex` enum and the UTC timestamp conversion are the only points that can throw, and only on malformed data outside the documented contract — this is the same intentional behaviour as `PartOfDay`.

## Testing

Pest 4, following existing conventions (`loadFixture()` for decoded fixtures, JSON-shaped/snake_case keys in `fromArray()` inputs, full property names in assertions).

**Fixtures** (`tests/Fixtures/`):
- `air-pollution.json` — current response, `list` with one entry.
- `air-pollution-forecast.json` — forecast response, `list` with multiple entries.

**Unit tests:**
- `tests/Enums/AirQualityIndexTest.php` — a valid case maps correctly; `from()` throws on an out-of-range value.
- `tests/Data/AirComponentsTest.php` — all eight properties hydrate with the right values and casts.
- `tests/Data/AirPollutionItemTest.php` — `aqi` → enum, `dt` → UTC `DateTimeImmutable`, components hydrate.
- `tests/Data/AirPollutionResponseTest.php` — full envelope hydrates from the fixture (coordinates + list of items).

**HTTP tests** (`tests/Http/`, Saloon mock client, matching existing `*RequestTest` style):
- `CurrentAirPollutionRequestTest.php` — endpoint URL, query params, unwraps to a single `AirPollutionItem`, `null` on failure.
- `ForecastAirPollutionRequestTest.php` — endpoint URL, query params, returns the full `AirPollutionResponse`, `null` on failure.

**Client tests** (`tests/ClientTest.php`): both new methods return the expected DTO on success and `null` on failure.

## Out of scope

- The **history** endpoint (`/data/2.5/air_pollution/history`, requires `start`/`end` Unix timestamps). The DTOs above are designed so it can be added later as a third request + `Client` method reusing `AirPollutionResponse`.
- `toArray()` / serialization back to JSON (tracked separately as a repo-wide "next step").

## Documentation follow-up

When this ships, extend `CLAUDE.md`:
- Add the four new JSON→property renames to the "Attribute naming" table (`co`→`carbonMonoxide`, etc.).
- Note the `AirQualityIndex` enrichment alongside `PartOfDay` and `AccumulationPeriod`.
- Add the µg/m³ pollutant units and the AQI 1–5 index to the units reference table.
