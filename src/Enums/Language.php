<?php

declare(strict_types=1);

namespace OpenWeatherMap\Enums;

/**
 * Output language for weather descriptions, sent as the `lang` query parameter.
 *
 * Case values are the exact codes OpenWeatherMap expects; several deviate from
 * ISO 639-1 (`sp`, `cz`, `kr`, `ua`).
 *
 * @see https://openweathermap.org/api/forecast5?collection=current_forecast
 */
enum Language: string
{
    case Afrikaans = 'af';
    case Albanian = 'sq';
    case Arabic = 'ar';
    case Azerbaijani = 'az';
    case Basque = 'eu';
    case Bulgarian = 'bg';
    case Catalan = 'ca';
    case ChineseSimplified = 'zh_cn';
    case ChineseTraditional = 'zh_tw';
    case Croatian = 'hr';
    case Czech = 'cz';
    case Danish = 'da';
    case Dutch = 'nl';
    case English = 'en';
    case Finnish = 'fi';
    case French = 'fr';
    case Galician = 'gl';
    case German = 'de';
    case Greek = 'el';
    case Hebrew = 'he';
    case Hindi = 'hi';
    case Hungarian = 'hu';
    case Icelandic = 'is';
    case Indonesian = 'id';
    case Italian = 'it';
    case Japanese = 'ja';
    case Korean = 'kr';
    case Kurmanji = 'ku';
    case Latvian = 'la';
    case Lithuanian = 'lt';
    case Macedonian = 'mk';
    case Norwegian = 'no';
    case Persian = 'fa';
    case Polish = 'pl';
    case Portuguese = 'pt';
    case PortugueseBrazil = 'pt_br';
    case Romanian = 'ro';
    case Russian = 'ru';
    case Serbian = 'sr';
    case Slovak = 'sk';
    case Slovenian = 'sl';
    case Spanish = 'sp';
    case Swedish = 'sv';
    case Thai = 'th';
    case Turkish = 'tr';
    case Ukrainian = 'ua';
    case Vietnamese = 'vi';
    case Zulu = 'zu';
}
