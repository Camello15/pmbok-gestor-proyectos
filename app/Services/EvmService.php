<?php

namespace App\Services;

/**
 * Calcula indicadores de valor ganado sin acceder a datos ni servicios externos.
 */
class EvmService
{
    /**
     * @return array{
     *     pv: float|null,
     *     ev: float|null,
     *     ac: float|null,
     *     bac: float|null,
     *     cv: float|null,
     *     sv: float|null,
     *     cpi: float|null,
     *     spi: float|null,
     *     eac: float|null,
     *     etc: float|null,
     *     vac: float|null,
     *     tcpi: float|null,
     *     eac_alternative: float|null,
     *     cpi_status: string,
     *     spi_status: string
     * }
     */
    public function calculate(int|float|null $bac, int|float|null $pv, int|float|null $ev, int|float|null $ac): array
    {
        $bac = $this->asFloat($bac);
        $pv = $this->asFloat($pv);
        $ev = $this->asFloat($ev);
        $ac = $this->asFloat($ac);

        $cv = $this->subtract($ev, $ac);
        $sv = $this->subtract($ev, $pv);
        $cpi = $this->divide($ev, $ac);
        $spi = $this->divide($ev, $pv);
        $eac = $bac === null || $cpi === null ? null : $this->divide($bac, $cpi);
        $etc = $this->subtract($eac, $ac);
        $vac = $this->subtract($bac, $eac);
        $tcpi = $this->divide($this->subtract($bac, $ev), $this->subtract($bac, $ac));
        $alternativeEac = $this->sum($ac, $this->subtract($bac, $ev));

        return [
            'pv' => $pv,
            'ev' => $ev,
            'ac' => $ac,
            'bac' => $bac,
            'cv' => $cv,
            'sv' => $sv,
            'cpi' => $cpi,
            'spi' => $spi,
            'eac' => $eac,
            'etc' => $etc,
            'vac' => $vac,
            'tcpi' => $tcpi,
            'eac_alternative' => $alternativeEac,
            'cpi_status' => $this->status($cpi),
            'spi_status' => $this->status($spi),
        ];
    }

    private function asFloat(int|float|null $value): ?float
    {
        return $value === null ? null : (float) $value;
    }

    private function subtract(?float $left, ?float $right): ?float
    {
        return $left === null || $right === null ? null : $left - $right;
    }

    private function sum(?float $left, ?float $right): ?float
    {
        return $left === null || $right === null ? null : $left + $right;
    }

    private function divide(?float $numerator, ?float $denominator): ?float
    {
        return $numerator === null || $denominator === null || $denominator == 0.0
            ? null
            : $numerator / $denominator;
    }

    private function status(?float $index): string
    {
        if ($index === null) {
            return 'no_aplica';
        }

        if ($index >= 0.95) {
            return 'verde';
        }

        if ($index >= 0.85) {
            return 'amarillo';
        }

        return 'rojo';
    }
}
