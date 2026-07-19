# OpenWeatherMap Forecast HTTP Layer (Saloon) — Design

**Date:** 2026-07-19
**Status:** Approved
**Scope:** The Saloon 4 HTTP layer that calls the OpenWeatherMap 5-day / 3-hour
forecast endpoint and hydrates the existing response DTO tree. Two request
parameter enums (`Units`, `Language`), a connector, a request, and a thin client
facade. The response DTOs are already built and are **not** changed by this work.

## Goal

Let a caller fetch a live forecast in one line and receive a fully-hydrated
`OpenWeatherMap\Data\ForecastResponse`, while keeping the existing quality gate
green (Pest 4, PHPStan level 8, Pint PSR-12, Rector).

```php
$client = new OpenWeatherMap\Client($apiKey);
$forecast = $client->forecast(52.4124, 13.2731, Units::Metric, Language::German);
```

## Decisions (from brainstorming)

- **Location lookup:** coordinates only (`lat`/`lon`). The deprecated built-in
  geocoding (`q`, `id`, `zip`) is intentionally out of scope; callers resolve
  coordinates themselves.
- **Parameter typing:** both `units` and `lang` are enums (the repo already
  favors enums, e.g. `PartOfDay`).
- **Error handling:** Saloon default — the connector does **not** throw. Failed
  responses come back as normal `Response` objects; the caller inspects them.
- **Ergonomics:** a thin `Client` facade wraps the connector with a
  `forecast(...): ?ForecastResponse` convenience method, plus a public
  `connector` escape hatch for raw responses.

## Endpoint reference

- Base URL: `https://api.openweathermap.org`
- Path: `/data/2.5/forecast`
- Required query: `lat`, `lon`, `appid`
- Optional query: `units`, `lang`, `cnt`, `mode` (we always use the default
  `json`, so `mode` is not exposed)
- Auth: the API key is passed as the `appid` query parameter.
- Failure bodies look like `{"cod":"401","message":"Invalid API key. ..."}` and
  carry no `list`/`city`.

@see https://openweathermap.org/api/forecast5?collection=current_forecast

## Components

### `OpenWeatherMap\Enums\Units` (string-backed enum, `src/Enums`)

Mirrors the `PartOfDay` style.

| Case | Value |
|---|---|
| `Standard` | `standard` |
| `Metric` | `metric` |
| `Imperial` | `imperial` |

### `OpenWeatherMap\Enums\Language` (string-backed enum, `src/Enums`)

All OpenWeatherMap-supported language codes as cases. Case names are full
English names; values are the raw API codes. Codes containing an underscore get
a descriptive PHP-friendly case name.

Full set (value in parentheses): Afrikaans (`af`), Albanian (`al`), Arabic
(`ar`), Azerbaijani (`az`), Basque (`eu`), Bulgarian (`bg`), Catalan (`ca`),
Chinese Simplified (`zh_cn`), Chinese Traditional (`zh_tw`), Croatian (`hr`),
Czech (`cz`), Danish (`da`), Dutch (`nl`), English (`en`), Finnish (`fi`),
French (`fr`), Galician (`gl`), German (`de`), Greek (`el`), Hebrew (`he`),
Hindi (`hi`), Hungarian (`hu`), Icelandic (`is`), Indonesian (`id`), Italian
(`it`), Japanese (`ja`), Korean (`kr`), Kurmanji/Kurdish (`ku`), Latvian (`la`),
Lithuanian (`lt`), Macedonian (`mk`), Norwegian (`no`), Persian/Farsi (`fa`),
Polish (`pl`), Portuguese (`pt`), Portuguese Brazil (`pt_br`), Romanian (`ro`),
Russian (`ru`), Serbian (`sr`), Slovak (`sk`), Slovenian (`sl`), Spanish (`sp`),
Swedish (`sv`), Thai (`th`), Turkish (`tr`), Ukrainian (`ua`),
Vietnamese (`vi`), Zulu (`zu`).

> Implementation note: use the exact codes OWM documents at implementation time
> (a few — `sp`, `ua`, `cz`, `kr` — deviate from ISO 639-1). Verify
> against the live docs when writing the enum so no case ships with a wrong value.

