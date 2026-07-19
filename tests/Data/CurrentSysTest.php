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
