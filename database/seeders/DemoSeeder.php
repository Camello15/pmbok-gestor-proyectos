<?php

namespace Database\Seeders;

use App\Enums\Phase;
use App\Enums\Role;
use App\Models\Activity;
use App\Models\Project;
use App\Models\Stakeholder;
use App\Models\Task;
use App\Models\TeamMember;
use App\Models\User;
use App\Models\WbsItem;
use App\Services\ChangeRequestService;
use App\Services\ClosureService;
use App\Services\EvmReportService;
use App\Services\ExecutionService;
use App\Services\InicioService;
use App\Services\LessonLearnedService;
use App\Services\PhaseService;
use App\Services\PlanningRegistersService;
use App\Services\PlanningService;
use App\Services\ProjectService;
use App\Services\RiskService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * Datos de demostración: 1 Superadmin, 3 gerentes y 5 proyectos, uno en cada fase.
 * Contraseña de todos los usuarios: "password".
 *
 * Cada proyecto recorre las fases con los mismos servicios que usa la aplicación, así que
 * cada fase superada deja sus artefactos (acta, interesados, EDT, cronograma, presupuesto,
 * línea base, tablero, horas, incidentes, entregables) y su rastro en la auditoría.
 *
 * Estados de salud del CMI: PRY-002 queda en amarillo (35 días en Planificación) y
 * PRY-004 en rojo (fecha de finalización vencida). El resto, en verde.
 *
 * Los artefactos de las fases usan los servicios de sus Specs; el proyecto de cierre queda
 * con aceptación e informe listos y con la consolidación de lecciones pendiente.
 */
class DemoSeeder extends Seeder
{
    private User $pmo;

    public function __construct(
        private readonly ProjectService $projects,
        private readonly PhaseService $phases,
        private readonly InicioService $inicio,
        private readonly PlanningService $planning,
        private readonly PlanningRegistersService $registers,
        private readonly ExecutionService $execution,
        private readonly ClosureService $closure,
        private readonly EvmReportService $evmReports,
        private readonly ChangeRequestService $changeRequests,
        private readonly RiskService $risks,
        private readonly LessonLearnedService $lessons,
    ) {}

    public function run(): void
    {
        $this->pmo = $this->user('PMO Superadmin', 'pmo@demo.test', Role::Superadmin);
        $managers = [
            $this->user('Ana Torres', 'ana@demo.test', Role::Gerente),
            $this->user('Luis Paredes', 'luis@demo.test', Role::Gerente),
            $this->user('María Jaramillo', 'maria@demo.test', Role::Gerente),
        ];

        // [código, nombre, gerente, fase objetivo, presupuesto, inicio (días atrás), factor de costo real]
        $demo = [
            ['PRY-001', 'Portal de matrículas', 0, Phase::Inicio, 45000, 3, 1.0],
            ['PRY-002', 'App móvil de biblioteca', 1, Phase::Planificacion, 30000, 40, 1.0],
            ['PRY-003', 'ERP de inventarios', 2, Phase::Ejecucion, 120000, 75, 1.08],
            ['PRY-004', 'Sistema de tutorías', 0, Phase::SeguimientoControl, 25000, 150, 1.25],
            ['PRY-005', 'Migración a la nube', 1, Phase::Cierre, 80000, 200, 0.96],
        ];

        foreach ($demo as [$code, $name, $managerIndex, $targetPhase, $budget, $daysAgo, $costFactor]) {
            if (Project::where('code', $code)->exists()) {
                continue;
            }

            $manager = $managers[$managerIndex];
            $start = CarbonImmutable::now()->subDays($daysAgo)->startOfDay();
            // Fin previsto a 170 días, o 20 días por delante si el proyecto ya pasó de ese plazo.
            $end = $start->addDays(max(170, $daysAgo + 20));

            $project = $this->projects->create([
                'code' => $code,
                'name' => $name,
                'description' => "Proyecto de demostración «{$name}».",
                'manager_id' => (string) $manager->getKey(),
                'start_date' => $start->format('Y-m-d'),
                'end_date' => $end->format('Y-m-d'),
                'budget' => $budget,
            ]);

            $this->seedInicio($project, $manager, $start, $budget, $targetPhase === Phase::Inicio);
            if ($targetPhase === Phase::Inicio) {
                continue;
            }
            $this->advance($project, $manager);

            $this->seedPlanificacion($project, $manager, $start, $budget, $targetPhase === Phase::Planificacion);
            if ($targetPhase === Phase::Planificacion) {
                $this->setDaysInCurrentPhase($project, 35);

                continue;
            }
            $this->advance($project, $manager);

            $this->seedEjecucion($project, $manager, $costFactor, $targetPhase === Phase::Ejecucion);
            if ($targetPhase === Phase::Ejecucion) {
                continue;
            }
            $this->advance($project, $manager);
            $this->seedSeguimientoControl($project, $manager);

            if ($targetPhase === Phase::SeguimientoControl) {
                // Fecha de finalización vencida: el CMI lo muestra en rojo.
                $project->end_date = CarbonImmutable::now()->subDays(5)->format('Y-m-d');
                $project->save();

                continue;
            }
            $this->advance($project, $manager);

            $this->seedCierre($project, $manager);
        }
    }

