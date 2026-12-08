<?php

namespace Tests\Unit;

use App\Support\KpiFormat;
use PHPUnit\Framework\TestCase;

class KpiFormatTest extends TestCase
{
    public function test_redondea_los_decimales_a_dos_cifras(): void
    {
        $this->assertSame('0.84', KpiFormat::value(0.84250875777052));
        $this->assertSame('1.04', KpiFormat::value(1.0416666666667));
        $this->assertSame('31,250', KpiFormat::value(31250.0));
        $this->assertSame('12', KpiFormat::value(12));
    }

    public function test_respeta_nulos_textos_y_listas(): void
    {
        $this->assertSame('Sin datos verificables', KpiFormat::value(null));
        $this->assertSame('—', KpiFormat::value(null, '—'));
        $this->assertSame('verde', KpiFormat::value('verde'));
        $this->assertSame('{"a":0.33}', KpiFormat::value(['a' => 1 / 3]));
    }
}
