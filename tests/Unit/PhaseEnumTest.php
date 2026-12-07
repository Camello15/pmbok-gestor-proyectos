<?php

namespace Tests\Unit;

use App\Enums\Phase;
use PHPUnit\Framework\TestCase;

class PhaseEnumTest extends TestCase
{
    public function test_las_fases_siguen_el_orden_del_pmbok(): void
    {
        $this->assertSame(
            ['inicio', 'planificacion', 'ejecucion', 'seguimiento_control', 'cierre'],
            array_map(fn (Phase $p) => $p->value, Phase::cases()),
        );
        $this->assertSame(1, Phase::Inicio->order());
        $this->assertSame(5, Phase::Cierre->order());
    }

    public function test_siguiente_fase_y_ultima_fase(): void
    {
        $this->assertSame(Phase::Planificacion, Phase::Inicio->next());
        $this->assertSame(Phase::Cierre, Phase::SeguimientoControl->next());
        $this->assertNull(Phase::Cierre->next());
        $this->assertTrue(Phase::Cierre->isLast());
        $this->assertFalse(Phase::Inicio->isLast());
    }
}