    private function seedInicio(Project $project, User $manager, CarbonImmutable $start, int $budget, bool $isCurrent): void
    {
        $this->inicio->saveCharterDraft($project, [
            'objective' => "Poner en producción «{$project->name}» dentro del plazo y del presupuesto aprobados.",
            'business_justification' => 'Reducir los procesos manuales y mejorar la atención a estudiantes y personal.',
            'high_level_scope' => 'Análisis, diseño, desarrollo, pruebas y puesta en producción del sistema.',
            'preliminary_budget' => $budget,
            'preliminary_start_date' => $start->format('Y-m-d'),
            'preliminary_end_date' => $start->addDays(170)->format('Y-m-d'),
            'sponsor_name' => 'Dirección de Tecnologías de la Información',
            'assumptions' => 'El equipo está disponible a tiempo completo.',
            'constraints' => 'Fecha de entrega fija por el calendario académico.',
            'success_criteria' => 'Sistema aceptado por el cliente con CPI y SPI mayores o iguales a 0,9.',
        ], $manager);
        $this->inicio->submitCharterForApproval($project, $manager);

        $stakeholders = [
            ['Dirección de TI', 'Sponsor', 5, 5, 'Gestionar de cerca: reunión quincenal de avance.'],
            ['Secretaría académica', 'Usuario principal', 3, 5, 'Gestionar de cerca: validación de cada entregable.'],
            ['Estudiantes', 'Usuarios finales', 2, 4, 'Mantener informados: boletín mensual.'],
        ];
        foreach ($isCurrent ? array_slice($stakeholders, 0, 2) : $stakeholders as [$name, $role, $power, $interest, $strategy]) {
            $this->inicio->createStakeholder($project, [
                'name' => $name,
                'role_or_organization' => $role,
                'power' => $power,
                'interest' => $interest,
                'engagement_strategy' => $strategy,
            ], $manager);
        }

        // PRY-001 se queda con el acta pendiente de aprobación del sponsor, lista para la demo.
        if (! $isCurrent) {
            $this->inicio->approveCharter($project, [
                'approved_by_name' => 'Dirección de Tecnologías de la Información',
                'approved_at' => $start->addDays(5)->format('Y-m-d'),
                'comment' => 'Acta aprobada en el comité de proyectos.',
                'evidence' => 'Acta firmada del comité de proyectos.',
            ], $manager);
        }
    }

