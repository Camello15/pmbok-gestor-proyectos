<?php

namespace App\Services;

use App\Models\KpiDefinition;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

class CmiExportService
{
    public function __construct(
        private readonly ScorecardService $scorecards,
        private readonly KpiService $kpis,
    ) {}

    /** @return array{title: string, rows: list<array{0: string, 1: string, 2: string, 3: string}>} */
    public function projectRows(Project $project, ?string $from = null, ?string $to = null): array
    {
        $result = $this->scorecards->projectKpis($project);
        $definitions = KpiDefinition::all()->keyBy('code');
        $rows = [
            ['Sección', 'Indicador', 'Valor', 'Semáforo'],
            ['Proyecto', 'Código', (string) $project->code, ''],
            ['Proyecto', 'Nombre', (string) $project->name, ''],
            ['Proyecto', 'Fase', $result['phase']->label(), ''],
            ['Proyecto', 'Días en fase', (string) $result['days_in_phase'], ''],
            ['Proyecto', 'Entregables obligatorios', $this->json($result['required_deliverables']), ''],
            ['Proyecto', 'Ciclo de vida', $this->json($result['lifecycle']), ''],
            ['Proyecto', 'Salud operativa', $result['health']['color'].' · '.implode('; ', $result['health']['reasons']), $result['health']['color']],
            ['Proyecto', 'Transición pendiente', $this->json($result['pending_transition']), ''],
        ];

        foreach ($result['cmi_signals'] as $perspective => $signals) {
            foreach ($signals as $code => $value) {
                if (str_ends_with($code, '_status') || str_ends_with($code, '_disponible') || str_ends_with($code, '_motivo_no_disponible') || str_ends_with($code, '_motivo')) {
                    continue;
                }
                $status = $signals[$code.'_status'] ?? '';
                $rows[] = [str($perspective)->replace('_', ' ')->title()->toString(), str($code)->replace('_', ' ')->title()->toString(), $this->display($value), is_string($status) ? $status : ''];
                $availabilityReason = $code === 'rotacion_porcentaje'
                    ? ($signals['rotacion_motivo_no_disponible'] ?? null)
                    : ($signals[$code.'_motivo'] ?? null);
                if ($value === null && is_string($availabilityReason) && $availabilityReason !== '') {
                    $rows[] = ['Disponibilidad', str($code)->replace('_', ' ')->title()->toString(), $availabilityReason, ''];
                }
                $goal = $definitions->get($code)?->goal;
                if ($goal !== null) {
                    $rows[] = [str($perspective)->replace('_', ' ')->title()->toString(), 'Meta · '.str($code)->replace('_', ' ')->title()->toString(), (string) $goal, ''];
                }
            }
        }

        foreach ($this->kpis->history($project, $from, $to) as $snapshot) {
            $rows[] = ['Historial', $snapshot->captured_at?->format('d/m/Y H:i').' · '.$snapshot->source, $this->json($snapshot->indicators), ''];
        }

        return ['title' => 'CMI del proyecto '.$project->code, 'rows' => $rows];
    }

