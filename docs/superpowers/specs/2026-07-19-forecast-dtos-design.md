# OpenWeatherMap Forecast DTOs — Design

**Date:** 2026-07-19
**Status:** Approved
**Scope:** Response DTOs for the OpenWeatherMap 5-day / 3-hour forecast endpoint, plus quality-tool configuration and Pest tests. The HTTP client layer (Saloon) is explicitly out of scope for this iteration.

## Goal

Model the JSON returned by an OpenWeatherMap forecast call as a tree of immutable, strongly-typed PHP 8.5 data objects that a client layer can later hydrate. Everything must pass Laravel Pint (PSR-12) and PHPStan level 8, and be covered by Pest tests driven from a real sample response.

## Architecture

- A tree of `final readonly` classes under `src/Data` (namespace `OpenWeatherMap\Data`).
- Each DTO uses promoted constructor properties and exposes a static `fromArray(array $data): self` factory.
- Parent factories recurse into child factories (`ForecastResponse::fromArray` → `City` + `ForecastItem[]` → `MainWeather`, `Weather[]`, `Wind`, …).
- No HTTP / Saloon coupling in this iteration — these are pure data objects.
- Every value read from the decoded JSON is explicitly cast (`(float)`, `(int)`, `(string)`) inside `fromArray`, so no `mixed` leaks into typed properties. This is what keeps PHPStan level 8 clean; decoded input is treated as `array<string, mixed>` and narrowed via casts.

## Enrichment rules (light enrichment)

- `dt`, `sunrise`, `sunset` → `DateTimeImmutable` constructed from the Unix timestamp in UTC.
- `sys.pod` → `OpenWeatherMap\Enums\PartOfDay` enum.
- `dt_txt` → kept as a `string`.
- All other values stay as scalars (`float` / `int` / `string`).

## Nullability rules (pragmatic)

Fields that OpenWeatherMap omits under some conditions are nullable with a `null` default; core fields stay required and non-null.

- **Nullable:** `rain`, `wind.gust`, `main.sea_level`, `main.grnd_level`, `visibility`, `main.dew_point`, `main.temp_kf`.
- **Required:** everything else (`temp`, `dt`, `weather`, `pop`, `clouds`, etc.).

## DTO tree

All DTOs live in `src/Data` (namespace `OpenWeatherMap\Data`) unless noted.

### `ForecastResponse`
| JSON | Property | Type |
|---|---|---|
| `cod` | `statusCode` | `string` |
| `message` | `message` | `float` |
| `cnt` | `count` | `int` |
| `list` | `list` | `list<ForecastItem>` |
| `city` | `city` | `City` |

### `ForecastItem`
| JSON | Property | Type |
|---|---|---|
| `dt` | `dateTime` | `DateTimeImmutable` |
| `main` | `main` | `MainWeather` |
| `weather` | `weather` | `list<Weather>` |
| `clouds` | `clouds` | `Clouds` |
| `wind` | `wind` | `Wind` |
| `visibility` | `visibility` | `?int` |
| `pop` | `probabilityOfPrecipitation` | `float` |
| `sys` | `sys` | `Sys` |
| `dt_txt` | `dateTimeText` | `string` |
| `rain` | `rain` | `?Rain` |

### `MainWeather`
| JSON | Property | Type |
|---|---|---|
| `temp` | `temperature` | `float` |
| `feels_like` | `feelsLike` | `float` |
| `temp_min` | `temperatureMin` | `float` |
| `temp_max` | `temperatureMax` | `float` |
| `pressure` | `pressure` | `int` |
| `humidity` | `humidity` | `int` |
| `sea_level` | `seaLevel` | `?int` |
| `grnd_level` | `groundLevel` | `?int` |
| `temp_kf` | `temperatureKf` | `?float` |
| `dew_point` | `dewPoint` | `?float` |

### `Weather`
| JSON | Property | Type |
|---|---|---|
| `id` | `id` | `int` |
| `main` | `main` | `string` |
| `description` | `description` | `string` |
| `icon` | `icon` | `string` |

### `Clouds`
| JSON | Property | Type |
|---|---|---|
| `all` | `cloudiness` | `int` |

### `Wind`
| JSON | Property | Type |
|---|---|---|
| `speed` | `speed` | `float` |
| `deg` | `degrees` | `int` |
| `gust` | `gust` | `?float` |

### `Rain`
| JSON | Property | Type |
|---|---|---|
| `3h` | `threeHour` | `float` |

### `Sys`
| JSON | Property | Type |
|---|---|---|
| `pod` | `partOfDay` | `PartOfDay` |

### `City`
| JSON | Property | Type |
|---|---|---|
| `id` | `id` | `int` |
| `name` | `name` | `string` |
| `coord` | `coordinates` | `Coordinates` |
| `country` | `country` | `string` |
| `population` | `population` | `int` |
| `timezone` | `timezone` | `int` |
| `sunrise` | `sunrise` | `DateTimeImmutable` |
| `sunset` | `sunset` | `DateTimeImmutable` |

### `Coordinates`
| JSON | Property | Type |
|---|---|---|
| `lat` | `latitude` | `float` |
| `lon` | `longitude` | `float` |

### `PartOfDay` (enum — `src/Enums`, namespace `OpenWeatherMap\Enums`)
String-backed enum:
- `Day = 'd'`
- `Night = 'n'`

## Quality tooling

Configs to create at the project root:

- **`pint.json`** — `{"preset": "psr12"}`, applied to `src` and `tests`.
- **`phpstan.neon`** — `level: 8`, `paths: [src, tests]`.
- **`rector.php`** — minimal config: PHP 8.5 + code-quality rule sets, targeting `src` and `tests`.
- **`phpunit.xml`** + **`tests/Pest.php`** — Pest bootstrap so the suite runs.
- **`composer.json` scripts** — `lint` (pint), `stan` (phpstan), `test` (pest).

## Testing (Pest)

- **Fixture:** the provided sample response stored verbatim at `tests/Fixtures/forecast.json`.
- **Integration test:** decode fixture → `ForecastResponse::fromArray()` → assert `count === 40`, `count(list) === 40`, `city->name === 'Teltow'`, `city->coordinates->latitude === 52.4124`, and `sunrise`/`sunset` are `DateTimeImmutable`.
- **Nullable coverage:** item 0 (clear sky) has `rain === null`; the first `light rain` item has `rain->threeHour === 0.48`.
- **Enrichment coverage:** `sys->partOfDay` resolves to `PartOfDay::Day` / `PartOfDay::Night`; `dateTime` is a `DateTimeImmutable` equal to the expected UTC instant.
- **Unit tests per DTO:** `fromArray()` tests for `Wind` (with and without `gust`), `MainWeather` (with and without optional fields), `Weather`, `Coordinates`, and the `PartOfDay` enum.

## Out of scope

- The Saloon HTTP client / connector / request classes.
- Serialization back to array/JSON (`toArray`).
- Value objects for temperature, wind, etc. (kept as scalars per the light-enrichment decision).