    private function seedPlanificacion(Project $project, User $manager, CarbonImmutable $start, int $budget, bool $isCurrent): void
    {
        $this->planning->saveApproach($project, [
            'approach' => 'hibrido',
            'justification' => 'Requisitos de cumplimiento estables y funcionalidades que se refinan con el usuario en iteraciones.',
        ], $manager);

        $wbs = [];
        foreach ([
            ['1', 'Sistema', 'Sistema en producción'],
            ['1.1', 'Análisis y diseño', 'Documento de requisitos y arquitectura'],
            ['1.2', 'Desarrollo', 'Módulos funcionales'],
            ['1.3', 'Pruebas y despliegue', 'Sistema probado y desplegado'],
        ] as [$code, $name, $deliverable]) {
            $wbs[$code] = $this->planning->createWbsItem($project, [
                'code' => $code,
                'name' => $name,
                'deliverable_description' => $deliverable,
            ], $manager);
        }

        // [nombre, responsable, paquete EDT, día inicio, día fin, % del presupuesto, hito]
        $plan = [
            ['Análisis de requisitos', 'Analista funcional', '1.1', 7, 30, 0.10, false],
            ['Diseño de arquitectura', 'Líder técnico', '1.1', 31, 50, 0.12, false],
            ['Desarrollo del módulo principal', 'Equipo de desarrollo', '1.2', 51, 110, 0.38, false],
            ['Integración y pruebas', 'QA', '1.3', 111, 150, 0.20, false],
            ['Despliegue en producción', 'Líder técnico', '1.3', 151, 165, 0.10, false],
            ['Entrega al cliente', 'Gerente de proyecto', '1.3', 166, 166, 0.0, true],
        ];

        $previous = null;
        foreach ($plan as [$name, $responsible, $wbsCode, $from, $to, $share, $milestone]) {
            /** @var WbsItem $package */
            $package = $wbs[$wbsCode];
            $activity = $this->planning->createActivity($project, [
                'name' => $name,
                'responsible' => $responsible,
                'scope_ref' => 'wbs:'.$package->getKey(),
                'start_date' => $start->addDays($from)->format('Y-m-d'),
                'end_date' => $start->addDays($to)->format('Y-m-d'),
                'is_milestone' => $milestone,
                'predecessor_ids' => $previous !== null ? [(string) $previous->getKey()] : [],
            ], $manager);
            $previous = $activity;

            if ($share > 0) {
                $this->planning->createBudgetItem($project, [
                    'category' => 'personal',
                    'description' => $name,
                    'activity_id' => (string) $activity->getKey(),
                    'month' => $start->addDays($from)->format('Y-m'),
                    'amount' => round($budget * $share, 2),
                ], $manager);
            }
        }

        $this->planning->createBudgetItem($project, [
            'category' => 'contingencia',
            'description' => 'Reserva de contingencia',
            'month' => $start->addDays(7)->format('Y-m'),
            'amount' => round($budget * 0.10, 2),
        ], $manager);

        $this->seedPlanningRegisters($project, $manager, $isCurrent);

        // PRY-002 se queda con la planificación en curso: falta el plan de comunicaciones, la calidad y la línea base.
        if ($isCurrent) {
            return;
        }

        $this->planning->approveBaseline($project, 'Línea base inicial aprobada por el comité.', $manager);
    }

    /**
     * Spec 006 · entrega 3: equipo, RACI, riesgos, comunicaciones y calidad.
     * En el proyecto que sigue en Planificación solo se arma el equipo, la RACI y los riesgos.
     */
    private function seedPlanningRegisters(Project $project, User $manager, bool $isCurrent): void
    {
        $members = [];
        foreach ([['Carla Ruiz', 'Líder técnica', 28], ['Jorge Celi', 'Desarrollador', 20], ['Paola Ríos', 'QA', 16]] as [$name, $role, $rate]) {
            $members[] = (string) $this->execution->addTeamMember($project, ['name' => $name, 'role' => $role, 'hourly_rate' => $rate], $manager)->getKey();
        }

        // [fila, letras de Carla, Jorge y Paola]
        foreach ([
            ['Diseño de arquitectura', ['A', 'R', 'C']],
            ['Desarrollo del módulo principal', ['A', 'R', 'I']],
            ['Integración y pruebas', ['A', 'C', 'R']],
        ] as [$item, $letters]) {
            $this->registers->createRaciRow($project, [
                'item_label' => $item,
                'assignments' => array_combine($members, $letters),
            ], $manager);
        }

        // [descripción, categoría, probabilidad, impacto, estrategia, plan, responsable, disparador]
        foreach ([
            ['Cambios frecuentes de requisitos por parte del usuario', 'alcance', 4, 4, 'mitigar', 'Revisiones quincenales con el sponsor y control de cambios.', 'Gerente de proyecto', 'Más de 3 cambios por iteración'],
            ['Rotación de un desarrollador clave', 'recursos', 2, 4, 'mitigar', 'Documentación y programación en pareja.', 'Carla Ruiz', 'Aviso de renuncia'],
            ['Retraso del proveedor de infraestructura', 'externo', 2, 3, 'transferir', 'Penalidades en el contrato.', 'Gerente de proyecto', 'Entrega del ambiente fuera de fecha'],
        ] as [$description, $category, $probability, $impact, $strategy, $responsePlan, $owner, $trigger]) {
            $this->registers->createRisk($project, [
                'description' => $description,
                'category' => $category,
                'probability' => $probability,
                'impact' => $impact,
                'response_strategy' => $strategy,
                'response_plan' => $responsePlan,
                'owner' => $owner,
                'trigger' => $trigger,
            ], $manager);
        }

        if ($isCurrent) {
            return;
        }

        foreach (Stakeholder::where('project_id', (string) $project->getKey())->get() as $index => $stakeholder) {
            $this->registers->createCommunication($project, [
                'stakeholder_id' => (string) $stakeholder->getKey(),
                'information' => $index === 0 ? 'Informe de avance, costo y riesgos' : 'Demostración de los entregables',
                'frequency' => $index === 0 ? 'quincenal' : 'por_hito',
                'channel' => $index === 0 ? 'Reunión y correo' : 'Demo en vivo',
                'responsible' => 'Gerente de proyecto',
            ], $manager);
        }

        foreach ([
            ['Módulo principal', 'Cobertura de pruebas ≥ 80 % y 0 defectos críticos abiertos.', 'El usuario completa los 5 flujos principales sin ayuda.', 'Pruebas automatizadas y demo con el usuario'],
            ['Sistema en producción', 'Tiempo de respuesta p95 < 500 ms y disponibilidad ≥ 99 %.', 'Acta de aceptación firmada por el sponsor.', 'Monitoreo con Prometheus y Grafana'],
        ] as [$deliverable, $standard, $acceptance, $method]) {
            $this->registers->createQualityCriterion($project, [
                'deliverable_name' => $deliverable,
                'quality_standard' => $standard,
                'acceptance_criteria' => $acceptance,
                'verification_method' => $method,
            ], $manager);
        }
    }