### `OpenWeatherMap\Http\OpenWeatherMapConnector` (`src/Http`)

Extends Saloon's `Connector`.

- `resolveBaseUrl(): string` → `https://api.openweathermap.org`
- `__construct(private string $apiKey)`
- `defaultQuery(): array` → `['appid' => $this->apiKey]` so every request sent
  through the connector carries the key.
- Does **not** enable `alwaysThrowOnErrors`.

### `OpenWeatherMap\Http\Requests\ForecastRequest` (`src/Http/Requests`)

Extends Saloon's `Request`.

- `protected Method $method = Method::GET;`
- `resolveEndpoint(): string` → `/data/2.5/forecast`
- Constructor:
  `__construct(float $latitude, float $longitude, ?Units $units = null, ?Language $language = null, ?int $count = null)`
- `defaultQuery(): array` builds `['lat' => $this->latitude, 'lon' => $this->longitude]`
  and adds `units => $this->units->value`, `lang => $this->language->value`,
  `cnt => $this->count` **only when the corresponding argument is non-null**.
- `createDtoFromResponse(Response $response): ?ForecastResponse` — returns
  `ForecastResponse::fromArray($response->json())` **only when
  `$response->successful()`**; otherwise `null` (error bodies have no
  `list`/`city`, so hydrating them would fail).

### `OpenWeatherMap\Client` (`src/Client.php`) — facade

- `__construct(string $apiKey)` builds and holds
  `public readonly OpenWeatherMapConnector $connector`.
- `forecast(float $latitude, float $longitude, ?Units $units = null, ?Language $language = null, ?int $count = null): ?ForecastResponse`
  — sends a `ForecastRequest` through the connector and returns `->dto()`
  (`null` on failure).
- The public `connector` is the escape hatch: advanced callers can
  `$client->connector->send(new ForecastRequest(...))` to obtain the raw Saloon
  `Response` and inspect `->status()` / `->body()` when they need to know why a
  call returned `null`.

## Existing DTOs

**No changes.** The response DTO tree already models the full success payload;
this layer only *feeds* `ForecastResponse::fromArray()`.

## Error semantics

Because the connector does not throw, `forecast()` returns `null` on any
non-2xx response. Callers who need the reason use the connector directly:

```php
$response = $client->connector->send(new ForecastRequest($lat, $lon));
if (! $response->successful()) {
    // $response->status() === 401, $response->json('message') for detail
}
$forecast = $response->dto();
```

## Testing (Pest 4 + Saloon `MockClient`)

- **Success path (`tests/ClientTest.php`):** `MockClient` returns
  `tests/Fixtures/forecast.json` for the forecast request →
  `Client::forecast()` yields a `ForecastResponse` with `count === 40`,
  `count($response->list) === 40`, and `city->name === 'Teltow'`.
- **Query building (`tests/Http/ForecastRequestTest.php`):** send with and
  without optional args; assert the recorded request URL/query carries `lat`
  and `lon` always, includes `units`/`lang`/`cnt` only when passed, omits them
  when null, and that `appid` is injected by the connector.
- **Failure path:** `MockClient` returns a `401` with body
  `tests/Fixtures/forecast-401.json` (`{"cod":"401","message":"Invalid API key. ..."}`)
  → `forecast()` returns `null`; the raw response via the connector reports
  `status() === 401`.
- All existing and new tests stay green under Pest, PHPStan level 8, Pint
  (PSR-12), and Rector (dry-run clean).

## File layout

```
src/Enums/Units.php
src/Enums/Language.php
src/Http/OpenWeatherMapConnector.php
src/Http/Requests/ForecastRequest.php
src/Client.php
tests/Http/ForecastRequestTest.php
tests/ClientTest.php
tests/Fixtures/forecast-401.json
```

## Out of scope

- Built-in geocoding (`q`, `id`, `zip`) and a separate geocoding endpoint.
- Retries, caching, rate-limit backoff, and throwing exceptions on failure.
- `toArray()` / serialization back to JSON.
- Any change to the existing response DTOs or enums.
```
