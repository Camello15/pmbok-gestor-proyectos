<?php

namespace Tests\Unit;

use App\Models\Baseline;
use App\Services\EvmReportService;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class EvmReportServiceTest extends TestCase
{
    public function test_prorratea_pv_en_mes_con_dias_calendario_inclusivos(): void
    {
        $baseline = new Baseline(['planned_value_by_month' => ['2026-09' => 3000, '2026-10' => 6200]]);

        $this->assertSame(6000.0, app(EvmReportService::class)->plannedValue($baseline, Carbon::parse('2026-10-15')));
        $this->assertSame(9200.0, app(EvmReportService::class)->plannedValue($baseline, Carbon::parse('2026-10-31')));
    }

    public function test_pv_fuera_del_intervalo_planificado_es_cero_o_el_total(): void
    {
        $baseline = new Baseline(['planned_value_by_month' => ['2026-09' => 3000, '2026-10' => 6200]]);
        $reports = app(EvmReportService::class);

        $this->assertSame(0.0, $reports->plannedValue($baseline, Carbon::parse('2026-08-31')));
        $this->assertSame(9200.0, $reports->plannedValue($baseline, Carbon::parse('2026-11-01')));
    }

    public function test_prorratea_correctamente_febrero_bisiesto(): void
    {
        $baseline = new Baseline(['planned_value_by_month' => ['2024-02' => 2900]]);

        $this->assertSame(2900.0, app(EvmReportService::class)->plannedValue($baseline, Carbon::parse('2024-02-29')));
    }
}