    private function seedEjecucion(Project $project, User $manager, float $costFactor, bool $isCurrent): void
    {
        // El equipo se registró en Planificación (spec 006) junto con la matriz RACI.
        $members = TeamMember::where('project_id', (string) $project->getKey())->get()->all();

        $this->execution->syncTasksFromBaseline($project, $manager);

        $today = CarbonImmutable::now()->startOfDay();
        $plannedCost = collect($this->planning->latestBaseline($project)->activities ?? [])->keyBy('id');

        foreach (Task::where('project_id', (string) $project->getKey())->get() as $index => $task) {
            $activity = Activity::find($task->activity_id);
            $from = CarbonImmutable::parse($activity->start_date);
            $to = CarbonImmutable::parse($activity->end_date);

            if ($to->lt($today)) {
                $status = 'hecho';
                $percent = 100;
                $workedUntil = $to;
            } elseif ($from->lte($today)) {
                $status = 'en_curso';
                $percent = (int) min(90, max(10, round($from->diffInDays($today) / max(1, $from->diffInDays($to)) * 100)));
                $workedUntil = $today;
            } else {
                continue;
            }

            $this->execution->updateTask($project, $task, [
                'status' => $status,
                'percent_complete' => $percent,
                'responsible' => $members[$index % count($members)]->name,
                'actual_start_date' => $from->format('Y-m-d'),
                'actual_end_date' => $status === 'hecho' ? $to->format('Y-m-d') : null,
            ], $manager);

            // Costo real = costo planificado del avance × factor del proyecto (por encima o por debajo del plan).
            $planned = (float) ($plannedCost->get($task->activity_id)['planned_cost'] ?? 0.0);
            $actual = round($planned * $percent / 100 * $costFactor, 2);
            if ($actual <= 0) {
                continue;
            }

            /** @var TeamMember $member */
            $member = $members[$index % count($members)];
            $entry = $this->execution->recordTimeEntry($project, [
                'task_id' => (string) $task->getKey(),
                'team_member_id' => (string) $member->getKey(),
                'date' => $workedUntil->format('Y-m-d'),
                'hours' => 40,
                'description' => "Trabajo en «{$task->title}».",
            ], $manager);

            $remaining = round($actual - (float) $entry->cost, 2);
            if ($remaining > 0) {
                $this->execution->recordDirectCost($project, [
                    'task_id' => (string) $task->getKey(),
                    'concept' => "Servicios de desarrollo: {$task->title}",
                    'category' => 'servicios',
                    'date' => $workedUntil->format('Y-m-d'),
                    'amount' => $remaining,
                ], $manager);
            }
        }

        foreach ([
            ['Retraso en la entrega de datos maestros', 'alta', true, $isCurrent ? 'abierto' : 'resuelto'],
            ['Error de rendimiento en el reporte mensual', 'media', false, 'resuelto'],
            ['Ajuste de permisos en el entorno de pruebas', 'baja', false, $isCurrent ? 'en_progreso' : 'cerrado'],
        ] as [$title, $priority, $byClient, $status]) {
            $this->execution->createIncident($project, [
                'title' => $title,
                'description' => "Incidente de demostración: {$title}.",
                'priority' => $priority,
                'owner' => 'Carla Ruiz',
                'status' => $status,
                'resolution' => in_array($status, ['resuelto', 'cerrado'], true) ? 'Resuelto por el equipo y validado con el cliente.' : null,
                'reported_by_client' => $byClient,
            ], $manager);
        }

        $deliverables = ['Documento de requisitos y arquitectura', 'Módulo principal'];
        if (! $isCurrent) {
            $deliverables[] = 'Sistema desplegado en producción';
        }
        foreach ($deliverables as $index => $name) {
            $deliverable = $this->execution->createClientDeliverable($project, ['name' => $name], $manager);
            $this->execution->presentClientDeliverable($project, $deliverable, $manager);

            // En PRY-003 el módulo principal sigue en revisión del cliente.
            if ($isCurrent && $index === 1) {
                continue;
            }
            $this->execution->acceptClientDeliverable($project, $deliverable, [
                'reviewed_by' => 'Secretaría académica',
                'reviewed_at' => CarbonImmutable::now()->format('Y-m-d'),
                'review_comment' => 'Cumple los criterios de aceptación.',
            ], $manager);
        }
    }