    /** @return array{title: string, rows: list<array{0: string, 1: string, 2: string, 3: string}>} */
    public function portfolioRows(User $user): array
    {
        abort_unless($user->isSuperadmin(), 403);
        $portfolio = $this->scorecards->portfolioKpis($user);
        $rows = [['Sección', 'Indicador', 'Valor', 'Semáforo']];
        $rows[] = ['Portafolio', 'Total de proyectos', (string) $portfolio['total_projects'], ''];
        $totals = $portfolio['cmi_financial_totals'];
        $rows[] = ['Portafolio', 'BAC total disponible · proyectos con fuente', $this->display($totals['bac']).' · '.$totals['bac_projects'].'/'.$totals['portfolio_projects'], ''];
        $rows[] = ['Portafolio', 'AC total disponible · proyectos con fuente', $this->display($totals['ac']).' · '.$totals['ac_projects'].'/'.$totals['portfolio_projects'], ''];

        foreach ($portfolio['cmi_ranked_projects'] as $ranked) {
            $rows[] = [
                'Ranking de salud CMI',
                $ranked['rank'].'. '.$ranked['project']->code.' · '.$ranked['project']->name,
                number_format($ranked['score'], 2, '.', ''),
                $this->json($ranked['score_coverage']),
            ];
        }

        foreach ($portfolio['projects_by_status'] as $status => $count) {
            $rows[] = ['Proyectos por estado', (string) $status, (string) $count, ''];
        }
        foreach ($portfolio['projects_by_phase'] as $phase => $count) {
            $rows[] = ['Proyectos por fase', (string) $phase, (string) $count, ''];
        }
        foreach ($portfolio['projects_by_manager'] as $manager) {
            $rows[] = ['Proyectos por gerente', (string) ($manager['manager_name'] ?? 'Gerente sin nombre'), (string) $manager['total'], ''];
        }
        foreach ($portfolio['projects_with_alerts'] as $alert) {
            $rows[] = ['Proyectos con alertas', $alert['project']->code.' · '.$alert['project']->name, implode('; ', $alert['health']['reasons']), $alert['health']['color']];
        }
        foreach ($portfolio['pending_approvals'] as $project) {
            $rows[] = ['Aprobaciones pendientes', $project->code.' · '.$project->name, 'Pendiente', ''];
        }
        foreach ($portfolio['cmi_projects'] as $item) {
            $project = $item['project'];
            $signals = $item['signals'];
            $rows[] = ['CMI del portafolio', 'Proyecto', $project->code.' · '.$project->name, $item['health']['color']];
            $rows[] = ['CMI del portafolio', 'Fase', $project->current_phase->label(), ''];
            foreach ($item['availability'] as $perspective => $coverage) {
                $rows[] = [
                    'Disponibilidad de indicadores',
                    $project->code.' · '.str($perspective)->replace('_', ' ')->title()->toString(),
                    $coverage['available'].'/'.$coverage['total'].' indicadores disponibles; faltan: '.($coverage['missing'] === [] ? 'ninguno' : implode(', ', $coverage['missing'])),
                    '',
                ];
            }
            foreach ([
                ['CPI', $signals['financiera']['cpi'] ?? null],
                ['SPI', $signals['procesos_internos']['spi'] ?? null],
                ['EAC', $signals['financiera']['eac'] ?? null],
                ['BAC', $signals['financiera']['bac'] ?? null],
                ['VAC (BAC−EAC)', $signals['financiera']['vac'] ?? null],
                ['Incidentes cliente abiertos', $signals['clientes_interesados']['incidentes_abiertos_cliente']],
                ['Riesgos altos abiertos', $signals['procesos_internos']['riesgos_altos_abiertos']],
                ['Lecciones', $signals['aprendizaje_crecimiento']['lecciones_registradas']],
                ['Horas de capacitación', $signals['aprendizaje_crecimiento']['horas_capacitacion']],
            ] as [$label, $value]) {
                $rows[] = ['CMI del portafolio', $label, $this->display($value), ''];
            }
        }

        return ['title' => 'CMI del portafolio', 'rows' => $rows];
    }

    /** @param list<array{0: string, 1: string, 2: string, 3: string}> $rows */
    public function writeXlsx(array $rows): string
    {
        $path = tempnam(sys_get_temp_dir(), 'cmi-');
        if ($path === false) {
            throw new \RuntimeException('No se pudo crear el archivo temporal de exportación.');
        }

        $writer = new Writer;
        $writer->openToFile($path);
        foreach ($rows as $row) {
            $writer->addRow(Row::fromValues($row));
        }
        $writer->close();

        return $path;
    }

    private function display(mixed $value): string
    {
        if ($value === null) {
            return 'Sin datos verificables';
        }

        if ($value instanceof Collection) {
            return $this->json($value->toArray());
        }

        return is_array($value) ? $this->json($value) : (string) $value;
    }

    private function json(mixed $value): string
    {
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '';
    }
}
