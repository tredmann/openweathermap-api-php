<?php

declare(strict_types=1);

namespace OpenWeatherMap\Data;

/**
 * Pollutant concentrations from the `components` block of an air-pollution
 * reading. All values are in µg/m³.
 *
 * @see https://openweathermap.org/api/air-pollution
 */
final readonly class AirComponents
{
    /**
     * @param float $carbonMonoxide          Carbon monoxide (CO) concentration in µg/m³.
     * @param float $nitrogenMonoxide         Nitrogen monoxide (NO) concentration in µg/m³.
     * @param float $nitrogenDioxide          Nitrogen dioxide (NO2) concentration in µg/m³.
     * @param float $ozone                    Ozone (O3) concentration in µg/m³.
     * @param float $sulphurDioxide           Sulphur dioxide (SO2) concentration in µg/m³.
     * @param float $fineParticulateMatter    Fine particulate matter (PM2.5, ≤ 2.5 µm) in µg/m³.
     * @param float $coarseParticulateMatter  Coarse particulate matter (PM10, ≤ 10 µm) in µg/m³.
     * @param float $ammonia                  Ammonia (NH3) concentration in µg/m³.
     */
    public function __construct(
        public float $carbonMonoxide,
        public float $nitrogenMonoxide,
        public float $nitrogenDioxide,
        public float $ozone,
        public float $sulphurDioxide,
        public float $fineParticulateMatter,
        public float $coarseParticulateMatter,
        public float $ammonia,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            carbonMonoxide: (float) $data['co'],
            nitrogenMonoxide: (float) $data['no'],
            nitrogenDioxide: (float) $data['no2'],
            ozone: (float) $data['o3'],
            sulphurDioxide: (float) $data['so2'],
            fineParticulateMatter: (float) $data['pm2_5'],
            coarseParticulateMatter: (float) $data['pm10'],
            ammonia: (float) $data['nh3'],
        );
    }
}