    private function seedCierre(Project $project, User $manager): void
    {
        // PRY-005: aceptación formal e informe final listos; faltan las lecciones aprendidas.
        $this->closure->confirmFormalAcceptance($project, $manager, 'El cliente firmó el acta de aceptación.');
        $this->closure->generateFinalReport(
            $project,
            $manager,
            'El proyecto cumplió el alcance con un costo 4 % menor al planificado.',
        );
    }

    private function seedSeguimientoControl(Project $project, User $manager): void
    {
        $this->evmReports->generate($project, CarbonImmutable::now()->toDateString(), $manager);

        $this->risks->create($project, [
            'description' => 'Riesgo de demora en la validación de datos maestros.',
            'category' => 'cronograma',
            'probability' => 4,
            'impact' => 4,
            'response_strategy' => 'mitigar',
            'response_plan' => 'Acordar fechas de validación y un responsable alterno con el cliente.',
            'owner' => $manager->name,
            'trigger' => 'La validación supera tres días hábiles.',
            'status' => 'abierto',
        ], $manager);

        $trackedRisk = $this->risks->create($project, [
            'description' => 'Riesgo de disponibilidad del entorno de pruebas.',
            'category' => 'tecnico',
            'probability' => 2,
            'impact' => 3,
            'response_strategy' => 'mitigar',
            'response_plan' => 'Reservar una ventana semanal de mantenimiento.',
            'owner' => $manager->name,
            'trigger' => 'Interrupción del entorno durante una prueba.',
            'status' => 'abierto',
        ], $manager);
        $this->risks->updateStatus($project, $trackedRisk, 'en_seguimiento', $manager);

        $change = $this->changeRequests->create($project, [
            'description' => 'Ampliar el horario de soporte durante la salida a producción.',
            'justification' => 'La puesta en producción requiere cobertura fuera del horario habitual.',
            'type' => 'costo',
            'impact_days' => 0,
            'impact_cost' => 0,
            'affected_deliverables' => [],
        ], $manager);
        $this->changeRequests->reject($project, $change, $this->pmo, 'Se mantiene el horario aprobado en la línea base.');

        $this->lessons->create($project, [
            'situation' => 'La validación temprana de datos redujo retrabajo durante las pruebas.',
            'what_worked_or_not' => 'Las revisiones semanales detectaron inconsistencias antes de la integración.',
            'recommendation' => 'Acordar con el cliente un conjunto de datos de prueba al inicio de cada proyecto.',
            'domain' => 'interesados',
        ], $manager);
    }

    /**
     * Completa los entregables manuales (no automáticos) pendientes de una fase con una evidencia de texto.
     */
    private function completeManual(Project $project, User $manager, Phase $phase, string $evidence): void
    {
        foreach ($project->deliverablesFor($phase) as $deliverable) {
            if (! ($deliverable['auto'] ?? false) && ! ($deliverable['completed'] ?? false)) {
                $this->phases->completeDeliverable($project, $deliverable['key'], $manager, $evidence);
            }
        }
    }

    private function advance(Project $project, User $manager): void
    {
        $this->phases->requestAdvance($project, $manager, 'Entregables completos.');
        $this->phases->approveAdvance($project, $this->pmo, 'Aprobado en la revisión de la PMO.');
        $project->refresh();
    }

    private function setDaysInCurrentPhase(Project $project, int $days): void
    {
        $history = $project->phase_history ?? [];
        $history[$project->current_phase->value]['started_at'] = CarbonImmutable::now()->subDays($days)->toIso8601String();
        $project->phase_history = $history;
        $project->save();
    }

    private function user(string $name, string $email, Role $role): User
    {
        return User::firstOrCreate(['email' => $email], [
            'name' => $name,
            'password' => 'password',
            'role' => $role->value,
            'active' => true,
        ]);
    }
}
