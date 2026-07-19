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
