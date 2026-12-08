<?php

namespace Tests\Unit;

use App\Models\Risk;
use PHPUnit\Framework\TestCase;

class RiskTest extends TestCase
{
    public function test_un_riesgo_de_planificacion_sin_estado_se_muestra_como_abierto(): void
    {
        $risk = new Risk;

        $this->assertSame('Abierto', $risk->statusLabel());
    }

    public function test_severidad_y_niveles_siguen_los_25_productos_definidos_por_spec006(): void
    {
        $levelsBySeverity = [
            1 => 'baja', 2 => 'baja', 3 => 'baja', 4 => 'baja', 5 => 'baja', 6 => 'baja',
            8 => 'media', 9 => 'media', 10 => 'media', 12 => 'media',
            15 => 'alta', 16 => 'alta', 20 => 'alta', 25 => 'alta',
        ];

        for ($probability = 1; $probability <= 5; $probability++) {
            for ($impact = 1; $impact <= 5; $impact++) {
                $severity = $probability * $impact;
                $expectedLevel = $levelsBySeverity[$severity] ?? null;

                $this->assertSame($severity, Risk::severityFor($probability, $impact));
                $this->assertSame($expectedLevel, Risk::levelForSeverity($severity));
            }
        }
    }

    public function test_no_asigna_un_nivel_a_los_valores_sin_rango_definido(): void
    {
        $this->assertNull(Risk::levelForSeverity(7));
        $this->assertNull(Risk::levelForSeverity(13));
        $this->assertNull(Risk::levelForSeverity(14));
    }
}
