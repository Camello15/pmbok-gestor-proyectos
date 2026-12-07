<?php

namespace Database\Seeders;

use App\Enums\PerformanceDomain as D;
use App\Enums\Phase as P;
use App\Models\PhaseTemplate;
use Illuminate\Database\Seeder;

/**
 * Catálogo de entregables por fase (spec 003). Las claves forman el contrato con
 * las specs de fase: ver specs/003-portafolio-fases/contracts/phase-service.md.
 *
 * "auto": cuando la spec responsable de un entregable lo implementa, cambia su
 * "auto" a true; así deja de marcarse a mano y lo completa su propia pantalla
 * mediante PhaseService::completeDeliverable(). Mientras tanto se marca a mano
 * para que la demo pueda recorrer todas las fases.
 */
class PhaseTemplateSeeder extends Seeder
{
    /**
     * [fase, clave, nombre, dominio, obligatorio, auto, spec responsable]
     *
     * @var array<int, array{0: P, 1: string, 2: string, 3: D, 4: bool, 5: bool, 6: string}>
     */
    public const CATALOG = [
        // Inicio · spec 004 (Cristina)
        [P::Inicio, 'acta_constitucion', 'Acta de constitución', D::EnfoqueCicloVida, true, false, '004'],
        [P::Inicio, 'registro_interesados', 'Registro de interesados (poder/interés)', D::Interesados, true, false, '004'],
        [P::Inicio, 'aprobacion_sponsor', 'Aprobación del acta por el sponsor', D::Interesados, true, false, '004'],

        // Planificación · spec 006 (Cristina)
        [P::Planificacion, 'enfoque_desarrollo', 'Enfoque de desarrollo (predictivo, ágil o híbrido)', D::EnfoqueCicloVida, true, false, '006'],
        [P::Planificacion, 'edt_backlog', 'EDT/WBS o backlog priorizado', D::Planificacion, true, false, '006'],
        [P::Planificacion, 'cronograma', 'Cronograma con hitos (Gantt)', D::Planificacion, true, false, '006'],
        [P::Planificacion, 'presupuesto', 'Presupuesto por partidas', D::Planificacion, true, false, '006'],
        [P::Planificacion, 'matriz_raci', 'Matriz RACI', D::Equipo, true, false, '006'],
        [P::Planificacion, 'registro_riesgos', 'Registro de riesgos', D::Incertidumbre, true, false, '006'],
        [P::Planificacion, 'plan_comunicaciones', 'Plan de comunicaciones', D::Interesados, true, false, '006'],
        [P::Planificacion, 'criterios_calidad', 'Criterios de calidad y aceptación', D::Entrega, true, false, '006'],
        [P::Planificacion, 'lineas_base', 'Líneas base de alcance, cronograma y costo aprobadas', D::Planificacion, true, false, '006'],

        // Ejecución · spec 007 (Cristina)
        [P::Ejecucion, 'tablero_tareas', 'Tareas en tablero Kanban', D::TrabajoProyecto, true, false, '007'],
        [P::Ejecucion, 'registro_horas_costos', 'Registro de horas y costos reales', D::TrabajoProyecto, true, false, '007'],
        [P::Ejecucion, 'registro_incidentes', 'Registro de incidentes', D::TrabajoProyecto, false, false, '007'],
        [P::Ejecucion, 'entregables_presentados', 'Entregables presentados al cliente', D::Entrega, true, false, '007'],

        // Seguimiento y control · spec 008 (Bryan)
        [P::SeguimientoControl, 'informe_valor_ganado', 'Informe de valor ganado', D::Medicion, true, false, '008'],
        [P::SeguimientoControl, 'seguimiento_riesgos', 'Seguimiento de riesgos', D::Incertidumbre, true, false, '008'],
        [P::SeguimientoControl, 'control_cambios', 'Solicitudes de cambio resueltas', D::Medicion, false, false, '008'],
        [P::SeguimientoControl, 'lecciones_en_curso', 'Lecciones aprendidas en curso', D::Equipo, false, false, '008'],

        // Cierre · spec 009 (Cristina)
        [P::Cierre, 'aceptacion_formal', 'Aceptación formal de todos los entregables', D::Entrega, true, false, '009'],
        [P::Cierre, 'informe_final', 'Informe final frente a las líneas base', D::Medicion, true, false, '009'],
        [P::Cierre, 'lecciones_aprendidas', 'Lecciones aprendidas consolidadas', D::Equipo, true, false, '009'],
    ];

    public function run(): void
    {
        $counters = [];
        foreach (self::CATALOG as [$phase, $key, $name, $domain, $required, $auto]) {
            $counters[$phase->value] = ($counters[$phase->value] ?? 0) + 1;

            PhaseTemplate::updateOrCreate(['key' => $key], [
                'phase' => $phase->value,
                'name' => $name,
                'domain' => $domain->value,
                'required' => $required,
                'auto' => $auto,
                'order' => $phase->order() * 100 + $counters[$phase->value],
            ]);
        }
    }
}
