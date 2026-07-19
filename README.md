# OpenWeatherMap API for PHP

A type-safe, modern PHP 8.5 client for the free [OpenWeatherMap](https://openweathermap.org/) API endpoints, built on [Saloon](https://docs.saloon.dev/). Instead of digging through loosely-typed arrays, you get fully-typed, immutable response objects — with IDE autocompletion and static analysis on every field.

```php
$client = new OpenWeatherMap\Client($apiKey);

$forecast = $client->forecast(52.4124, 13.2731);

echo $forecast->city->name;                       // "Teltow"
echo $forecast->list[0]->main->temperature;       // 18.72  (a float, not a string)
echo $forecast->list[0]->weather[0]->description; // "light rain"
```

## Available endpoints

The OpenWeatherMap API is large; this library grows to cover its free endpoints one at a time.

| Endpoint | Status |
|---|---|
| 5-day / 3-hour forecast | ✅ Implemented |
| Geocoding (direct / reverse / zip) | ✅ Implemented |
| Current weather | ✅ Implemented |
| Air pollution (current / forecast) | ✅ Implemented |

## Requirements

- PHP **8.5** or higher
- [Composer](https://getcomposer.org/)
- A free OpenWeatherMap API key — [sign up here](https://home.openweathermap.org/users/sign_up) and grab your key from the [API keys](https://home.openweathermap.org/api_keys) page

## Installation

```bash
composer require tredmann/openweathermap-api-php
```

> Not published on Packagist yet? Add the repository to your `composer.json`, then require it:
>
> ```json
> {
>     "repositories": [
>         { "type": "vcs", "url": "https://github.com/tredmann/openweathermap-api-php" }
>     ]
> }
> ```

## Quick start

```php
use OpenWeatherMap\Client;

$client = new Client('your-api-key');

// Forecast by latitude / longitude.
$forecast = $client->forecast(52.4124, 13.2731);

foreach ($forecast->list as $item) {
    printf(
        "%s  %5.1f°  %s\n",
        $item->dateTimeText,               // "2026-07-19 15:00:00"
        $item->main->temperature,          // float
        $item->weather[0]->description,    // "clear sky"
    );
}
```

Every property is typed, so your editor autocompletes the whole response tree and PHPStan catches typos before you run anything — no `$data['list'][0]['main']['temp']` guesswork.

## Usage

### Units

Temperatures default to Kelvin. Pass a `Units` case to switch measurement systems:

```php
use OpenWeatherMap\Enums\Units;

$client->forecast(52.4124, 13.2731, Units::Metric);   // °C, wind in m/s
$client->forecast(52.4124, 13.2731, Units::Imperial); // °F, wind in mph
$client->forecast(52.4124, 13.2731, Units::Standard); // Kelvin (the default)
```

### Language

Weather `description` text can be localised with a `Language` case:

```php
use OpenWeatherMap\Enums\Language;

$forecast = $client->forecast(52.4124, 13.2731, Units::Metric, Language::German);

echo $forecast->list[0]->weather[0]->description; // "leichter Regen"
```

`Language` covers every code OpenWeatherMap supports (`Language::English`, `Language::French`, `Language::Spanish`, `Language::ChineseSimplified`, …).

### Limiting the number of entries

The forecast returns 40 three-hour slots (5 days) by default. The fifth argument caps how many are returned:

```php
$client->forecast(52.4124, 13.2731, Units::Metric, Language::English, count: 8); // next 24 hours
```

### What you get back

`forecast()` returns a `ForecastResponse`:

- `city` — `City` (name, country, `coordinates`, `sunrise`/`sunset` as `DateTimeImmutable`, …)
- `list` — a list of `ForecastItem`, one per 3-hour slot, each with:
  - `dateTime` (`DateTimeImmutable`, UTC) and `dateTimeText` (string)
  - `main` — `MainWeather` (`temperature`, `feelsLike`, `temperatureMin`, `temperatureMax`, `pressure`, `humidity`, …)
  - `weather` — a list of `Weather` (`main`, `description`, `icon`, `id`)
  - `wind` — `Wind` (`speed`, `degrees`, `gust`)
  - `clouds`, `rain`, `snow`, `visibility`, `probabilityOfPrecipitation`, `sys`

Unix timestamps are enriched to `DateTimeImmutable` (UTC), and `sys.pod` becomes a `PartOfDay` enum. The full, documented DTO tree lives in [`src/Data`](src/Data) and [`src/Enums`](src/Enums).

## Current weather

`currentWeather()` fetches the current conditions for a pair of coordinates. It takes the same `Units` and `Language` arguments as `forecast()`:

```php
$weather = $client->currentWeather(52.4124, 13.2731, Units::Metric);

echo $weather->main->temperature;          // 18.72  (a float)
echo $weather->weather[0]->description;    // "moderate rain"
echo $weather->sys->country;               // "DE"
echo $weather->rain?->volume;              // mm over $weather->rain->accumulationPeriod, or null
```

Look place names up first with `geocode()` (see below) if you only have a city name rather than coordinates.

### What you get back

`currentWeather()` returns a `CurrentWeatherResponse`:

- `coordinates` — `Coordinates` (`latitude`, `longitude`)
- `weather` — a list of `Weather` (`main`, `description`, `icon`, `id`)
- `main` — `MainWeather` (`temperature`, `feelsLike`, `temperatureMin`, `temperatureMax`, `pressure`, `humidity`, …)
- `wind` — `Wind` (`speed`, `degrees`, `gust`)
- `clouds`, `visibility`, `rain`, `snow`
- `sys` — `CurrentSys` (`type`, `id`, `country`, `sunrise`/`sunset` as `DateTimeImmutable`)
- `dateTime` (`DateTimeImmutable`, UTC), `timezone`, `id`, `name`, `statusCode`, `base`

`rain` and `snow` are `?Rain` / `?Snow`, present only when precipitation is reported — each carries `accumulationPeriod` (an `AccumulationPeriod` enum, `OneHour` or `ThreeHour`) and `volume` (mm).

## Geocoding

Translate place names ⇄ coordinates with the [Geocoding API](https://openweathermap.org/api/geocoding-api). Three methods cover the three endpoints:

```php
// Direct — resolve a place name to coordinates. Returns a list<GeoLocation> (0–5 matches).
$matches = $client->geocode('London,GB', limit: 5);

echo $matches[0]->latitude;         // 51.5085
echo $matches[0]->longitude;        // -0.1257
echo $matches[0]->country;          // "GB"
echo $matches[0]->state;            // "England" (or null where not applicable)
echo $matches[0]->localNames['fr']; // "Londres"

// Reverse — resolve coordinates to place names. Also a list<GeoLocation>.
$places = $client->reverseGeocode(51.5098, -0.1180);

echo $places[0]->name;              // "London"

// Zip — resolve a postal code. Returns a single ZipLocation (or null).
$zip = $client->geocodeZip('90210,US');

echo $zip->name;                    // "Beverly Hills"
echo $zip->latitude;               // 34.0901
```

The query strings follow OpenWeatherMap's format: `geocode()` takes `"city name,state code,country code"` (state code is US-only), and `geocodeZip()` takes `"postal code,country code"` — both using ISO 3166 country codes.

### What you get back

`geocode()` and `reverseGeocode()` return a `list<GeoLocation>`:

- `name` (string), `latitude` / `longitude` (float), `country` (ISO 3166 code)
- `state` (`?string`, present where applicable)
- `localNames` — `array<string, string>` of localised names keyed by language code (empty when the API omits it)

`geocodeZip()` returns a single `ZipLocation`: `zip`, `name`, `latitude`, `longitude`, `country`.

## Air pollution

Fetch air quality for a pair of coordinates with the [Air Pollution API](https://openweathermap.org/api/air-pollution). Unlike the weather endpoints, these take **no** `Units` or `Language` arguments — concentrations are always in µg/m³.

```php
// Current air pollution. Returns a single AirPollutionItem (or null).
$air = $client->currentAirPollution(52.4124, 13.2731);

echo $air->airQualityIndex->name;          // "Fair"  (an AirQualityIndex enum, Good…VeryPoor)
echo $air->airQualityIndex->value;         // 2       (the 1–5 index)
echo $air->components->ozone;              // 68.66   (µg/m³, a float)
echo $air->components->fineParticulateMatter; // 0.5  (PM2.5, µg/m³)
echo $air->dateTime->format('c');          // measurement time (DateTimeImmutable, UTC)

// Hourly forecast. Returns an AirPollutionResponse whose list holds many readings (or null).
$forecast = $client->forecastAirPollution(52.4124, 13.2731);

foreach ($forecast->list as $item) {
    echo $item->airQualityIndex->name, ' @ ', $item->dateTime->format('c'), "\n";
}
```

Look place names up first with `geocode()` (see above) if you only have a city name rather than coordinates.

### What you get back

`currentAirPollution()` returns a single `AirPollutionItem`; `forecastAirPollution()` returns an `AirPollutionResponse`:

- `coordinates` — `Coordinates` (`latitude`, `longitude`)
- `list` — a list of `AirPollutionItem`, one per hour, each with:
  - `airQualityIndex` — an `AirQualityIndex` enum (`Good` = 1, `Fair` = 2, `Moderate` = 3, `Poor` = 4, `VeryPoor` = 5)
  - `components` — `AirComponents`, eight pollutant concentrations in µg/m³: `carbonMonoxide`, `nitrogenMonoxide`, `nitrogenDioxide`, `ozone`, `sulphurDioxide`, `fineParticulateMatter` (PM2.5), `coarseParticulateMatter` (PM10), `ammonia`
  - `dateTime` (`DateTimeImmutable`, UTC)

`currentAirPollution()` hands you the single reading directly — the same `AirPollutionItem` you would otherwise read from `list[0]`.

## Error handling

The client does not throw on API errors. When a request fails (invalid key, rate limit, …), `forecast()`, `currentWeather()`, `currentAirPollution()` and `forecastAirPollution()` return `null`, so guard the result before dereferencing it:

```php
$forecast = $client->forecast(52.4124, 13.2731);

if ($forecast === null) {
    // The call failed — see below to find out why.
}
```

The geocoding methods follow the same no-throw rule: `geocode()` and `reverseGeocode()` return an empty list (`[]`) on a failed request or when nothing matches, and `geocodeZip()` returns `null`.

To inspect *why* a call failed — or to tell "no match" apart from an HTTP error on the array methods — send the request through the underlying connector and read the raw Saloon response:

```php
use OpenWeatherMap\Http\Requests\ForecastRequest;

$response = $client->connector->send(new ForecastRequest(52.4124, 13.2731));

if (! $response->successful()) {
    echo $response->status();          // 401
    echo $response->json('message');   // "Invalid API key. ..."
}

$forecast = $response->dto(); // ForecastResponse on success, null otherwise
```

## Testing

The library ships with a full quality gate:

```bash
composer test   # Pest test suite
composer stan   # PHPStan (level 8)
composer lint   # Laravel Pint (PSR-12)
```

## License

Released under the [MIT License](LICENSE). © Tobias Redmann.
