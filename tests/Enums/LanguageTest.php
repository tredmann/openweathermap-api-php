<?php

declare(strict_types=1);

use OpenWeatherMap\Enums\Language;

it('maps representative languages to their OWM codes', function () {
    expect(Language::English->value)->toBe('en')
        ->and(Language::German->value)->toBe('de')
        ->and(Language::Spanish->value)->toBe('sp')
        ->and(Language::Albanian->value)->toBe('sq')
        ->and(Language::Czech->value)->toBe('cz')
        ->and(Language::Korean->value)->toBe('kr')
        ->and(Language::Ukrainian->value)->toBe('ua')
        ->and(Language::ChineseSimplified->value)->toBe('zh_cn')
        ->and(Language::PortugueseBrazil->value)->toBe('pt_br')
        ->and(Language::from('fr'))->toBe(Language::French);
});
