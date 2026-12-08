<?php

namespace Tests\Unit;

use App\Services\EvmService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class EvmServiceTest extends TestCase
{
    public function test_calcula_los_indicadores_del_caso_de_referencia(): void
    {
        $result = (new EvmService)->calculate(100_000, 50_000, 40_000, 45_000);

        $this->assertSame(40_000.0, $result['ev']);
        $this->assertSame(45_000.0, $result['ac']);
        $this->assertSame(50_000.0, $result['pv']);
        $this->assertSame(-5_000.0, $result['cv']);
        $this->assertSame(-10_000.0, $result['sv']);
        $this->assertEqualsWithDelta(0.8888888889, $result['cpi'], 0.000000001);
        $this->assertSame(0.8, $result['spi']);
        $this->assertEqualsWithDelta(112_500.0, $result['eac'], 0.000001);
        $this->assertEqualsWithDelta(67_500.0, $result['etc'], 0.000001);
        $this->assertEqualsWithDelta(-12_500.0, $result['vac'], 0.000001);
        $this->assertSame(105_000.0, $result['eac_alternative']);
        $this->assertEqualsWithDelta(60 / 55, $result['tcpi'], 0.000000001);
        $this->assertSame('amarillo', $result['cpi_status']);
        $this->assertSame('rojo', $result['spi_status']);
    }

    #[DataProvider('semaphoreCases')]
    public function test_aplica_los_limites_documentados_del_semaforo(float $index, string $expected): void
    {
        $result = (new EvmService)->calculate(100, 100, $index * 100, 100);

        $this->assertSame($expected, $result['cpi_status']);
        $this->assertSame($expected, $result['spi_status']);
    }

    /** @return iterable<string, array{float, string}> */
    public static function semaphoreCases(): iterable
    {
        yield 'bajo de 0.85' => [0.849999, 'rojo'];
        yield 'igual a 0.85' => [0.85, 'amarillo'];
        yield 'entre 0.85 y 0.95' => [0.9, 'amarillo'];
        yield 'igual a 0.95' => [0.95, 'verde'];
        yield 'sobre 0.95' => [1.0, 'verde'];
    }

    public function test_los_indices_con_denominador_cero_no_se_dividen(): void
    {
        $result = (new EvmService)->calculate(100, 0, 0, 0);

        $this->assertNull($result['cpi']);
        $this->assertNull($result['spi']);
        $this->assertNull($result['eac']);
        $this->assertSame(1.0, $result['tcpi']);
        $this->assertSame('no_aplica', $result['cpi_status']);
        $this->assertSame('no_aplica', $result['spi_status']);
    }

    public function test_devuelve_no_aplica_para_operaciones_con_entradas_nulas(): void
    {
        $result = (new EvmService)->calculate(100, null, 20, null);

        $this->assertNull($result['cv']);
        $this->assertNull($result['sv']);
        $this->assertNull($result['cpi']);
        $this->assertNull($result['spi']);
        $this->assertNull($result['eac']);
        $this->assertNull($result['etc']);
        $this->assertNull($result['vac']);
        $this->assertNull($result['tcpi']);
        $this->assertNull($result['eac_alternative']);
        $this->assertSame('no_aplica', $result['cpi_status']);
        $this->assertSame('no_aplica', $result['spi_status']);
    }

    public function test_devuelve_no_aplica_para_tcpi_si_bac_menos_ac_es_cero(): void
    {
        $result = (new EvmService)->calculate(100, 50, 40, 100);

        $this->assertNull($result['tcpi']);
    }

    public function test_calcula_eac_alternativo_como_ac_mas_bac_menos_ev(): void
    {
        $result = (new EvmService)->calculate(100_000, 50_000, 40_000, 45_000);

        $this->assertSame(105_000.0, $result['eac_alternative']);
    }
}
